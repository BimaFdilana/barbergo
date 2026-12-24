<?php

namespace App\Http\Requests;

use App\Models\Barbershop;
use App\Services\SlotService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function gerai(): Barbershop
    {
        return $this->route('gerai');
    }

    public function rules(): array
    {
        $gerai = $this->gerai();

        return [
            'service_id' => [
                'required', 'integer',
                Rule::exists('services', 'id')
                    ->where('barbershop_id', $gerai->id)
                    ->where('aktif', true),
            ],
            'barber_id' => [
                'nullable', 'integer',
                Rule::exists('barbers', 'id')
                    ->where('barbershop_id', $gerai->id)
                    ->where('aktif', true),
            ],
            'tanggal' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.today()->toDateString(),
                'before_or_equal:'.today()->addDays(SlotService::HARI_KE_DEPAN - 1)->toDateString(),
            ],
            'jam'     => ['required', 'date_format:H:i'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'layanan',
            'barber_id'  => 'kapster',
            'tanggal'    => 'tanggal',
            'jam'        => 'jam',
            'catatan'    => 'catatan',
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required'    => 'Pilih dulu layanan yang kamu mau.',
            'service_id.exists'      => 'Layanan itu tidak tersedia di gerai ini.',
            'barber_id.exists'       => 'Kapster itu tidak tersedia di gerai ini.',
            'tanggal.after_or_equal' => 'Tanggal yang sudah lewat tidak bisa dipesan.',
            'tanggal.before_or_equal'=> 'Pemesanan hanya dibuka sampai dua minggu ke depan.',
            'jam.required'           => 'Pilih dulu jam yang kamu mau.',
        ];
    }

    /**
     * Pemeriksaan terakhir: slotnya memang masih kosong.
     *
     * Aturan bawaan hanya memastikan bentuk datanya benar; ketersediaan slot
     * bisa berubah di antara halaman dibuka dan tombol ditekan.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $slot = app(SlotService::class);
                $data = $validator->validated();

                if (! $slot->jamOperasional($this->gerai(), \Illuminate\Support\Carbon::parse($data['tanggal']))) {
                    $validator->errors()->add('tanggal', 'Gerai tutup pada tanggal itu.');

                    return;
                }

                if (! $slot->tersedia($this->gerai(), $data['tanggal'], $data['jam'], $data['barber_id'] ?? null)) {
                    $validator->errors()->add('jam', 'Maaf, slot jam itu sudah keburu dipesan orang lain. Pilih jam yang lain ya.');
                }
            },
        ];
    }
}
