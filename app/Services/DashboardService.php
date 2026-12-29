<?php

namespace App\Services;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung seluruh angka dashboard mitra dalam satu tempat.
 *
 * Tiap method menghasilkan data satu widget dan sudah terkunci pada satu
 * gerai, jadi controller tidak perlu menyusun query sendiri. Semua agregasi
 * dikerjakan database — tidak ada koleksi besar yang ditarik ke PHP lalu
 * dijumlahkan di sana.
 */
class DashboardService
{
    /** Jam yang dipakai bila gerai belum mengisi jam operasionalnya. */
    public const JAM_CADANGAN = [9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20];

    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** @var array<int>|null jam buka gerai, dihitung sekali per permintaan */
    private ?array $jam = null;

    /** @var array<string, mixed> hasil hitungan yang dipakai lebih dari satu KPI */
    private array $memo = [];

    public function __construct(
        private Barbershop $gerai,
        private Carbon $dari,
        private Carbon $sampai,
    ) {}

    /**
     * Jam yang ditampilkan heatmap dan timeline, diambil dari jam operasional
     * gerai — bukan rentang tetap, karena gerai yang buka sampai pukul 22.00
     * akan kehilangan booking jam 21.00 kalau dipatok 09–20.
     */
    public function jamOperasi(): array
    {
        if ($this->jam !== null) {
            return $this->jam;
        }

        $jam = OperatingHour::withoutGlobalScope('tenant')
            ->where('barbershop_id', $this->gerai->id)
            ->where('tutup', false)
            // alias sengaja tidak bernama `buka`/`tutup`: kolom `tutup` milik
            // model ini di-cast ke boolean, sehingga 22 akan berubah jadi true
            ->selectRaw('MIN(HOUR(jam_buka)) AS mulai_jam, MAX(HOUR(jam_tutup)) AS akhir_jam')
            ->first();

        if (! $jam || $jam->mulai_jam === null || $jam->akhir_jam <= $jam->mulai_jam) {
            return $this->jam = self::JAM_CADANGAN;
        }

        // jam tutup tidak ikut: slot terakhir mulai satu jam sebelumnya
        return $this->jam = range((int) $jam->mulai_jam, (int) $jam->akhir_jam - 1);
    }

    public static function untuk(Barbershop $gerai, Carbon $dari, Carbon $sampai): self
    {
        return new self($gerai, $dari, $sampai);
    }

    // ================================================== BARIS 1 — KPI

