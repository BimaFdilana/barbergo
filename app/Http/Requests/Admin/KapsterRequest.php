<?php

namespace App\Http\Requests\Admin;

use App\Models\OperatingHour;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KapsterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama'         => ['required', 'string', 'max:80'],
            'spesialisasi' => ['nullable', 'string', 'max:60'],
            'telp'         => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'foto'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'aktif'        => ['nullable', 'boolean'],
            'hari_kerja'   => ['required', 'array', 'min:1'],
            'hari_kerja.*' => [Rule::in(OperatingHour::HARI)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'       => 'Nama kapster wajib diisi.',
            'telp.regex'          => 'Nomor telepon hanya boleh berisi angka, spasi, +, - dan ( ).',
            'hari_kerja.required' => 'Pilih minimal satu hari kerja.',
            'hari_kerja.min'      => 'Pilih minimal satu hari kerja.',
            'foto.max'            => 'Ukuran foto maksimal 3 MB.',
        ];
    }

    public function kapster(): array
    {
        return [
            'nama'         => $this->string('nama')->trim()->value(),
            'spesialisasi' => $this->string('spesialisasi')->trim()->value() ?: null,
            'telp'         => $this->string('telp')->trim()->value() ?: null,
            'aktif'        => $this->boolean('aktif'),
            // disimpan urut hari supaya tampilannya konsisten
            'hari_kerja'   => array_values(array_intersect(
                OperatingHour::HARI,
                $this->input('hari_kerja', [])
            )),
        ];
    }
}
