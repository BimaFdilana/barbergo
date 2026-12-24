<?php

namespace App\Http\Requests\Admin;

use App\Models\OperatingHour;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Jam buka mingguan dan kuota tamu per jam.
 */
class JadwalRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kuota_slot'       => ['nullable', 'integer', 'min:1', 'max:50'],
            'hari'             => ['required', 'array', 'size:7'],
            'hari.*.tutup'     => ['nullable', 'boolean'],
            'hari.*.jam_buka'  => ['nullable', 'date_format:H:i'],
            'hari.*.jam_tutup' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $adaBuka = false;

            foreach (OperatingHour::HARI as $hari) {
                $baris = $this->input("hari.{$hari}", []);

                if (filled($baris['tutup'] ?? null)) {
                    continue;
                }

                $buka  = $baris['jam_buka'] ?? null;
                $tutup = $baris['jam_tutup'] ?? null;

                if (blank($buka) || blank($tutup)) {
                    $validator->errors()->add("hari.{$hari}.jam_buka",
                        "Isi jam buka dan tutup hari {$hari}, atau centang Tutup.");
                    continue;
                }

                if (Carbon::parse($tutup)->lessThanOrEqualTo(Carbon::parse($buka))) {
                    $validator->errors()->add("hari.{$hari}.jam_tutup",
                        "Jam tutup hari {$hari} harus setelah jam buka.");
                    continue;
                }

                $adaBuka = true;
            }

            // gerai yang tutup tujuh hari tidak akan pernah bisa menerima booking
            if (! $adaBuka) {
                $validator->errors()->add('hari', 'Setidaknya satu hari harus buka.');
            }
        }];
    }

    /** @return array<string, array{jam_buka:?string, jam_tutup:?string, tutup:bool}> */
    public function jadwal(): array
    {
        $hasil = [];

        foreach (OperatingHour::HARI as $hari) {
            $baris = $this->input("hari.{$hari}", []);
            $tutup = filled($baris['tutup'] ?? null);

            $hasil[$hari] = [
                'tutup'     => $tutup,
                'jam_buka'  => $tutup ? null : ($baris['jam_buka'] ?? null).':00',
                'jam_tutup' => $tutup ? null : ($baris['jam_tutup'] ?? null).':00',
            ];
        }

        return $hasil;
    }
}
