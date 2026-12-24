<?php

namespace App\Http\Requests\Admin;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Penyaring halaman keuangan: periode, jenis, kategori, dan kata kunci.
 */
class KeuanganFilterRequest extends FormRequest
{
    public const PERIODE = [
        'bulan-ini'   => 'Bulan ini',
        'bulan-lalu'  => 'Bulan lalu',
        'tiga-bulan'  => '3 bulan terakhir',
        'tahun-ini'   => 'Tahun ini',
    ];

    public function rules(): array
    {
        return [
            'periode'  => ['nullable', Rule::in(array_keys(self::PERIODE))],
            'dari'     => ['nullable', 'required_with:sampai', 'date_format:Y-m-d'],
            'sampai'   => ['nullable', 'required_with:dari', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'jenis'    => ['nullable', Rule::in(['pemasukan', 'pengeluaran'])],
            'kategori' => ['nullable', 'string', 'max:60'],
            'sumber'   => ['nullable', Rule::in(['otomatis', 'manual'])],
            'cari'     => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'dari.required_with'    => 'Isi kedua tanggal untuk rentang sendiri.',
            'sampai.required_with'  => 'Isi kedua tanggal untuk rentang sendiri.',
        ];
    }

    /** @return array{dari: Carbon, sampai: Carbon, label: string, kustom: bool, kunci: string} */
    public function rentang(): array
    {
        $v = $this->validated();

        if (! empty($v['dari']) && ! empty($v['sampai'])) {
            $dari   = Carbon::parse($v['dari'])->startOfDay();
            $sampai = Carbon::parse($v['sampai'])->startOfDay();

            return [
                'dari'   => $dari,
                'sampai' => $sampai,
                'label'  => tanggal_id($dari, 'j M Y').' – '.tanggal_id($sampai, 'j M Y'),
                'kustom' => true,
                'kunci'  => 'kustom',
            ];
        }

        $kunci = $v['periode'] ?? 'bulan-ini';

        [$dari, $sampai] = match ($kunci) {
            'bulan-lalu' => [
                today()->copy()->subMonthNoOverflow()->startOfMonth(),
                today()->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'tiga-bulan' => [today()->copy()->subMonthsNoOverflow(2)->startOfMonth(), today()],
            'tahun-ini'  => [today()->copy()->startOfYear(), today()],
            default      => [today()->copy()->startOfMonth(), today()->copy()->endOfMonth()],
        };

        return [
            'dari'   => $dari,
            'sampai' => $sampai,
            'label'  => self::PERIODE[$kunci].' · '.tanggal_id($dari, 'j M Y').' – '.tanggal_id($sampai, 'j M Y'),
            'kustom' => false,
            'kunci'  => $kunci,
        ];
    }

    /** Penyaring isi tabel, di luar periode. */
    public function saringan(): array
    {
        $v = $this->validated();

        return [
            'jenis'    => $v['jenis'] ?? null,
            'kategori' => $v['kategori'] ?? null,
            'sumber'   => $v['sumber'] ?? null,
            'cari'     => trim($v['cari'] ?? ''),
        ];
    }

    /** Seluruh kategori yang pernah dipakai gerai, plus daftar bawaan. */
    public function kategoriTersedia(): array
    {
        $dipakai = Transaction::query()->distinct()->pluck('kategori')->all();

        return collect(Transaction::KATEGORI_PENGELUARAN)
            ->merge(['Layanan', 'Produk', 'Lainnya'])
            ->merge($dipakai)
            ->unique()->sort()->values()->all();
    }
}
