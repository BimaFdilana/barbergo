<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rincian perhitungan Haversine di panel super admin dan pembatasan aksesnya. */
class PanelHaversineTest extends TestCase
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

    public function test_super_admin_membuka_perhitungan_dari_menu_panelnya(): void
    {
        $this->actingAs($this->akun('superadmin'))->get(route('super.dashboard'))->assertOk()
            ->assertSee('href="'.route('super.haversine').'"', false)
            ->assertSee('href="'.route('super.validasi').'"', false);
    }

    public function test_peran_lain_tidak_bisa_membuka_perhitungan(): void
    {
        $this->get(route('super.haversine'))->assertRedirect(route('masuk'));

        foreach (['customer' => 'beranda', 'owner' => 'admin.dashboard'] as $peran => $rumah) {
            $akun = $this->akun($peran);

            foreach (['super.haversine', 'super.validasi'] as $rute) {
                $this->actingAs($akun)->get(route($rute))->assertRedirect(route($rumah));
            }
        }
    }

    public function test_peran_hanya_tiga(): void
    {
        $this->assertSame(['superadmin', 'owner', 'customer'], array_keys(User::ROLE_META));
        $this->assertSame("enum('superadmin','owner','customer')", \Schema::getColumnType('users', 'role', true));
    }

    public function test_rincian_menampilkan_seluruh_langkah_dan_sama_dengan_sql(): void
    {
        $r = $this->actingAs($this->akun('superadmin'))
            ->get(route('super.haversine', [...self::ACUAN, 'radius' => 5, 'gerai' => 'hai-barber']))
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
        $this->actingAs($this->akun('superadmin'))
            ->get(route('super.haversine', ['lat' => 999, 'lng' => 102]))
            ->assertSessionHasErrors('lat');
    }

    public function test_halaman_validasi_dan_panel_tanpa_gerai_tetap_terbuka(): void
    {
        $admin = $this->akun('superadmin');
        $this->actingAs($admin)->get(route('super.validasi'))->assertOk()->assertSee('4,262');

        Barbershop::query()->delete();
        $this->actingAs($admin)->get(route('super.haversine'))->assertOk()->assertSee('Belum ada gerai aktif');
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
