<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LayananRequest extends FormRequest
{
    public function rules(): array
    {
        $gerai = $this->user()->barbershop_id;

        return [
            'nama' => [
                'required', 'string', 'max:80',
                // nama layanan harus unik di dalam gerai sendiri, bukan global
                Rule::unique('services')
                    ->where(fn ($q) => $q->where('barbershop_id', $gerai))
                    ->ignore($this->route('layanan')),
            ],
            'deskripsi'    => ['nullable', 'string', 'max:500'],
            'harga'        => ['required', 'integer', 'min:1000', 'max:10000000'],
            'durasi_menit' => ['required', 'integer', 'min:15', 'max:240'],
            'foto'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'aktif'        => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // formulir mengirim harga sebagai "45.000"; titik pemisah ribuan dibuang
        if ($this->filled('harga')) {
            $this->merge(['harga' => (int) preg_replace('/\D/', '', (string) $this->input('harga'))]);
        }
    }

    public function messages(): array
    {
        return [
            'nama.required'         => 'Nama layanan wajib diisi.',
            'nama.unique'           => 'Gerai ini sudah punya layanan dengan nama itu.',
            'harga.required'        => 'Isi tarif layanannya.',
            'harga.min'             => 'Tarif minimal Rp 1.000.',
            'durasi_menit.min'      => 'Durasi minimal 15 menit.',
            'durasi_menit.max'      => 'Durasi maksimal 240 menit (4 jam).',
            'foto.image'            => 'Berkas yang diunggah harus berupa gambar.',
            'foto.max'              => 'Ukuran foto maksimal 3 MB.',
        ];
    }

    /** Nilai siap simpan, lengkap dengan slug dan status aktif. */
    public function layanan(): array
    {
        return [
            'nama'         => $this->string('nama')->trim()->value(),
            'deskripsi'    => $this->string('deskripsi')->trim()->value() ?: null,
            'harga'        => $this->integer('harga'),
            'durasi_menit' => $this->integer('durasi_menit'),
            'aktif'        => $this->boolean('aktif'),
        ];
    }
}