    /**
     * Enam kartu KPI, tiap kartu lengkap dengan pembanding periode lalu.
     *
     * @return array<string, array{label:string, nilai:string, mentah:int|float,
     *     delta:?float, arah:string, bandingan:string, satuan:string}>
     */
    public function kpi(): array
    {
        $hariIni  = today();
        $kemarin  = today()->subDay();
        $bulanIni = [today()->copy()->startOfMonth(), today()->copy()->endOfMonth()];
        $bulanLalu = [
            today()->copy()->subMonth()->startOfMonth(),
            today()->copy()->subMonth()->endOfMonth(),
        ];

        $pendapatanHariIni = $this->pemasukan($hariIni, $hariIni);
        $pendapatanKemarin = $this->pemasukan($kemarin, $kemarin);

        $bookingHariIni = $this->booking()->whereDate('tanggal', $hariIni)->count();
        $menunggu = $this->booking()->whereDate('tanggal', '>=', $hariIni)
            ->where('status', 'menunggu')->count();

        $pelanggan = $this->booking()->distinct()->count('user_id');
        $pelangganBaru = $this->booking()
            ->whereNotIn('user_id', $this->booking()->where('tanggal', '<', $bulanIni[0])->select('user_id'))
            ->whereBetween('tanggal', $bulanIni)
            ->distinct()->count('user_id');

        $arpuIni  = $this->arpu(...$bulanIni);
        $arpuLalu = $this->arpu(...$bulanLalu);

        $hadirIni  = $this->tingkatKehadiran(...$bulanIni);
        $hadirLalu = $this->tingkatKehadiran(...$bulanLalu);

        $saldo = $this->pemasukan() - $this->pengeluaran();
        $arahBulanIni = $this->pemasukan(...$bulanIni) - $this->pengeluaran(...$bulanIni);

        return [
            'pendapatan' => [
                'label'     => 'Pendapatan hari ini',
                'nilai'     => rupiah($pendapatanHariIni),
                'mentah'    => $pendapatanHariIni,
                'delta'     => $this->delta($pendapatanHariIni, $pendapatanKemarin),
                // dari nol tidak ada persentase kenaikan yang bisa dihitung
                'bandingan' => $pendapatanKemarin === 0 && $pendapatanHariIni > 0 ? 'kemarin '.rupiah(0) : 'vs kemarin',
                'sparkline' => $this->sparklinePendapatan(),
            ],
            'booking' => [
                'label'     => 'Booking hari ini',
                'nilai'     => (string) $bookingHariIni,
                'mentah'    => $bookingHariIni,
                'delta'     => null,
                'bandingan' => $menunggu.' menunggu dilayani',
            ],
            'pelanggan' => [
                'label'     => 'Pelanggan unik',
                'nilai'     => number_format($pelanggan, 0, ',', '.'),
                'mentah'    => $pelanggan,
                'delta'     => null,
                'bandingan' => '+'.$pelangganBaru.' baru bulan ini',
            ],
            'arpu' => [
                'label'     => 'Rata-rata transaksi',
                'nilai'     => rupiah((int) round($arpuIni)),
                'mentah'    => $arpuIni,
                'delta'     => $this->delta($arpuIni, $arpuLalu),
                'bandingan' => 'vs bulan lalu',
            ],
            'kehadiran' => [
                'label'     => 'Tingkat kehadiran',
                'nilai'     => number_format($hadirIni, 1, ',', '.').'%',
                'mentah'    => $hadirIni,
                'delta'     => $this->delta($hadirIni, $hadirLalu),
                'bandingan' => 'vs bulan lalu',
            ],
            'saldo' => [
                'label'     => 'Saldo kas',
                'nilai'     => rupiah($saldo),
                'mentah'    => $saldo,
                'delta'     => null,
                'bandingan' => ($arahBulanIni >= 0 ? '+' : '−').rupiah(abs($arahBulanIni)).' bulan ini',
                'arahKas'   => $arahBulanIni >= 0 ? 'naik' : 'turun',
            ],
        ];
    }

    /** Pendapatan 14 hari terakhir untuk sparkline kartu KPI. */
    private function sparklinePendapatan(): array
    {
        $mulai = today()->copy()->subDays(13);

        $perHari = $this->transaksi()->masuk()
            ->whereBetween('tanggal', [$mulai, today()])
            ->selectRaw('tanggal, SUM(nominal) AS total')
            ->groupBy('tanggal')->pluck('total', 'tanggal');

        return collect(range(0, 13))
            ->map(fn ($n) => (int) ($perHari[$mulai->copy()->addDays($n)->toDateString()] ?? 0))
            ->all();
    }

    // ============================================ BARIS 2 — ARUS KAS

    /**
     * Pemasukan dan pengeluaran harian sepanjang periode terpilih.
     *
     * @return array{tanggal:array, pemasukan:array, pengeluaran:array}
     */
    public function arusKas(): array
    {
        $perHari = $this->transaksi()
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->selectRaw('tanggal, jenis, SUM(nominal) AS total')
            ->groupBy('tanggal', 'jenis')
            ->get()
            ->groupBy('jenis')
            // `tanggal` di-cast ke Carbon, sedangkan kunci array harus string
            // tanggal murni supaya pencarian per hari di bawah ini cocok
            ->map(fn ($g) => $g->mapWithKeys(
                fn ($r) => [$r->tanggal->toDateString() => (int) $r->total]
            ));

        $masuk  = $perHari['pemasukan']   ?? collect();
        $keluar = $perHari['pengeluaran'] ?? collect();

        $tanggal = $pemasukan = $pengeluaran = [];

        for ($d = $this->dari->copy(); $d->lessThanOrEqualTo($this->sampai); $d->addDay()) {
            $kunci = $d->toDateString();
            $tanggal[]     = $kunci;
            $pemasukan[]   = (int) ($masuk[$kunci] ?? 0);
            $pengeluaran[] = (int) ($keluar[$kunci] ?? 0);
        }

        return compact('tanggal', 'pemasukan', 'pengeluaran');
    }

