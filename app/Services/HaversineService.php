<?php

namespace App\Services;

/**
 * Implementasi Algoritma Haversine versi PHP.
 *
 * Perhitungan utama pencarian berjalan di SQL lewat `Barbershop::nearest()`
 * supaya pengurutan dan pembatasan radius dikerjakan database. Kelas ini
 * dipakai untuk kebutuhan di luar query: menghitung satu pasang titik,
 * memverifikasi hasil query, dan menampilkan rincian langkah perhitungan
 * di panel super admin.
 *
 * Rumus:
 *   Δφ = φ₂ − φ₁
 *   Δλ = λ₂ − λ₁
 *   a  = sin²(Δφ/2) + cos φ₁ · cos φ₂ · sin²(Δλ/2)
 *   c  = 2 · atan2(√a, √(1−a))
 *   d  = R · c
 *
 * φ = garis lintang (radian) · λ = garis bujur (radian) · R = jari-jari bumi
 */
class HaversineService
{
    /** Jari-jari rata-rata bumi dalam kilometer. */
    public const RADIUS_BUMI_KM = 6371;

    /**
     * Jarak dua titik koordinat dalam kilometer.
     *
     * @param  float  $lat1  Lintang titik asal (derajat desimal)
     * @param  float  $lng1  Bujur titik asal (derajat desimal)
     * @param  float  $lat2  Lintang titik tujuan (derajat desimal)
     * @param  float  $lng2  Bujur titik tujuan (derajat desimal)
     */
    public function jarak(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        return $this->rincian($lat1, $lng1, $lat2, $lng2)['d'];
    }

    /**
     * Jarak beserta nilai tiap langkah perhitungan.
     *
     * Dipakai untuk menampilkan tabel pembuktian di laporan: nilai radian,
     * selisih, serta variabel a, c, dan d dapat dibandingkan langsung dengan
     * perhitungan manual.
     *
     * @return array{phi1:float, phi2:float, dPhi:float, dLambda:float, a:float, c:float, d:float}
     */
    public function rincian(float $lat1, float $lng1, float $lat2, float $lng2): array
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);

        $dPhi    = deg2rad($lat2 - $lat1);
        $dLambda = deg2rad($lng2 - $lng1);

        $a = sin($dPhi / 2) ** 2
           + cos($phi1) * cos($phi2) * sin($dLambda / 2) ** 2;

        // atan2 dipilih daripada asin karena tetap stabil untuk titik
        // yang berjauhan (a mendekati 1)
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return [
            'phi1'    => $phi1,
            'phi2'    => $phi2,
            'dPhi'    => $dPhi,
            'dLambda' => $dLambda,
            'a'       => $a,
            'c'       => $c,
            'd'       => self::RADIUS_BUMI_KM * $c,
        ];
    }

    /**
     * Seluruh nilai antara, termasuk derajat asal dan tiap suku rumusnya.
     *
     * Isi panel super admin. Dipisah dari `rincian()` supaya pencarian biasa tidak
     * ikut menghitung angka yang tidak pernah ditampilkannya.
     *
     * @return array<string, float>
     */
    public function langkah(float $lat1, float $lng1, float $lat2, float $lng2): array
    {
        $r = $this->rincian($lat1, $lng1, $lat2, $lng2);

        $sukuLintang = sin($r['dPhi'] / 2) ** 2;
        $sukuBujur   = sin($r['dLambda'] / 2) ** 2;

        return $r + [
            'lat1' => $lat1, 'lng1' => $lng1, 'lat2' => $lat2, 'lng2' => $lng2,
            'dLat' => $lat2 - $lat1,
            'dLng' => $lng2 - $lng1,
            'lambda1'     => deg2rad($lng1),
            'lambda2'     => deg2rad($lng2),
            'cosPhi1'     => cos($r['phi1']),
            'cosPhi2'     => cos($r['phi2']),
            'sukuLintang' => $sukuLintang,
            'sukuBujur'   => $sukuBujur,
            'akarA'       => sqrt($r['a']),
            'akarSisa'    => sqrt(1 - $r['a']),
            // rumus yang dipakai SQL, sebagai pembanding atan2
            'dAsin'       => 2 * self::RADIUS_BUMI_KM * asin(min(1, sqrt($r['a']))),
        ];
    }

    /** Apakah titik tujuan berada dalam radius tertentu dari titik asal. */
    public function dalamRadius(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2,
        float $radiusKm
    ): bool {
        return $this->jarak($lat1, $lng1, $lat2, $lng2) <= $radiusKm;
    }

    /**
     * Kotak pembatas (bounding box) di sekitar sebuah titik.
     *
     * Dipakai sebagai saringan kasar sebelum perhitungan Haversine supaya
     * index (lat, lng) terpakai dan baris yang jelas di luar jangkauan tidak
     * ikut dihitung.
     *
     * @return array{latMin:float, latMax:float, lngMin:float, lngMax:float}
     */
    public function kotakPembatas(float $lat, float $lng, float $radiusKm): array
    {
        // Setengah sisi kotak dihitung dari jari-jari bumi yang sama dengan
        // rumus jaraknya. Dulu memakai 111,32 km per derajat, sedangkan dengan
        // R = 6.371 km satu derajat hanya 111,19 km: kotaknya 0,1% lebih sempit
        // daripada lingkarannya, dan gerai persis di tepi radius ikut terbuang.
        $sudut    = $radiusKm / self::RADIUS_BUMI_KM;
        $deltaLat = rad2deg($sudut);
        $deltaLng = rad2deg(asin(min(1, sin($sudut) / max(cos(deg2rad($lat)), 0.00001))));

        return [
            'latMin' => $lat - $deltaLat,
            'latMax' => $lat + $deltaLat,
            'lngMin' => $lng - $deltaLng,
            'lngMax' => $lng + $deltaLng,
        ];
    }

    /** Format jarak untuk ditampilkan: di bawah 1 km memakai satuan meter. */
    public function format(float $km): string
    {
        return $km < 1
            ? number_format($km * 1000, 0, ',', '.').' m'
            : number_format($km, 2, ',', '.').' km';
    }
}
