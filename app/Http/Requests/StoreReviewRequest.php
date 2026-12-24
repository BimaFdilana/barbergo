<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'rating'   => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return ['rating' => 'rating', 'komentar' => 'komentar'];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Pilih dulu berapa bintang yang kamu beri.',
            'rating.between'  => 'Rating hanya dari 1 sampai 5 bintang.',
        ];
    }
}
