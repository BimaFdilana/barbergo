<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Pemilih periode global dashboard: 7 / 30 / 90 hari, atau rentang sendiri.
 */
class PeriodeRequest extends FormRequest
{
    public const PILIHAN = [7 => '7 hari', 30 => '30 hari', 90 => '90 hari'];

    public function rules(): array
    {
        return [
            'periode' => ['nullable', 'integer', 'in:'.implode(',', array_keys(self::PILIHAN))],
            'dari'    => ['nullable', 'required_with:sampai', 'date_format:Y-m-d'],
            'sampai'  => ['nullable', 'required_with:dari', 'date_format:Y-m-d',
                          'after_or_equal:dari', 'before_or_equal:'.today()->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'sampai.after_or_equal'  => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'sampai.before_or_equal' => 'Rentang tidak bisa melewati hari ini.',
            'dari.required_with'     => 'Isi kedua tanggal untuk rentang sendiri.',
            'sampai.required_with'   => 'Isi kedua tanggal untuk rentang sendiri.',
        ];
    }

    /** @return array{dari: Carbon, sampai: Carbon, hari: int, kustom: bool} */
    public function rentang(): array
    {
        $v = $this->validated();

        if (! empty($v['dari']) && ! empty($v['sampai'])) {
            $dari   = Carbon::parse($v['dari'])->startOfDay();
            $sampai = Carbon::parse($v['sampai'])->startOfDay();

            return [
                'dari'   => $dari,
                'sampai' => $sampai,
                'hari'   => $dari->diffInDays($sampai) + 1,
                'kustom' => true,
            ];
        }

        $hari = (int) ($v['periode'] ?? 30);

        return [
            'dari'   => today()->copy()->subDays($hari - 1),
            'sampai' => today(),
            'hari'   => $hari,
            'kustom' => false,
        ];
    }
}
