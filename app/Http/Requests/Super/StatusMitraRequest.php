<?php

namespace App\Http\Requests\Super;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Perubahan status mitra oleh super admin.
 *
 * Menolak dan membekukan wajib disertai catatan: keputusan itu memutus
 * penghasilan orang, jadi harus ada alasan tertulis yang bisa dibaca ulang
 * dan disampaikan ke pemiliknya.
 */
class StatusMitraRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status'  => ['required', Rule::in(['menunggu', 'aktif', 'ditolak', 'nonaktif'])],
            'catatan' => [
                Rule::requiredIf(fn () => in_array($this->input('status'), ['ditolak', 'nonaktif'], true)),
                'nullable', 'string', 'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Tulis alasannya — pemilik gerai berhak tahu kenapa keputusannya begitu.',
        ];
    }
}
