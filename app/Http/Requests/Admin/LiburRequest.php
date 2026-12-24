<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class LiburRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'keterangan' => ['required', 'string', 'max:80'],
            'mulai'      => ['required', 'date_format:Y-m-d'],
            'selesai'    => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'keterangan.required'    => 'Tulis alasannya, misalnya "Libur Lebaran".',
            'mulai.required'         => 'Pilih tanggal mulai.',
            'selesai.required'       => 'Pilih tanggal selesai.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
