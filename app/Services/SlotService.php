<?php

namespace App\Services;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\OperatingHour;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ketersediaan slot jam untuk pemesanan.
 *
 * Satu slot berdurasi satu jam dan selalu jatuh pada menit ke-00, mengikuti
 * cara gerai menerima tamu dan batasan unik (barber_id, tanggal, jam) di
 * tabel bookings — satu kapster tidak mungkin dipesan dua kali pada jam
 * yang sama.
 */
class SlotService
{
    public const INTERVAL_MENIT = 60;

    /** Berapa hari ke depan pelanggan boleh memesan. */
    public const HARI_KE_DEPAN = 14;

    /** Status yang dianggap masih memakai slot. */
    private const STATUS_TERPAKAI = ['menunggu', 'selesai'];

    /** Jadwal mingguan dan hari libur, diingat per gerai dalam satu permintaan. */
    private array $jamMingguan = [];
    private array $libur = [];

    /**
     * Jam buka–tutup gerai pada tanggal tertentu, atau null bila gerai libur.
     *
     * @return array{buka:string, tutup:string}|null
     */
    public function jamOperasional(Barbershop $gerai, CarbonInterface $tanggal): ?array
    {
        // libur tanggal tertentu menang atas jadwal mingguan
        if ($this->liburPada($gerai, $tanggal)) {
            return null;
        }

        $hari = $tanggal->locale('id')->translatedFormat('l');
        $jam  = $this->jamMingguan($gerai)->get($hari);

        // gerai tanpa baris jam operasional memakai jam umum di profilnya
        if (! $jam) {
            return ['buka' => $gerai->buka, 'tutup' => $gerai->tutup];
        }

        return $jam->tutup ? null : ['buka' => $jam->jam_buka, 'tutup' => $jam->jam_tutup];
    }

    /** Keterangan libur pada satu tanggal, atau null bila gerai buka. */
    public function liburPada(Barbershop $gerai, CarbonInterface $tanggal): ?string
    {
        $hari = $tanggal->toDateString();

        return $this->liburGerai($gerai)
            ->first(fn ($l) => $l->mulai->toDateString() <= $hari
                            && $l->selesai->toDateString() >= $hari)
            ?->keterangan;
    }

    /** Jadwal mingguan gerai, diambil sekali lalu diingat. */
    private function jamMingguan(Barbershop $gerai): Collection
    {
        return $this->jamMingguan[$gerai->id] ??= ($gerai->relationLoaded('operatingHours')
            ? $gerai->operatingHours
            : OperatingHour::withoutGlobalScope('tenant')->where('barbershop_id', $gerai->id)->get()
        )->keyBy('hari');
    }

    /** Seluruh libur gerai yang belum lewat, diambil sekali lalu diingat. */
    private function liburGerai(Barbershop $gerai): Collection
    {
        return $this->libur[$gerai->id] ??= $gerai->relationLoaded('holidays')
            ? $gerai->holidays
            : Holiday::withoutGlobalScope('tenant')->where('barbershop_id', $gerai->id)->belumLewat()->get();
    }

