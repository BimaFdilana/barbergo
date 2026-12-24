<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'min:3', 'max:80'],
            'email'    => ['required', 'email:rfc', 'max:120', 'unique:users,email'],
            'telp'     => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'     => 'nama lengkap',
            'email'    => 'email',
            'telp'     => 'nomor WhatsApp',
            'password' => 'kata sandi',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'        => 'Email ini sudah terdaftar. Coba masuk saja.',
            'password.confirmed'  => 'Ulangi kata sandi belum sama dengan kata sandi.',
            'telp.regex'          => 'Nomor WhatsApp hanya boleh berisi angka, spasi, dan tanda + - ( ).',
        ];
    }
}
