<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memvalidasi implementasi Algoritma Haversine di sistem terhadap
 * perhitungan manual pada Tabel 3.3 proposal skripsi.
 *
 * Titik acuan: Politeknik Negeri Bengkalis (1.458821, 102.150890)
 */
class HaversineTest extends TestCase
{
    use RefreshDatabase;

    private const ACUAN_LAT = 1.458821;
    private const ACUAN_LNG = 102.150890;

    /** Jarak hasil hitung manual di skripsi, dalam kilometer. */
    private const JARAK_MANUAL = [
        'razor-barber'  => 4.262,
        'mrcut-barber'  => 4.464,
        'disini-barber' => 4.808,
        'x-barbershop'  => 5.269,
        'hai-barber'    => 5.307,
    ];

    private function seedGerai(): void
    {
        $gerai = [
            ['disini-barber', 'Disini Barber Bengkalis',   1.479281, 102.112745],
            ['razor-barber',  'Razor Barbershop Bengkalis', 1.469864, 102.114166],
            ['x-barbershop',  'XBarbershop',                1.476143, 102.106441],
            ['mrcut-barber',  'MR.CUT Barbershop',          1.471068, 102.112609],
            ['hai-barber',    'Hai Barbershop Bengkalis',   1.471681, 102.104399],
        ];

        foreach ($gerai as [$slug, $nama, $lat, $lng]) {
            Barbershop::create([
                'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis, Riau',
                'lat' => $lat, 'lng' => $lng,
            ]);
        }
    }

    public function test_jarak_sesuai_perhitungan_manual_skripsi(): void
    {
        $this->seedGerai();

        $hasil = Barbershop::nearest(self::ACUAN_LAT, self::ACUAN_LNG)->get();

        foreach ($hasil as $b) {
            // toleransi 100 m: angka manual di skripsi menyimpang sampai 55 m
            // (1,04%) dari hasil presisi penuh; langkah hitungnya tidak dicantumkan
            $this->assertEqualsWithDelta(
                self::JARAK_MANUAL[$b->slug],
                $b->jarak_km,
                0.1,
                "Jarak {$b->nama} menyimpang dari perhitungan manual"
            );
        }
    }

    public function test_hasil_terurut_dari_terdekat(): void
    {
        $this->seedGerai();

        $urutan = Barbershop::nearest(self::ACUAN_LAT, self::ACUAN_LNG)
            ->pluck('slug')->all();

        $this->assertSame(
            ['razor-barber', 'mrcut-barber', 'disini-barber', 'x-barbershop', 'hai-barber'],
            $urutan
        );
    }

    public function test_filter_radius_hanya_mengembalikan_yang_masuk_jangkauan(): void
    {
        $this->seedGerai();

        $dalam = Barbershop::nearest(self::ACUAN_LAT, self::ACUAN_LNG, 4.5)->get();

        $this->assertCount(2, $dalam);
        $this->assertEqualsCanonicalizing(
            ['razor-barber', 'mrcut-barber'],
            $dalam->pluck('slug')->all()
        );
    }

    public function test_jarak_ke_titik_yang_sama_adalah_nol(): void
    {
        Barbershop::create([
            'slug' => 'uji', 'nama' => 'Gerai Uji', 'alamat' => '-',
            'lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG,
        ]);

        $b = Barbershop::nearest(self::ACUAN_LAT, self::ACUAN_LNG)->first();

        $this->assertEqualsWithDelta(0, $b->jarak_km, 0.0001);
    }

    public function test_hasil_sql_dan_php_menghitung_jarak_yang_sama(): void
    {
        $this->seedGerai();

        $haversine = new \App\Services\HaversineService;
        $hasil     = Barbershop::nearest(self::ACUAN_LAT, self::ACUAN_LNG)->get();

        foreach ($hasil as $b) {
            // perhitungan di SQL (dipakai saat pencarian) harus identik dengan
            // perhitungan di PHP (dipakai untuk verifikasi & laporan)
            $this->assertEqualsWithDelta(
                $haversine->jarak(self::ACUAN_LAT, self::ACUAN_LNG, $b->lat, $b->lng),
                $b->jarak_km,
                0.000001,
                "Hasil SQL dan PHP berbeda untuk {$b->nama}"
            );
        }
    }

    public function test_jarak_diformat_meter_bila_kurang_dari_satu_kilometer(): void
    {
        Barbershop::create([
            'slug' => 'dekat', 'nama' => 'Gerai Dekat', 'alamat' => '-',
            'lat' => self::ACUAN_LAT + 0.002, 'lng' => self::ACUAN_LNG,
        ]);

        $b = Barbershop::nearest(self::ACUAN_LAT, self::ACUAN_LNG)->first();

        $this->assertStringEndsWith(' m', $b->jarak_format);
    }
}
