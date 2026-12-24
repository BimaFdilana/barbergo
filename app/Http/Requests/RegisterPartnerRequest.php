<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterPartnerRequest extends FormRequest
{
    /**
     * Koordinat boleh diketik dengan koma desimal — itu kebiasaan menulis angka
     * di Indonesia, dan menolaknya hanya membuat pendaftar menebak-nebak format.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(collect(['lat', 'lng'])
            ->filter(fn ($k) => is_string($this->input($k)))
            ->mapWithKeys(fn ($k) => [$k => str_replace(',', '.', trim($this->input($k)))])
            ->all());
    }

    public function rules(): array
    {
        return [
            // profil gerai
            'nama_gerai' => ['required', 'string', 'min:3', 'max:100'],
            'alamat'     => ['required', 'string', 'min:10', 'max:255'],
            'telp_gerai' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            // koordinat dibatasi ke wilayah Indonesia supaya salah tempel tidak lolos
            'lat'        => ['required', 'numeric', 'between:-11,6'],
            'lng'        => ['required', 'numeric', 'between:95,141'],
            'buka'       => ['required', 'date_format:H:i'],
            'tutup'      => ['required', 'date_format:H:i', 'after:buka'],

            // akun pemilik
            'name'     => ['required', 'string', 'min:3', 'max:80'],
            'email'    => ['required', 'email:rfc', 'max:120', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_gerai' => 'nama barbershop',
            'alamat'     => 'alamat lengkap',
            'telp_gerai' => 'nomor WhatsApp gerai',
            'lat'        => 'titik lokasi',
            'lng'        => 'titik lokasi',
            'buka'       => 'jam buka',
            'tutup'      => 'jam tutup',
            'name'       => 'nama pemilik',
            'email'      => 'email',
            'password'   => 'kata sandi',
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required'  => 'Tandai dulu lokasi gerai di peta.',
            'lng.required'  => 'Tandai dulu lokasi gerai di peta.',
            'lat.between'   => 'Titik lokasi berada di luar wilayah Indonesia.',
            'lng.between'   => 'Titik lokasi berada di luar wilayah Indonesia.',
            'tutup.after'   => 'Jam tutup harus lebih malam dari jam buka.',
            'email.unique'  => 'Email ini sudah terdaftar. Coba masuk saja.',
            'password.confirmed' => 'Ulangi kata sandi belum sama dengan kata sandi.',
        ];
    }
}
