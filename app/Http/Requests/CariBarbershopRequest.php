<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CariBarbershopRequest extends FormRequest
{
    /** Pilihan radius yang ditawarkan di antarmuka, dalam kilometer. */
    public const RADIUS = [1, 3, 5, 10];

    /**
     * Radius saat lokasi sudah ada tapi pengguna belum memilih sendiri. Dipasang
     * supaya "gerai di sekitar" langsung punya batas yang terlihat di peta.
     */
    public const RADIUS_AWAL = 10;

    public const URUTAN = [
        'jarak'  => 'Terdekat',
        'rating' => 'Rating tertinggi',
        'harga'  => 'Tarif termurah',
    ];

    public function rules(): array
    {
        return [
            'lat'    => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng'    => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'in:'.implode(',', self::RADIUS)],
            'q'      => ['nullable', 'string', 'max:60'],
            'urut'   => ['nullable', 'string', 'in:'.implode(',', array_keys(self::URUTAN))],
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required_with' => 'Koordinat lokasi tidak lengkap.',
            'lng.required_with' => 'Koordinat lokasi tidak lengkap.',
        ];
    }

    /** Titik pengguna, atau null bila lokasi belum diberikan. */
    public function titik(): ?array
    {
        $v = $this->validated();

        return isset($v['lat'], $v['lng'])
            ? ['lat' => (float) $v['lat'], 'lng' => (float) $v['lng']]
            : null;
    }

    /**
     * Radius pencarian dalam km, atau null untuk semua jarak.
     *
     * `?radius=` yang kosong berarti pengguna memilih "Semua jarak"; parameter
     * yang tidak ada sama sekali berarti belum memilih, jadi memakai nilai awal.
     */
    public function radius(): ?float
    {
        if (! $this->has('radius')) {
            return self::RADIUS_AWAL;
        }

        $r = $this->validated()['radius'] ?? null;

        return $r === null ? null : (float) $r;
    }

    public function urutan(): string
    {
        return $this->validated()['urut'] ?? 'jarak';
    }

    public function kataKunci(): ?string
    {
        $q = trim((string) ($this->validated()['q'] ?? ''));

        return $q === '' ? null : $q;
    }
}