    /** Komposisi pendapatan per layanan: 5 teratas + "Lainnya". */
    public function komposisiLayanan(): Collection
    {
        $semua = $this->booking()
            ->where('status', 'selesai')
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->join('services', 'services.id', '=', 'bookings.service_id')
            ->selectRaw('services.nama, SUM(bookings.harga) AS total, COUNT(*) AS jumlah')
            ->groupBy('services.nama')
            ->orderByDesc('total')
            ->get();

        $lima = $semua->take(5)->values();
        $sisa = $semua->skip(5);

        if ($sisa->isNotEmpty()) {
            $lima->push((object) [
                'nama'   => 'Lainnya',
                'total'  => $sisa->sum('total'),
                'jumlah' => $sisa->sum('jumlah'),
            ]);
        }

        return $lima;
    }

    // ================================= BARIS 3 — ANALITIK OPERASIONAL

    /**
     * Matriks hari × jam berisi jumlah booking.
     *
     * Dipakai pemilik untuk tahu kapan harus menambah kapster.
     */
    public function heatmapJam(): array
    {
        $baris = $this->booking()
            ->whereIn('status', ['menunggu', 'selesai'])
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->selectRaw('DAYOFWEEK(tanggal) AS dow, HOUR(jam) AS jam, COUNT(*) AS jumlah')
            ->groupBy('dow', 'jam')
            ->get();

        // DAYOFWEEK MySQL: 1 = Minggu … 7 = Sabtu. Kita mulai dari Senin.
        $peta = [];
        foreach ($baris as $b) {
            $hari = self::HARI[((int) $b->dow + 5) % 7];
            $peta[$hari][(int) $b->jam] = (int) $b->jumlah;
        }

        $matriks = [];
        foreach (self::HARI as $hari) {
            foreach ($this->jamOperasi() as $jam) {
                $matriks[$hari][$jam] = $peta[$hari][$jam] ?? 0;
            }
        }

        return $matriks;
    }

    /** Performa tiap kapster: jumlah booking, pendapatan, dan rata-rata rating. */
    public function performaKapster(): Collection
    {
        $booking = $this->booking()
            ->where('status', 'selesai')
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->whereNotNull('barber_id')
            ->selectRaw('barber_id, COUNT(*) AS jumlah, SUM(harga) AS pendapatan')
            ->groupBy('barber_id')
            ->get()->keyBy('barber_id');

        $rating = Review::withoutGlobalScope('tenant')
            ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
            ->where('reviews.barbershop_id', $this->gerai->id)
            ->whereNotNull('bookings.barber_id')
            ->selectRaw('bookings.barber_id, AVG(reviews.rating) AS rata')
            ->groupBy('bookings.barber_id')
            ->pluck('rata', 'barber_id');

        return Barber::withoutGlobalScope('tenant')
            ->where('barbershop_id', $this->gerai->id)
            ->where('aktif', true)
            ->get()
            ->map(fn ($k) => (object) [
                'nama'       => $k->nama,
                'foto'       => $k->foto,
                'jumlah'     => (int) ($booking[$k->id]->jumlah ?? 0),
                'pendapatan' => (int) ($booking[$k->id]->pendapatan ?? 0),
                'rating'     => isset($rating[$k->id]) ? round((float) $rating[$k->id], 1) : null,
            ])
            ->sortByDesc('jumlah')
            ->values();
    }

    // ========================== BARIS 4 — LAYANAN, FUNNEL, KEPUASAN

    public function layananTerlaris(int $batas = 5): Collection
    {
        return $this->booking()
            ->where('status', 'selesai')
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->join('services', 'services.id', '=', 'bookings.service_id')
            ->selectRaw('services.nama, COUNT(*) AS jumlah, SUM(bookings.harga) AS pendapatan')
            ->groupBy('services.nama')
            ->orderByDesc('jumlah')
            ->take($batas)
            ->get();
    }

