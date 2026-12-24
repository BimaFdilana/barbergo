<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Penyaring halaman Booking: status, tanggal, kapster, dan kata kunci. */
class BookingFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status'  => ['nullable', Rule::in(['semua', ...Booking::STATUS])],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kapster' => ['nullable', 'integer'],
            'cari'    => ['nullable', 'string', 'max:80'],
        ];
    }

    /** @return array{status: string, tanggal: ?string, kapster: ?int, cari: string} */
    public function saringan(): array
    {
        $v = $this->validated();

        return [
            // yang masih menunggu adalah yang perlu dikerjakan pemilik
            'status'  => $v['status'] ?? 'menunggu',
            'tanggal' => $v['tanggal'] ?? null,
            'kapster' => isset($v['kapster']) ? (int) $v['kapster'] : null,
            'cari'    => trim($v['cari'] ?? ''),
        ];
    }
}
