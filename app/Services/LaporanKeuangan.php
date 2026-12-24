<?php

namespace App\Services;

use App\Models\Barbershop;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka-angka halaman keuangan: ringkasan, arus kas, dan laba rugi.
 *
 * Satu gerai, satu rentang tanggal. Semua penjumlahan dikerjakan database,
 * dan seluruh query dikunci pada barbershop_id secara eksplisit supaya
 * superadmin pun tidak pernah melihat angka dua gerai tercampur.
 */
class LaporanKeuangan
{
    public function __construct(
        private Barbershop $gerai,
        private Carbon $dari,
        private Carbon $sampai,
        private array $saringan = [],
    ) {}

    public static function untuk(Barbershop $gerai, Carbon $dari, Carbon $sampai, array $saringan = []): self
    {
        return new self($gerai, $dari, $sampai, $saringan);
    }

    // ================================================== ringkasan

    /**
     * Tiga kartu teratas, lengkap dengan pembanding periode sepanjang ini
     * yang berakhir tepat sebelum periode terpilih.
     *
     * @return array{pemasukan:array, pengeluaran:array, saldo:array}
     */
    public function ringkasan(): array
    {
        $panjang = $this->dari->diffInDays($this->sampai) + 1;
        $lalu    = [
            $this->dari->copy()->subDays($panjang),
            $this->dari->copy()->subDay(),
        ];

        $masuk      = $this->jumlah('pemasukan', $this->dari, $this->sampai);
        $keluar     = $this->jumlah('pengeluaran', $this->dari, $this->sampai);
        $masukLalu  = $this->jumlah('pemasukan', ...$lalu);
        $keluarLalu = $this->jumlah('pengeluaran', ...$lalu);

        return [
            'pemasukan' => [
                'label' => 'Pemasukan',
                'nilai' => $masuk,
                'delta' => $this->delta($masuk, $masukLalu),
                'baik'  => 'naik',
            ],
            'pengeluaran' => [
                'label' => 'Pengeluaran',
                'nilai' => $keluar,
                'delta' => $this->delta($keluar, $keluarLalu),
                // pengeluaran naik bukan kabar baik
                'baik'  => 'turun',
            ],
            'saldo' => [
                'label' => 'Laba periode ini',
                'nilai' => $masuk - $keluar,
                'delta' => $this->delta($masuk - $keluar, $masukLalu - $keluarLalu),
                'baik'  => 'naik',
            ],
            // saldo kas sejak gerai berdiri, tidak terpengaruh periode
            'kas' => $this->jumlah('pemasukan') - $this->jumlah('pengeluaran'),
            'bandingan' => tanggal_id($lalu[0], 'j M').' – '.tanggal_id($lalu[1], 'j M Y'),
        ];
    }

    // =================================================== arus kas

    /**
     * Pemasukan dan pengeluaran per bulan, 12 bulan sampai akhir periode.
     *
     * Bulanan, bukan harian: pemilik memakai grafik ini untuk melihat tren
     * musiman, dan garis harian terlalu berisik untuk itu.
     *
     * @return array{label:array, pemasukan:array, pengeluaran:array, saldo:array}
     */
    public function arusKasBulanan(int $bulan = 12): array
    {
        $akhir = $this->sampai->copy()->endOfMonth();
        $awal  = $akhir->copy()->subMonthsNoOverflow($bulan - 1)->startOfMonth();

        $baris = $this->dasar()
            ->whereBetween('tanggal', [$awal, $akhir])
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') AS bulan, jenis, SUM(nominal) AS total")
            ->groupBy('bulan', 'jenis')
            ->get()
            ->groupBy('jenis')
            ->map(fn ($g) => $g->pluck('total', 'bulan'));

        $masuk  = $baris['pemasukan']   ?? collect();
        $keluar = $baris['pengeluaran'] ?? collect();

        $label = $pemasukan = $pengeluaran = $saldo = [];

        for ($b = $awal->copy(); $b->lessThanOrEqualTo($akhir); $b->addMonthNoOverflow()) {
            $kunci = $b->format('Y-m');

            $label[]       = $b->toDateString();
            $pemasukan[]   = (int) ($masuk[$kunci] ?? 0);
            $pengeluaran[] = (int) ($keluar[$kunci] ?? 0);
            $saldo[]       = end($pemasukan) - end($pengeluaran);
        }

        return compact('label', 'pemasukan', 'pengeluaran', 'saldo');
    }