    /**
     * Perjalanan satu booking: dibuat → selesai → diulas, plus yang gagal.
     *
     * Menjawab pertanyaan nyata pemilik: berapa banyak tiket yang hangus.
     */
    public function funnel(): array
    {
        $dasar = fn () => $this->booking()->whereBetween('tanggal', [$this->dari, $this->sampai]);

        $dibuat  = $dasar()->count();
        $hadir   = $dasar()->whereIn('status', ['menunggu', 'selesai'])->count();
        $selesai = $dasar()->where('status', 'selesai')->count();
        $diulas  = $dasar()->where('status', 'selesai')->whereHas('review')->count();

        $tahap = [
            ['label' => 'Booking dibuat', 'jumlah' => $dibuat],
            ['label' => 'Tidak batal',    'jumlah' => $hadir],
            ['label' => 'Selesai',        'jumlah' => $selesai],
            ['label' => 'Diulas',         'jumlah' => $diulas],
        ];

        foreach ($tahap as $i => $t) {
            $tahap[$i]['persen'] = $dibuat > 0 ? round($t['jumlah'] / $dibuat * 100, 1) : 0.0;
            $tahap[$i]['konversi'] = $i === 0 || $tahap[$i - 1]['jumlah'] === 0
                ? null
                : round($t['jumlah'] / $tahap[$i - 1]['jumlah'] * 100, 1);
        }

        return [
            'tahap'  => $tahap,
            'batal'  => $dasar()->where('status', 'batal')->count(),
            'hangus' => $dasar()->where('status', 'hangus')->count(),
        ];
    }

    public function kepuasan(): array
    {
        $ulasan = Review::withoutGlobalScope('tenant')
            ->where('barbershop_id', $this->gerai->id);

        $distribusi = (clone $ulasan)
            ->selectRaw('rating, COUNT(*) AS jumlah')
            ->groupBy('rating')->pluck('jumlah', 'rating');

        $total = $distribusi->sum();

        return [
            'rata'       => $total > 0 ? round((float) (clone $ulasan)->avg('rating'), 1) : null,
            'jumlah'     => $total,
            'distribusi' => collect([5, 4, 3, 2, 1])
                ->mapWithKeys(fn ($b) => [$b => (int) ($distribusi[$b] ?? 0)])->all(),
            'terbaru'    => (clone $ulasan)->with('user:id,name,avatar')
                ->latest('tanggal')->take(2)->get(),
        ];
    }

    // ============================== BARIS 5 — OPERASIONAL HARIAN

    /** Jadwal hari ini per jam, termasuk slot yang masih kosong. */
    public function jadwalHariIni(): Collection
    {
        $booking = $this->booking()
            ->with(['user:id,name,avatar', 'service:id,nama', 'barber:id,nama'])
            ->whereDate('tanggal', today())
            ->whereIn('status', ['menunggu', 'selesai'])
            ->orderBy('jam')
            ->get()
            ->groupBy(fn ($b) => (int) substr($b->jam, 0, 2));

        $sekarang = (int) now()->format('H');

        return collect($this->jamOperasi())->map(fn ($jam) => (object) [
            'jam'      => sprintf('%02d.00', $jam),
            'angka'    => $jam,
            'isi'      => $booking[$jam] ?? collect(),
            'lewat'    => $jam < $sekarang,
            'sekarang' => $jam === $sekarang,
        ]);
    }

    public function bookingTerbaru(int $batas = 10): Collection
    {
        return $this->booking()
            ->with(['user:id,name,avatar', 'service:id,nama', 'barber:id,nama'])
            ->orderByDesc('tanggal')->orderByDesc('jam')
            ->take($batas)->get();
    }

    /** Hal-hal yang perlu perhatian pemilik hari ini. */
    public function notifikasi(): Collection
    {
        $catatan = collect();

        $menungguHariIni = $this->booking()->whereDate('tanggal', today())
            ->where('status', 'menunggu')->count();

        if ($menungguHariIni > 0) {
            $catatan->push((object) [
                'jenis' => 'info',
                'teks'  => "{$menungguHariIni} tiket hari ini belum divalidasi.",
            ]);
        }

        $saldo = $this->pemasukan() - $this->pengeluaran();
        if ($saldo < 0) {
            $catatan->push((object) [
                'jenis' => 'critical',
                'teks'  => 'Saldo kas minus '.rupiah(abs($saldo)).'. Periksa catatan pengeluaran.',
            ]);
        }

        $penuh = $this->booking()
            ->whereBetween('tanggal', [today(), today()->copy()->addDays(6)])
            ->whereIn('status', ['menunggu', 'selesai'])
            ->selectRaw('tanggal, jam, COUNT(*) AS jumlah')
            ->groupBy('tanggal', 'jam')
            ->havingRaw('COUNT(*) >= ?', [max(1, $this->jumlahKapster())])
            ->count();

        if ($penuh > 0) {
            $catatan->push((object) [
                'jenis' => 'warning',
                'teks'  => "{$penuh} slot jam minggu ini sudah penuh — pertimbangkan menambah kapster.",
            ]);
        }

        return $catatan;
    }

