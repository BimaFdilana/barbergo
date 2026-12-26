<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\User;
use App\Services\SlotService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Batas waktu pembatalan: paling lambat satu jam sebelum jadwal. */
    public const BATAS_BATAL_JAM = 1;

    public function __construct(private readonly SlotService $slot) {}

    /**
     * Wizard pemesanan: layanan, kapster, jadwal, konfirmasi. Langkah dan semua
     * pilihannya dibawa di query string, jadi slot selalu dihitung server dan
     * halaman tetap jalan walau JavaScript mati.
     */
    public function create(Request $request, Barbershop $gerai): View
    {
        abort_unless($gerai->tayang(), 404);

        $layanan = $gerai->services()->withoutGlobalScope('tenant')
            ->where('aktif', true)->orderBy('harga')->get();

        abort_if($layanan->isEmpty(), 404, 'Gerai ini belum memasang daftar layanan.');

        $kapster = $gerai->barbers()->withoutGlobalScope('tenant')
            ->where('aktif', true)->orderBy('nama')->get();

        $terpilih  = $layanan->firstWhere('id', (int) $request->query('service'));
        $kapsterId = $kapster->contains('id', (int) $request->query('barber'))
            ? (int) $request->query('barber')
            : null;

        $tanggalTersedia = $this->slot->tanggalTersedia($gerai);

        // satu hari satu booking, di gerai mana pun: tanggal yang jatahnya
        // sudah terpakai tidak bisa dipilih lagi
        $terpakai = Booking::jatahHarian($request->user()->id)
            ->with('barbershop')
            ->whereBetween('tanggal', [$tanggalTersedia->first()['tanggal'], $tanggalTersedia->last()['tanggal']])
            ->orderBy('jam')->get()
            ->keyBy(fn ($b) => $b->tanggal->toDateString());
        $tanggalDiminta = $tanggalTersedia->firstWhere('tanggal', $request->query('tanggal'));
        $tanggal = $tanggalDiminta
            // hari pertama yang jamnya masih ada: malam hari, slot hari ini sudah habis
            ?? $tanggalTersedia->first(fn ($t) => ! $t['libur'] && ! $terpakai->has($t['tanggal']) && $this->slot
                ->slot($gerai, Carbon::parse($t['tanggal']), $kapsterId)->contains('tersedia', true))
            ?? $tanggalTersedia->first(fn ($t) => ! $t['libur'])
            ?? $tanggalTersedia->first();

        $sudahAda = $terpakai->get($tanggal['tanggal']);

        $slotJam = $sudahAda
            ? collect()
            : $this->slot->slot($gerai, Carbon::parse($tanggal['tanggal']), $kapsterId);

        // jam yang sudah dipilih dipertahankan selama masih kosong pada pilihan baru
        $jam = old('jam', $request->query('jam'));
        $jamTerpilih = $slotJam->contains(fn ($s) => $s['jam'] === $jam && $s['tersedia']) ? $jam : null;

        $daftarLangkah = array_filter([
            'layanan'    => 'Layanan',
            'kapster'    => $kapster->isNotEmpty() ? 'Kapster' : null,
            'jadwal'     => 'Jadwal',
            'konfirmasi' => 'Konfirmasi',
        ]);

        // tanpa langkah di alamatnya: mulai dari awal, atau langsung ke langkah
        // kedua kalau layanannya sudah dipilih dari halaman gerai
        $langkah = $request->query('langkah');
        if (! is_string($langkah) || ! isset($daftarLangkah[$langkah])) {
            $langkah = array_keys($daftarLangkah)[$terpilih ? 1 : 0];
        }

        // langkah tidak bisa dilompati selama pilihan sebelumnya belum sah
        $kurang = null;
        if (! $terpilih && $langkah !== 'layanan') {
            $langkah = 'layanan';
            $kurang  = 'Pilih dulu layanan yang kamu mau.';
        } elseif ($langkah === 'konfirmasi' && ! $jamTerpilih) {
            $langkah = 'jadwal';
            $kurang  = $request->filled('jam')
                ? 'Jam itu sudah tidak tersedia. Pilih jam yang lain ya.'
                : 'Pilih dulu jam yang kamu mau.';
        }

        return view('pelanggan.booking-form', [
            'daftarLangkah'   => $daftarLangkah,
            'langkah'         => $langkah,
            'kurang'          => $kurang,
            // dibawa ke langkah lain; tanggal bawaan tidak ikut, supaya tetap
            // dicarikan ulang kalau kapsternya berganti
            'pilihan'         => array_filter([
                'service' => $terpilih?->id,
                'barber'  => $kapsterId,
                'tanggal' => $tanggalDiminta['tanggal'] ?? null,
                'jam'     => $tanggalDiminta ? $jamTerpilih : null,
            ]),
            'gerai'           => $gerai,
            'layanan'         => $layanan,
            'kapster'         => $kapster,
            'terpilih'        => $terpilih,
            'kapsterId'       => $kapsterId,
            'tanggalTersedia' => $tanggalTersedia,
            'terpakai'        => $terpakai,
            'sudahAda'        => $sudahAda,
            'bisaBatal'       => $sudahAda && $this->bisaDibatalkan($sudahAda),
            'tanggal'         => $tanggal['tanggal'],
            'libur'           => $tanggal['libur'],
            // alasan tutup, bila gerai menandai tanggal ini sebagai hari libur
            'keteranganLibur' => $tanggal['keterangan'],
            'slotJam'         => $slotJam,
            'jamTerpilih'     => $jamTerpilih,
        ]);
    }

    public function store(StoreBookingRequest $request, Barbershop $gerai): RedirectResponse
    {
        $data = $request->validated();

        try {
            $booking = DB::transaction(function () use ($data, $gerai) {
                // akun dikunci supaya dua pesanan yang dikirim bersamaan (dua tab,
                // dua gerai) tidak sama-sama lolos dari batas satu booking per hari
                User::lockForUpdate()->findOrFail(auth()->id());

                if (Booking::jatahHarian(auth()->id())->whereDate('tanggal', $data['tanggal'])->exists()) {
                    throw ValidationException::withMessages(['tanggal' => StoreBookingRequest::PESAN_SUDAH_ADA]);
                }

                // kapster ditentukan di dalam transaksi supaya pilihan otomatis
                // memakai keadaan terbaru, bukan keadaan saat halaman dibuka
                $barberId = $data['barber_id']
                    ?? $this->slot->kapsterTersedia($gerai, $data['tanggal'], $data['jam'])->first()?->id;

                $layanan = $gerai->services()->withoutGlobalScope('tenant')
                    ->where('aktif', true)->findOrFail($data['service_id']);

                return Booking::create([
                    'kode_tiket'    => Booking::buatKodeTiket(),
                    'user_id'       => auth()->id(),
                    'barbershop_id' => $gerai->id,
                    'service_id'    => $layanan->id,
                    'barber_id'     => $barberId,
                    'tanggal'       => $data['tanggal'],
                    'jam'           => $data['jam'].':00',
                    // harga disalin saat memesan: perubahan tarif nanti tidak
                    // boleh mengubah nilai pesanan yang sudah jadi
                    'harga'         => $layanan->harga,
                    'status'        => 'menunggu',
                    'catatan'       => $data['catatan'] ?? null,
                ]);
            });
        } catch (QueryException $e) {
            // batas unik (barber_id, tanggal, jam) menangkap dua pemesan yang
            // menekan tombol pada detik yang sama
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }

            return back()->withInput()->withErrors([
                'jam' => 'Slot itu baru saja diambil orang lain. Pilih jam yang lain ya.',
            ]);
        }

        return redirect()->route('tiket', $booking->kode_tiket)
            ->with('sukses', 'Pesanan kamu tercatat. Tunjukkan kode tiket ini saat datang.');
    }

    /** Halaman tiket — bisa dibuka pemesan atau pemilik gerai yang bersangkutan. */
    public function tiket(string $kode): View
    {
        $booking = Booking::withoutGlobalScope('tenant')
            ->with(['barbershop', 'service', 'barber', 'user'])
            ->where('kode_tiket', $kode)
            ->firstOrFail();

        $pengguna = auth()->user();

        abort_unless(
            $booking->user_id === $pengguna->id
            || ($pengguna->isOwner() && $pengguna->barbershop_id === $booking->barbershop_id)
            || $pengguna->isSuperadmin(),
            403
        );

        return view('pelanggan.tiket', [
            'booking'    => $booking,
            'bisaBatal'  => $this->bisaDibatalkan($booking),
            'batasBatal' => self::BATAS_BATAL_JAM,
        ]);
    }

    public function batal(Booking $booking): RedirectResponse
    {
        $booking = Booking::withoutGlobalScope('tenant')->findOrFail($booking->id);

        abort_unless($booking->user_id === auth()->id(), 403);

        if (! $this->bisaDibatalkan($booking)) {
            return back()->with('peringatan', $booking->status !== 'menunggu'
                ? 'Pesanan ini tidak bisa dibatalkan lagi.'
                : 'Pembatalan paling lambat '.self::BATAS_BATAL_JAM.' jam sebelum jadwal.');
        }

        $booking->update(['status' => 'batal']);

        return redirect()->route('booking.index')
            ->with('sukses', "Pesanan {$booking->kode_tiket} dibatalkan.");
    }

    /** Masih boleh dibatalkan selama berstatus menunggu dan belum lewat batas. */
    private function bisaDibatalkan(Booking $booking): bool
    {
        if ($booking->status !== 'menunggu') {
            return false;
        }

        return now()->lessThanOrEqualTo(
            $booking->tanggal->copy()
                ->setTimeFromTimeString($booking->jam)
                ->subHours(self::BATAS_BATAL_JAM)
        );
    }
}
