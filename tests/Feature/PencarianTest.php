<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji halaman "Cari Barbershop Terdekat" — penerapan Algoritma Haversine
 * pada antarmuka: pengurutan jarak, filter radius, dan perilaku saat pengguna
 * belum memberikan lokasinya.
 */
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private const ACUAN_LAT = 1.458821;
    private const ACUAN_LNG = 102.150890;

    private function buatGerai(string $slug, string $nama, float $lat, float $lng, bool $aktif = true): Barbershop
    {
        $gerai = Barbershop::create([
            'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis, Riau',
            'lat' => $lat, 'lng' => $lng, 'status' => $aktif ? 'aktif' : 'nonaktif',
            'buka' => '09:00:00', 'tutup' => '21:00:00',
            'logo' => 'assets/logo/logo-mark.svg',
        ]);

        Service::create([
            'barbershop_id' => $gerai->id, 'slug' => 'potong-'.$slug,
            'nama' => 'Potong Rambut', 'harga' => 30000, 'durasi_menit' => 30,
            'foto' => 'assets/services/regular-hair-cut.svg', 'aktif' => true,
        ]);

        return $gerai;
    }

    private function seedGerai(): void
    {
        $this->buatGerai('razor-barber',  'Razor Barbershop',  1.469864, 102.114166); // 4,26 km
        $this->buatGerai('mrcut-barber',  'MR.CUT Barbershop', 1.471068, 102.112609); // 4,47 km
        $this->buatGerai('hai-barber',    'Hai Barbershop',    1.471681, 102.104399); // 5,36 km
    }

    public function test_halaman_cari_bisa_dibuka_tanpa_login(): void
    {
        $this->seedGerai();

        $this->get(route('cari'))
            ->assertOk()
            ->assertSee('Cari barbershop terdekat')
            ->assertSee('Gunakan lokasi saya');
    }

    public function test_tanpa_lokasi_seluruh_gerai_aktif_ditampilkan(): void
    {
        $this->seedGerai();
        $this->buatGerai('nonaktif', 'Gerai Nonaktif', 1.47, 102.11, aktif: false);

        $response = $this->get(route('cari'));

        $response->assertOk()->assertViewHas('hasil', fn ($hasil) => $hasil->count() === 3);
        $response->assertDontSee('Gerai Nonaktif');
    }

    public function test_dengan_lokasi_hasil_terurut_dari_yang_terdekat(): void
    {
        $this->seedGerai();

        $hasil = $this->get(route('cari', ['lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG]))
            ->assertOk()
            ->viewData('hasil');

        $this->assertSame(
            ['razor-barber', 'mrcut-barber', 'hai-barber'],
            $hasil->pluck('slug')->all()
        );
        $this->assertEqualsWithDelta(4.262, $hasil->first()->jarak_km, 0.1);
    }

    public function test_filter_radius_menyaring_gerai_di_luar_jangkauan(): void
    {
        $this->seedGerai();

        $hasil = $this->get(route('cari', [
            'lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG, 'radius' => 5,
        ]))->assertOk()->viewData('hasil');

        $this->assertSame(['razor-barber', 'mrcut-barber'], $hasil->pluck('slug')->all());
    }

    public function test_radius_tanpa_hasil_menampilkan_keadaan_kosong(): void
    {
        $this->seedGerai();

        $this->get(route('cari', [
            'lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG, 'radius' => 1,
        ]))->assertOk()->assertSee('Tidak ada gerai yang cocok');
    }

    public function test_kata_kunci_menyaring_berdasarkan_nama(): void
    {
        $this->seedGerai();

        $hasil = $this->get(route('cari', ['q' => 'razor']))->assertOk()->viewData('hasil');

        $this->assertSame(['razor-barber'], $hasil->pluck('slug')->all());
    }

    public function test_koordinat_di_luar_rentang_ditolak(): void
    {
        $this->get(route('cari', ['lat' => 999, 'lng' => 102]))
            ->assertRedirect()
            ->assertSessionHasErrors('lat');
    }

    public function test_koordinat_tidak_lengkap_ditolak(): void
    {
        $this->get(route('cari', ['lat' => self::ACUAN_LAT]))
            ->assertRedirect()
            ->assertSessionHasErrors('lng');
    }

    public function test_rincian_perhitungan_tidak_tampil_untuk_tamu_pelanggan_dan_pemilik(): void
    {
        $this->seedGerai();
        $url = route('cari', ['lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG]);

        $this->get($url)->assertOk()->assertDontSee('Haversine')->assertDontSee('Δφ');

        foreach (['customer', 'owner'] as $peran) {
            $akun = User::create([
                'name' => 'Akun '.$peran, 'email' => $peran.'@uji.test', 'password' => 'password', 'role' => $peran,
                'barbershop_id' => $peran === 'owner' ? Barbershop::first()->id : null,
            ]);

            $this->actingAs($akun)->get($url)->assertOk()->assertDontSee('Haversine')->assertDontSee('Δφ');
        }
    }

    public function test_radius_awal_terpasang_begitu_lokasi_diberikan(): void
    {
        $this->seedGerai();
        $this->buatGerai('jauh', 'Gerai Jauh', 1.70, 102.40);
        $titik = ['lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG];

        $awal = $this->get(route('cari', $titik));
        $this->assertSame(10.0, $awal->viewData('radius'));
        $this->assertNotContains('jauh', $awal->viewData('hasil')->pluck('slug'));

        // "Semua jarak" dikirim sebagai radius kosong, dan harus dihormati
        $semua = $this->get(route('cari', [...$titik, 'radius' => '']));
        $this->assertNull($semua->viewData('radius'));
        $this->assertContains('jauh', $semua->viewData('hasil')->pluck('slug'));
    }

    public function test_gerai_tepat_di_tepi_radius_tidak_terbuang_kotak_pembatas(): void
    {
        // 4,998 km tepat ke utara: di dalam lingkaran 5 km, tapi dulu di luar kotaknya
        $this->buatGerai('tepi', 'Gerai Tepi', self::ACUAN_LAT + rad2deg(4.998 / 6371), self::ACUAN_LNG);

        $hasil = $this->get(route('cari', [
            'lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG, 'radius' => 5,
        ]))->viewData('hasil');

        $this->assertSame(['tepi'], $hasil->pluck('slug')->all());
    }

    public function test_radius_kosong_menyebutkan_gerai_terdekat(): void
    {
        $this->seedGerai();

        $this->get(route('cari', ['lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG, 'radius' => 1]))
            ->assertSee('Gerai terdekat, Razor Barbershop, berjarak 4,26 km');
    }

    public function test_halaman_detail_gerai_menampilkan_jarak_bila_ada_koordinat(): void
    {
        $this->seedGerai();

        $this->get(route('gerai.show', 'razor-barber').'?lat='.self::ACUAN_LAT.'&lng='.self::ACUAN_LNG)
            ->assertOk()
            ->assertSee('Razor Barbershop')
            ->assertSee('dari titik kamu');
    }

    public function test_gerai_nonaktif_tidak_bisa_dibuka(): void
    {
        $this->buatGerai('nonaktif', 'Gerai Nonaktif', 1.47, 102.11, aktif: false);

        $this->get(route('gerai.show', 'nonaktif'))->assertNotFound();
    }

    public function test_hasil_pencarian_tidak_memicu_query_per_gerai(): void
    {
        $this->seedGerai();

        // hasil beserta ringkasannya, jadwal mingguan, dan libur: satu query
        // masing-masing untuk seluruh kartu
        $this->assertJumlahQueryTetap(route('cari', ['lat' => self::ACUAN_LAT, 'lng' => self::ACUAN_LNG]), 4);
    }

    public function test_beranda_menampilkan_semua_gerai_tayang_sebagai_kartu(): void
    {
        $this->seedGerai();
        $this->buatGerai('nonaktif', 'Gerai Nonaktif', 1.47, 102.11, aktif: false);
        $this->actingAs(User::factory()->create(['role' => 'customer']));

        $this->get(route('beranda'))->assertOk()
            ->assertSee(['Razor Barbershop', 'MR.CUT Barbershop', 'Hai Barbershop', 'Rp 30.000'])
            ->assertSee(route('booking.create', 'razor-barber'))
            ->assertDontSee('Gerai Nonaktif')
            ->assertDontSee('Booking mendatang')
            ->assertDontSee('Belum diulas</dt>', false);

        $this->assertJumlahQueryTetap(route('beranda'), 8);
    }

    public function test_status_buka_mengikuti_jadwal_mingguan_dan_libur(): void
    {
        $this->travelTo('2026-12-28 20:00:00'); // Senin
        $gerai = $this->buatGerai('razor-barber', 'Razor Barbershop', 1.469864, 102.114166);
        $this->assertTrue($gerai->fresh()->sedang_buka);

        $jam = $gerai->operatingHours()->create(['hari' => 'Senin', 'jam_buka' => '10:00', 'jam_tutup' => '18:00', 'tutup' => false]);
        $this->assertFalse($gerai->fresh()->sedang_buka);

        $this->travelTo('2026-12-28 09:30:00');
        $this->assertFalse($gerai->fresh()->sedang_buka);
        $this->assertStringStartsWith('10:00', $gerai->fresh()->buka_nanti);

        $this->travelTo('2026-12-28 12:00:00');
        $this->assertTrue($gerai->fresh()->sedang_buka);

        $gerai->holidays()->create(['mulai' => '2026-12-28', 'selesai' => '2026-12-28', 'keterangan' => 'Libur']);
        $this->assertFalse($gerai->fresh()->sedang_buka);
        $this->assertNull($gerai->fresh()->buka_nanti);
        $this->get(route('gerai.show', $gerai))->assertOk()->assertDontSee('Buka sampai');

        $gerai->holidays()->delete();
        $jam->update(['tutup' => true]);
        $this->assertFalse($gerai->fresh()->sedang_buka);
    }

    /** Jumlah query tidak boleh bertambah ketika gerainya bertambah (N+1). */
    private function assertJumlahQueryTetap(string $url, int $batas): void
    {
        $hitung = function () use ($url) {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->get($url)->assertOk();

            return count(\DB::getQueryLog());
        };

        $awal = $hitung();
        foreach (range(1, 4) as $i) {
            $this->buatGerai("tambahan-{$i}", "Gerai Tambahan {$i}", 1.47, 102.11);
        }

        $this->assertLessThanOrEqual($batas, $awal, "Terjadi {$awal} query, kemungkinan N+1");
        $this->assertSame($awal, $hitung(), 'Jumlah query ikut bertambah bersama jumlah gerai (N+1)');
    }
}
