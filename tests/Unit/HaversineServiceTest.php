<?php

namespace Tests\Unit;

use App\Services\HaversineService;
use PHPUnit\Framework\TestCase;

/**
 * Menguji implementasi Haversine versi PHP terhadap perhitungan manual
 * pada proposal skripsi dan terhadap jarak rujukan yang sudah diketahui.
 *
 * Titik acuan: Politeknik Negeri Bengkalis (1.458821, 102.150890)
 */
class HaversineServiceTest extends TestCase
{
    private const ACUAN_LAT = 1.458821;
    private const ACUAN_LNG = 102.150890;

    /** [nama, lat, lng, jarak hasil hitung manual di skripsi (km)] */
    private const GERAI = [
        ['Razor Barbershop',  1.469864, 102.114166, 4.262],
        ['MR.CUT Barbershop', 1.471068, 102.112609, 4.464],
        ['Disini Barber',     1.479281, 102.112745, 4.808],
        ['XBarbershop',       1.476143, 102.106441, 5.269],
        ['Hai Barbershop',    1.471681, 102.104399, 5.307],
    ];

    private HaversineService $haversine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->haversine = new HaversineService;
    }

    public function test_jarak_sesuai_perhitungan_manual_skripsi(): void
    {
        foreach (self::GERAI as [$nama, $lat, $lng, $manual]) {
            // toleransi 100 m: angka manual di skripsi menyimpang sampai 55 m
            // (1,04%) dari hasil presisi penuh; langkah hitungnya tidak dicantumkan
            $this->assertEqualsWithDelta(
                $manual,
                $this->haversine->jarak(self::ACUAN_LAT, self::ACUAN_LNG, $lat, $lng),
                0.1,
                "Jarak ke {$nama} menyimpang dari perhitungan manual"
            );
        }
    }

    public function test_jarak_ke_titik_yang_sama_adalah_nol(): void
    {
        $this->assertSame(
            0.0,
            $this->haversine->jarak(
                self::ACUAN_LAT, self::ACUAN_LNG,
                self::ACUAN_LAT, self::ACUAN_LNG
            )
        );
    }

    public function test_jarak_bersifat_simetris(): void
    {
        [$nama, $lat, $lng] = self::GERAI[0];

        $this->assertEqualsWithDelta(
            $this->haversine->jarak(self::ACUAN_LAT, self::ACUAN_LNG, $lat, $lng),
            $this->haversine->jarak($lat, $lng, self::ACUAN_LAT, self::ACUAN_LNG),
            0.000001
        );
    }

    public function test_jarak_jakarta_surabaya_mendekati_nilai_rujukan(): void
    {
        // jarak garis lurus Monas–Tugu Pahlawan ± 663 km
        $this->assertEqualsWithDelta(
            663,
            $this->haversine->jarak(-6.175392, 106.827153, -7.245971, 112.737991),
            5
        );
    }

    public function test_rincian_memuat_seluruh_langkah_perhitungan(): void
    {
        [$nama, $lat, $lng, $manual] = self::GERAI[0];

        $rincian = $this->haversine->rincian(self::ACUAN_LAT, self::ACUAN_LNG, $lat, $lng);

        $this->assertSame(
            ['phi1', 'phi2', 'dPhi', 'dLambda', 'a', 'c', 'd'],
            array_keys($rincian)
        );

        // d harus konsisten dengan d = R · c
        $this->assertEqualsWithDelta(
            HaversineService::RADIUS_BUMI_KM * $rincian['c'],
            $rincian['d'],
            0.000001
        );
        $this->assertEqualsWithDelta($manual, $rincian['d'], 0.1);
    }

    public function test_dalam_radius_memisahkan_yang_masuk_jangkauan(): void
    {
        [, $latRazor, $lngRazor] = self::GERAI[0];   // 4,26 km
        [, $latHai, $lngHai]     = self::GERAI[4];   // 5,31 km

        $this->assertTrue($this->haversine->dalamRadius(
            self::ACUAN_LAT, self::ACUAN_LNG, $latRazor, $lngRazor, 4.5
        ));
        $this->assertFalse($this->haversine->dalamRadius(
            self::ACUAN_LAT, self::ACUAN_LNG, $latHai, $lngHai, 4.5
        ));
    }

    public function test_kotak_pembatas_mencakup_seluruh_titik_dalam_radius(): void
    {
        $kotak = $this->haversine->kotakPembatas(self::ACUAN_LAT, self::ACUAN_LNG, 5.5);

        foreach (self::GERAI as [$nama, $lat, $lng, $manual]) {
            if ($manual > 5.5) {
                continue;
            }

            $this->assertTrue(
                $lat >= $kotak['latMin'] && $lat <= $kotak['latMax']
                && $lng >= $kotak['lngMin'] && $lng <= $kotak['lngMax'],
                "{$nama} berada dalam radius tapi tersaring keluar oleh kotak pembatas"
            );
        }
    }

    public function test_format_memakai_meter_di_bawah_satu_kilometer(): void
    {
        $this->assertSame('850 m', $this->haversine->format(0.85));
        $this->assertSame('4,26 km', $this->haversine->format(4.2623));
        $this->assertSame('1,00 km', $this->haversine->format(1.0));
    }
}
