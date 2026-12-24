<?php

namespace App\Services;

use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka seluruh platform, untuk panel super admin.
 *
 * Berbeda dari DashboardService dan LaporanKeuangan yang selalu dikunci pada
 * satu gerai, kelas ini memang menjumlah lintas gerai. Semua query melepas
 * global scope 'tenant' secara eksplisit supaya tidak diam-diam bergantung
 * pada peran siapa yang sedang login.
 */
class StatistikPlatform
{
    public function __construct(private Carbon $dari, private Carbon $sampai) {}

    public static function untuk(Carbon $dari, Carbon $sampai): self
    {
        return new self($dari, $sampai);
    }

    /** Lima angka utama, dengan pembanding periode sepanjang ini sebelumnya. */
    public function kpi(): array
    {
        $panjang = $this->dari->diffInDays($this->sampai) + 1;
        $lalu    = [$this->dari->copy()->subDays($panjang), $this->dari->copy()->subDay()];

        $booking     = $this->jumlahBooking($this->dari, $this->sampai);
        $bookingLalu = $this->jumlahBooking(...$lalu);

        $omzet     = $this->omzet($this->dari, $this->sampai);
        $omzetLalu = $this->omzet(...$lalu);

        $mitraBaru     = $this->mitraBaru($this->dari, $this->sampai);
        $mitraBaruLalu = $this->mitraBaru(...$lalu);

        $pelangganBaru     = $this->pelangganBaru($this->dari, $this->sampai);
        $pelangganBaruLalu = $this->pelangganBaru(...$lalu);

        return [
            'gerai_aktif'    => Barbershop::where('status', 'aktif')->count(),
            'menunggu'       => Barbershop::where('status', 'menunggu')->count(),
            'booking'        => ['nilai' => $booking, 'delta' => $this->delta($booking, $bookingLalu)],
            'omzet'          => ['nilai' => $omzet, 'delta' => $this->delta($omzet, $omzetLalu)],
            'mitra_baru'     => ['nilai' => $mitraBaru, 'delta' => $this->delta($mitraBaru, $mitraBaruLalu)],
            'pelanggan_baru' => ['nilai' => $pelangganBaru, 'delta' => $this->delta($pelangganBaru, $pelangganBaruLalu)],
            'pelanggan'      => User::where('role', 'customer')->count(),
            'bandingan'      => tanggal_id($lalu[0], 'j M').' – '.tanggal_id($lalu[1], 'j M Y'),
        ];
    }

    /** Pertumbuhan booking seluruh platform, 12 bulan sampai akhir periode. */
    public function pertumbuhanBulanan(int $bulan = 12): array
    {
        $akhir = $this->sampai->copy()->endOfMonth();
        $awal  = $akhir->copy()->subMonthsNoOverflow($bulan - 1)->startOfMonth();

        $perBulan = Booking::withoutGlobalScope('tenant')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') AS bulan, COUNT(*) AS jumlah,
                         COUNT(DISTINCT barbershop_id) AS gerai")
            ->groupBy('bulan')->get()->keyBy('bulan');

        $label = $booking = $gerai = [];

        for ($b = $awal->copy(); $b->lessThanOrEqualTo($akhir); $b->addMonthNoOverflow()) {
            $kunci = $b->format('Y-m');

            $label[]   = $b->toDateString();
            $booking[] = (int) ($perBulan[$kunci]->jumlah ?? 0);
            $gerai[]   = (int) ($perBulan[$kunci]->gerai ?? 0);
        }

        return compact('label', 'booking', 'gerai');
    }

    /**
     * Papan peringkat gerai pada periode ini: booking, omzet, dan rating.
     *
     * Dipakai super admin untuk melihat mitra mana yang jalan dan mana yang
     * sepi, jadi gerai tanpa booking pun tetap ikut terdaftar.
     */
    public function peringkatGerai(): Collection
    {
        $booking = Booking::withoutGlobalScope('tenant')
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->selectRaw("barbershop_id,
                         COUNT(*) AS total,
                         SUM(status = 'selesai') AS selesai,
                         SUM(CASE WHEN status = 'selesai' THEN harga ELSE 0 END) AS omzet")
            ->groupBy('barbershop_id')->get()->keyBy('barbershop_id');

        return Barbershop::query()
            ->withCount(['barbers as kapster_count', 'services as layanan_count'])
            ->withAvg('reviews as rating', 'rating')
            ->orderBy('nama')
            ->get()
            ->map(function (Barbershop $g) use ($booking) {
                $b = $booking->get($g->id);

                return (object) [
                    'gerai'   => $g,
                    'total'   => (int) ($b->total ?? 0),
                    'selesai' => (int) ($b->selesai ?? 0),
                    'omzet'   => (int) ($b->omzet ?? 0),
                    'rating'  => $g->rating ? round($g->rating, 1) : null,
                ];
            })
            // omzet dulu, lalu jumlah booking: dua gerai yang sama-sama belum
            // punya pemasukan tetap harus terurut dari yang paling ramai
            ->sortByDesc(fn ($r) => [$r->omzet, $r->total])
            ->values();
    }

    /** Sebaran gerai untuk peta: hanya yang punya koordinat. */
    public function titikPeta(): Collection
    {
        return Barbershop::query()
            ->select('id', 'slug', 'nama', 'alamat', 'lat', 'lng', 'status', 'logo')
            ->withCount('bookings')
            ->orderBy('nama')
            ->get();
    }

    /** Gerai yang menunggu diperiksa, paling lama menunggu lebih dulu. */
    public function antreanVerifikasi(int $batas = 5): Collection
    {
        return Barbershop::where('status', 'menunggu')
            ->with('owner:id,name,email,barbershop_id')
            ->orderBy('created_at')
            ->limit($batas)
            ->get();
    }

    // =================================================== pembantu

    private function jumlahBooking(Carbon $dari, Carbon $sampai): int
    {
        return Booking::withoutGlobalScope('tenant')
            ->whereBetween('tanggal', [$dari, $sampai])->count();
    }

    private function omzet(Carbon $dari, Carbon $sampai): int
    {
        return (int) Transaction::withoutGlobalScope('tenant')
            ->where('jenis', 'pemasukan')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->sum('nominal');
    }

    private function mitraBaru(Carbon $dari, Carbon $sampai): int
    {
        return Barbershop::whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->count();
    }

    private function pelangganBaru(Carbon $dari, Carbon $sampai): int
    {
        return User::where('role', 'customer')
            ->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->count();
    }

    /** Rata-rata rating seluruh platform, di luar periode. */
    public function kepuasan(): array
    {
        $r = Review::withoutGlobalScope('tenant')
            ->selectRaw('COUNT(*) AS jumlah, AVG(rating) AS rata')->first();

        return [
            'jumlah' => (int) $r->jumlah,
            'rata'   => $r->jumlah ? round($r->rata, 1) : null,
        ];
    }

    private function delta(float $sekarang, float $sebelum): ?float
    {
        if ($sebelum == 0.0) {
            return $sekarang == 0.0 ? 0.0 : null;
        }

        return round(($sekarang - $sebelum) / abs($sebelum) * 100, 1);
    }
}