    // ================================================= laba rugi

    /**
     * Laporan laba rugi sederhana: pendapatan dan beban per kategori.
     *
     * @return array{pendapatan:Collection, beban:Collection, totalPendapatan:int,
     *     totalBeban:int, laba:int, margin:?float}
     */
    public function labaRugi(): array
    {
        $perKategori = fn (string $jenis) => $this->dasar()
            ->where('jenis', $jenis)
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->selectRaw('kategori, SUM(nominal) AS total, COUNT(*) AS jumlah')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        $pendapatan = $perKategori('pemasukan');
        $beban      = $perKategori('pengeluaran');

        $totalPendapatan = (int) $pendapatan->sum('total');
        $totalBeban      = (int) $beban->sum('total');

        // porsi tiap kategori terhadap totalnya, supaya tabel bisa dibaca cepat
        $porsi = function (Collection $baris, int $total) {
            return $baris->map(fn ($r) => (object) [
                'kategori' => $r->kategori,
                'total'    => (int) $r->total,
                'jumlah'   => (int) $r->jumlah,
                'persen'   => $total > 0 ? round($r->total / $total * 100, 1) : 0.0,
            ]);
        };

        return [
            'pendapatan'      => $porsi($pendapatan, $totalPendapatan),
            'beban'           => $porsi($beban, $totalBeban),
            'totalPendapatan' => $totalPendapatan,
            'totalBeban'      => $totalBeban,
            'laba'            => $totalPendapatan - $totalBeban,
            'margin'          => $totalPendapatan > 0
                ? round(($totalPendapatan - $totalBeban) / $totalPendapatan * 100, 1)
                : null,
        ];
    }

    // ================================================== transaksi

    /** Daftar transaksi sesuai penyaring, siap dipaginasi. */
    public function transaksi(int $perHalaman = 25): LengthAwarePaginator
    {
        return $this->kueriTransaksi()->paginate($perHalaman)->withQueryString();
    }

    /** Daftar penuh tanpa paginasi, untuk ekspor. */
    public function semuaTransaksi(): Collection
    {
        return $this->kueriTransaksi()->get();
    }

    /** Jumlah baris dan nilai bersih dari hasil saringan yang sedang tampil. */
    public function totalSaringan(): array
    {
        $dasar = fn () => $this->kueriTransaksi()->reorder();

        return [
            'baris'       => $dasar()->count(),
            'pemasukan'   => (int) $dasar()->where('jenis', 'pemasukan')->sum('nominal'),
            'pengeluaran' => (int) $dasar()->where('jenis', 'pengeluaran')->sum('nominal'),
        ];
    }

    private function kueriTransaksi(): Builder
    {
        $s = $this->saringan;

        return $this->dasar()
            ->with('booking:id,kode_tiket')
            ->whereBetween('tanggal', [$this->dari, $this->sampai])
            ->when(! empty($s['jenis']), fn ($q) => $q->where('jenis', $s['jenis']))
            ->when(! empty($s['kategori']), fn ($q) => $q->where('kategori', $s['kategori']))
            ->when(($s['sumber'] ?? null) === 'otomatis', fn ($q) => $q->where('otomatis', true))
            ->when(($s['sumber'] ?? null) === 'manual', fn ($q) => $q->where('otomatis', false))
            ->when(! empty($s['cari']), fn ($q) => $q->where(fn ($w) => $w
                ->where('deskripsi', 'like', '%'.$s['cari'].'%')
                ->orWhere('kategori', 'like', '%'.$s['cari'].'%')))
            ->orderByDesc('tanggal')->orderByDesc('id');
    }

    // =================================================== pembantu

    private function dasar(): Builder
    {
        return Transaction::withoutGlobalScope('tenant')
            ->where('transactions.barbershop_id', $this->gerai->id);
    }

    private function jumlah(string $jenis, ?Carbon $dari = null, ?Carbon $sampai = null): int
    {
        $q = $this->dasar()->where('jenis', $jenis);

        return (int) ($dari ? $q->whereBetween('tanggal', [$dari, $sampai]) : $q)->sum('nominal');
    }

    private function delta(float $sekarang, float $sebelum): ?float
    {
        if ($sebelum == 0.0) {
            return $sekarang == 0.0 ? 0.0 : null;
        }

        return round(($sekarang - $sebelum) / abs($sebelum) * 100, 1);
    }
}