    // ====================================================== pembantu

    private function booking()
    {
        // kolom diberi nama tabel: sebagian query menggabungkan `services`,
        // yang juga punya kolom barbershop_id
        return Booking::withoutGlobalScope('tenant')
            ->where('bookings.barbershop_id', $this->gerai->id);
    }

    private function transaksi()
    {
        return Transaction::withoutGlobalScope('tenant')->where('barbershop_id', $this->gerai->id);
    }

    /**
     * Ingat hasil hitungan dalam satu request.
     *
     * Beberapa KPI memakai angka yang sama — "rata-rata transaksi" butuh
     * pemasukan dan jumlah booking selesai yang juga dipakai kartu lain, dan
     * saldo kas dihitung dua kali untuk periode ini dan pembanding. Tanpa ini
     * dashboard menembak query yang persis sama berkali-kali ke database.
     */
    private function ingat(string $kunci, callable $hitung)
    {
        return $this->memo[$kunci] ??= $hitung();
    }

    private function jumlahKapster(): int
    {
        return $this->ingat('kapster', fn () => Barber::withoutGlobalScope('tenant')
            ->where('barbershop_id', $this->gerai->id)->where('aktif', true)->count());
    }

    private function pemasukan(?Carbon $dari = null, ?Carbon $sampai = null): int
    {
        return $this->ingat('masuk:'.$this->rentangKunci($dari, $sampai), function () use ($dari, $sampai) {
            $q = $this->transaksi()->masuk();

            return (int) ($dari ? $q->whereBetween('tanggal', [$dari, $sampai]) : $q)->sum('nominal');
        });
    }

    private function pengeluaran(?Carbon $dari = null, ?Carbon $sampai = null): int
    {
        return $this->ingat('keluar:'.$this->rentangKunci($dari, $sampai), function () use ($dari, $sampai) {
            $q = $this->transaksi()->keluar();

            return (int) ($dari ? $q->whereBetween('tanggal', [$dari, $sampai]) : $q)->sum('nominal');
        });
    }

    /** Jumlah booking berstatus `selesai` pada satu rentang. */
    private function jumlahSelesai(Carbon $dari, Carbon $sampai): int
    {
        return $this->ingat('selesai:'.$this->rentangKunci($dari, $sampai), fn () => $this->booking()
            ->where('status', 'selesai')
            ->whereBetween('tanggal', [$dari, $sampai])->count());
    }

    private function rentangKunci(?Carbon $dari, ?Carbon $sampai): string
    {
        return $dari ? $dari->toDateString().'~'.$sampai->toDateString() : 'semua';
    }

    private function arpu(Carbon $dari, Carbon $sampai): float
    {
        $jumlah = $this->jumlahSelesai($dari, $sampai);

        return $jumlah > 0 ? $this->pemasukan($dari, $sampai) / $jumlah : 0.0;
    }

    private function tingkatKehadiran(Carbon $dari, Carbon $sampai): float
    {
        $total = $this->ingat('hadir-total:'.$this->rentangKunci($dari, $sampai), fn () => $this->booking()
            ->whereIn('status', ['selesai', 'hangus', 'batal'])
            ->whereBetween('tanggal', [$dari, $sampai])->count());

        if ($total === 0) {
            return 0.0;
        }

        return round($this->jumlahSelesai($dari, $sampai) / $total * 100, 1);
    }

    /** Selisih persen terhadap periode pembanding; null bila tidak bisa dihitung. */
    private function delta(float $sekarang, float $sebelum): ?float
    {
        if ($sebelum == 0.0) {
            return $sekarang > 0 ? null : 0.0;
        }

        return round(($sekarang - $sebelum) / $sebelum * 100, 1);
    }
}
