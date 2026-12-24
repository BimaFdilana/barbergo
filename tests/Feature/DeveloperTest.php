<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Panel developer: rincian perhitungan Haversine dan pembatasan aksesnya. */
class DeveloperTest extends TestCase
{
    use RefreshDatabase;

    private const ACUAN = ['lat' => 1.458821, 'lng' => 102.150890];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['razor-barber', 'Razor Barbershop', 1.469864, 102.114166],   // 4,26 km
            ['hai-barber',   'Hai Barbershop',   1.471681, 102.104399],   // 5,36 km
        ] as [$slug, $nama, $lat, $lng]) {
            Barbershop::create([
                'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis', 'lat' => $lat, 'lng' => $lng,
                'status' => 'aktif', 'logo' => 'assets/logo/logo-mark.svg',
            ]);
        }
    }

    private function akun(string $peran): User
    {
        return User::create([
            'name' => 'Akun '.$peran, 'email' => $peran.'@uji.test', 'password' => 'password', 'role' => $peran,
            'barbershop_id' => $peran === 'owner' ? Barbershop::first()->id : null,
        ]);
    }

    public function test_developer_masuk_ke_panel_perhitungan(): void
    {
        $this->akun('developer');

        $this->post(route('masuk'), ['email' => 'developer@uji.test', 'password' => 'password'])
            ->assertRedirect(route('dev.haversine'));
    }

    public function test_peran_lain_tidak_bisa_membuka_panel_developer(): void
    {
        $this->get(route('dev.haversine'))->assertRedirect(route('masuk'));

        foreach (['customer' => 'beranda', 'owner' => 'admin.dashboard', 'superadmin' => 'super.dashboard'] as $peran => $rumah) {
            $akun = $this->akun($peran);

            foreach (['dev.haversine', 'dev.validasi'] as $rute) {
                $this->actingAs($akun)->get(route($rute))->assertRedirect(route($rumah));
            }
        }
    }

    public function test_developer_tidak_bisa_membuka_panel_lain(): void
    {
        $dev = $this->akun('developer');

        foreach (['admin.dashboard', 'super.dashboard', 'beranda'] as $rute) {
            $this->actingAs($dev)->get(route($rute))->assertRedirect(route('dev.haversine'));
        }
    }

    public function test_rincian_menampilkan_seluruh_langkah_dan_sama_dengan_sql(): void
    {
        $r = $this->actingAs($this->akun('developer'))
            ->get(route('dev.haversine', [...self::ACUAN, 'radius' => 5, 'gerai' => 'hai-barber']))
            ->assertOk();

        foreach (['Δφ = φ₂ − φ₁', 'sin²(Δλ/2)', 'cos φ₁', '√(1−a)', 'd (kueri MySQL)', 'Langkah lengkap: Hai Barbershop'] as $teks) {
            $r->assertSee($teks);
        }

        $hasil = $r->viewData('hasil');
        $this->assertSame([true, false], $hasil->pluck('dalamRadius')->all());
        $this->assertLessThan(0.000001, $hasil->max('selisih'));
    }

    public function test_koordinat_ngawur_ditolak(): void
    {
        $this->actingAs($this->akun('developer'))
            ->get(route('dev.haversine', ['lat' => 999, 'lng' => 102]))
            ->assertSessionHasErrors('lat');
    }

    public function test_halaman_validasi_dan_panel_tanpa_gerai_tetap_terbuka(): void
    {
        $dev = $this->akun('developer');
        $this->actingAs($dev)->get(route('dev.validasi'))->assertOk()->assertSee('4,262');

        Barbershop::query()->delete();
        $this->actingAs($dev)->get(route('dev.haversine'))->assertOk()->assertSee('Belum ada gerai aktif');
    }

    public function test_developer_muncul_di_daftar_pengguna_super_admin(): void
    {
        $this->akun('developer');

        $this->actingAs($this->akun('superadmin'))->get(route('super.pengguna', ['peran' => 'developer']))
            ->assertOk()->assertSee('developer@uji.test');
    }

    public function test_navigasi_bawah_hanya_untuk_pelanggan(): void
    {
        $this->get(route('cari'))->assertDontSee('>Order<', false)->assertDontSee('--nav-bawah: calc', false);

        $html = $this->actingAs($this->akun('customer'))->get(route('beranda'))->assertOk()->getContent();
        $nav  = substr($html, strpos($html, 'aria-label="Navigasi utama"'));

        foreach (['beranda' => 'Beranda', 'cari' => 'Cari', 'booking.index' => 'Order'] as $rute => $teks) {
            $this->assertStringContainsString('href="'.route($rute).'"', $nav);
            $this->assertStringContainsString($teks, $nav);
        }
        $this->assertSame(1, substr_count($nav, 'aria-current="page"'));
    }
}