    /**
     * Daftar slot pada satu tanggal beserta status ketersediaannya.
     *
     * @param  int|null  $barberId  Batasi pada satu kapster; null berarti
     *                              slot dianggap tersedia selama masih ada
     *                              satu kapster yang kosong.
     * @return Collection<int, array{jam:string, label:string, tersedia:bool, alasan:?string, sisa:int}>
     */
    public function slot(Barbershop $gerai, CarbonInterface $tanggal, ?int $barberId = null): Collection
    {
        $jamKerja = $this->jamOperasional($gerai, $tanggal);

        if (! $jamKerja) {
            return collect();
        }

        $kapster = $this->kapsterAktif($gerai, $tanggal);

        // tidak ada yang bertugas: kapster pilihan libur hari itu, atau semuanya
        $tanpaKapster = $barberId ? ! $kapster->contains('id', $barberId) : $kapster->isEmpty();

        $booking = Booking::withoutGlobalScope('tenant')
            ->where('barbershop_id', $gerai->id)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->whereIn('status', self::STATUS_TERPAKAI)
            ->get(['barber_id', 'jam'])
            ->groupBy(fn ($b) => substr((string) $b->jam, 0, 5));

        // kapster yang sudah terisi per jam, dan berapa tamu seluruhnya
        $terisi  = $booking->map(fn ($g) => $g->pluck('barber_id')->filter()->unique());
        $jumlah  = $booking->map->count();
        $kuota   = $gerai->kuota_slot;

        $hariIni  = $tanggal->isSameDay(today());
        $sekarang = now();

        return $this->jamSlot($jamKerja)->map(function (Carbon $jam) use (
            $terisi, $jumlah, $kuota, $kapster, $barberId, $hariIni, $sekarang, $tanggal, $tanpaKapster
        ) {
            $kunci   = $jam->format('H:i');
            $dipakai = $terisi->get($kunci, collect());

            $lewat = $hariIni && $tanggal->copy()
                ->setTimeFrom($jam)
                ->lessThanOrEqualTo($sekarang);

            $sisa = $barberId
                ? ($tanpaKapster || $dipakai->contains($barberId) ? 0 : 1)
                : $kapster->reject(fn ($k) => $dipakai->contains($k->id))->count();

            // kuota membatasi jumlah tamu per jam, berapa pun kapster yang kosong
            if ($kuota) {
                $sisa = min($sisa, max(0, $kuota - $jumlah->get($kunci, 0)));
            }

            return [
                'jam'      => $kunci,
                'label'    => $jam->format('H.i'),
                'tersedia' => ! $lewat && $sisa > 0,
                'alasan'   => match (true) {
                    $tanpaKapster => 'libur',
                    $lewat        => 'lewat',
                    $sisa > 0     => null,
                    default       => 'penuh',
                },
                'sisa'     => $sisa,
            ];
        });
    }

    /** Kapster yang masih kosong pada satu tanggal & jam. */
    public function kapsterTersedia(Barbershop $gerai, string $tanggal, string $jam): Collection
    {
        $dipakai = Booking::withoutGlobalScope('tenant')
            ->where('barbershop_id', $gerai->id)
            ->whereDate('tanggal', $tanggal)
            ->where('jam', $this->normalkanJam($jam))
            ->whereIn('status', self::STATUS_TERPAKAI)
            ->pluck('barber_id')
            ->filter();

        return $this->kapsterAktif($gerai, Carbon::parse($tanggal))
            ->reject(fn ($k) => $dipakai->contains($k->id))
            ->values();
    }

    /** Apakah satu slot masih bisa dipesan (opsional: oleh kapster tertentu). */
    public function tersedia(Barbershop $gerai, string $tanggal, string $jam, ?int $barberId = null): bool
    {
        $slot = $this->slot($gerai, Carbon::parse($tanggal), $barberId)
            ->firstWhere('jam', substr($jam, 0, 5));

        return (bool) ($slot['tersedia'] ?? false);
    }

    /** Tanggal yang boleh dipilih pelanggan: hari ini sampai dua minggu ke depan. */
    public function tanggalTersedia(Barbershop $gerai): Collection
    {
        return collect(range(0, self::HARI_KE_DEPAN - 1))
            ->map(function (int $n) use ($gerai) {
                $tanggal = today()->addDays($n);

                return [
                    'tanggal' => $tanggal->toDateString(),
                    'hari'    => $tanggal->locale('id')->translatedFormat('D'),
                    'angka'   => $tanggal->day,
                    'bulan'   => $tanggal->locale('id')->translatedFormat('M'),
                    'libur'      => $this->jamOperasional($gerai, $tanggal) === null,
                    'keterangan' => $this->liburPada($gerai, $tanggal),
                ];
            });
    }

    /** Daftar jam mulai slot dalam satu hari kerja. */
    private function jamSlot(array $jamKerja): Collection
    {
        $mulai   = Carbon::parse($jamKerja['buka']);
        $selesai = Carbon::parse($jamKerja['tutup']);
        $slot    = collect();

        // slot terakhir harus mulai sebelum jam tutup
        while ($mulai->lessThan($selesai)) {
            $slot->push($mulai->copy());
            $mulai->addMinutes(self::INTERVAL_MENIT);
        }

        return $slot;
    }

    /** Kapster aktif yang memang bekerja pada hari tersebut. */
    private function kapsterAktif(Barbershop $gerai, ?CarbonInterface $tanggal = null): Collection
    {
        $kapster = Barber::withoutGlobalScope('tenant')
            ->where('barbershop_id', $gerai->id)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        if (! $tanggal) {
            return $kapster;
        }

        $hari = $tanggal->locale('id')->translatedFormat('l');

        return $kapster->filter(fn ($k) => $k->bekerjaPada($hari))->values();
    }

    private function normalkanJam(string $jam): string
    {
        return substr($jam, 0, 5).':00';
    }
}
