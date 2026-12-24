<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StatistikPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Panel super admin: verifikasi mitra, statistik platform, dan batas peran.
 */
class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $pemilik;
    private User $pelanggan;
    private Barbershop $aktif;
    private Barbershop $pendaftar;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00'));

        $this->aktif     = $this->buatGerai('razor-barber', 'Razor Barbershop', 'aktif');
        $this->pendaftar = $this->buatGerai('gunting-emas', 'Gunting Emas Barbershop', 'menunggu');

        $this->super = User::create([
            'name' => 'Super Admin', 'email' => 'admin@barbergo.test',
            'password' => 'password', 'role' => 'superadmin',
        ]);

        $this->pemilik = User::create([
            'name' => 'Teguh Prasetya', 'email' => 'owner@razor.test',
            'password' => 'password', 'role' => 'owner',
            'barbershop_id' => $this->aktif->id,
        ]);

        $this->pelanggan = User::create([
            'name' => 'Ahmad Syahputra', 'email' => 'ahmad@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);
    }

    private function buatGerai(string $slug, string $nama, string $status): Barbershop
    {
        $gerai = Barbershop::create([
            'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis, Riau',
            'lat' => 1.469864, 'lng' => 102.114166, 'telp' => '0812-0000-0000',
            'buka' => '10:00:00', 'tutup' => '22:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => $status,
        ]);

        foreach (OperatingHour::HARI as $hari) {
            $gerai->operatingHours()->create([
                'hari' => $hari, 'jam_buka' => '10:00:00',
                'jam_tutup' => '22:00:00', 'tutup' => false,
            ]);
        }

        return $gerai;
    }

    private function ubahStatus(Barbershop $gerai, array $isi)
    {
        return $this->actingAs($this->super)
            ->patch(route('super.mitra.status', $gerai), $isi);
    }

    // =================================================== batas peran

    public function test_hanya_super_admin_yang_bisa_membuka_panel_platform(): void
    {
        $halaman = [route('super.dashboard'), route('super.mitra'), route('super.peta'), route('super.pengguna')];

        foreach ($halaman as $url) {
            $this->get($url)->assertRedirect(route('masuk'));
        }

        foreach ($halaman as $url) {
            $this->actingAs($this->pemilik)->get($url)->assertRedirect(route('admin.dashboard'));
        }

        foreach ($halaman as $url) {
            $this->actingAs($this->pelanggan)->get($url)->assertRedirect(route('beranda'));
        }
    }

    public function test_super_admin_tidak_diarahkan_ke_panel_mitra(): void
    {
        // panel mitra bertumpu pada auth()->user()->barbershop, yang tidak
        // dimiliki super admin — mengarahkannya ke sana hanya akan error
        $this->actingAs($this->super)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('super.dashboard'));
    }

    public function test_pemilik_tidak_bisa_mengubah_status_gerainya_sendiri(): void
    {
        $this->actingAs($this->pemilik)
            ->patch(route('super.mitra.status', $this->pendaftar), ['status' => 'aktif'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame('menunggu', $this->pendaftar->fresh()->status);
    }

    // ================================================== verifikasi

    public function test_menyetujui_pendaftar_membuat_gerainya_tayang(): void
    {
        $this->ubahStatus($this->pendaftar, ['status' => 'aktif'])
            ->assertRedirect(route('super.mitra.show', $this->pendaftar))
            ->assertSessionHas('sukses');

        $gerai = $this->pendaftar->fresh();

        $this->assertSame('aktif', $gerai->status);
        $this->assertTrue($gerai->tayang());
        $this->assertNotNull($gerai->diverifikasi_pada);

        // halaman publiknya ikut terbuka
        $this->get(route('gerai.show', $gerai))->assertOk();
    }

    public function test_gerai_yang_belum_diverifikasi_tidak_bisa_dibuka_publik(): void
    {
        $this->get(route('gerai.show', $this->pendaftar))->assertNotFound();

        $this->actingAs($this->pelanggan)
            ->get(route('booking.create', $this->pendaftar))->assertNotFound();

        // dan tidak ikut terhitung sebagai gerai yang tayang
        $this->assertSame(1, Barbershop::aktif()->count());
    }

    public function test_menolak_dan_membekukan_wajib_disertai_alasan(): void
    {
        foreach (['ditolak', 'nonaktif'] as $status) {
            $this->ubahStatus($this->pendaftar, ['status' => $status])
                ->assertSessionHasErrors('catatan');
        }

        $this->assertSame('menunggu', $this->pendaftar->fresh()->status);
    }

    public function test_alasan_penolakan_tersimpan_di_catatan_gerai(): void
    {
        $this->ubahStatus($this->pendaftar, [
            'status' => 'ditolak', 'catatan' => 'Alamat tidak ditemukan saat survei.',
        ])->assertSessionHas('sukses');

        $gerai = $this->pendaftar->fresh();

        $this->assertSame('ditolak', $gerai->status);
        $this->assertSame('Alamat tidak ditemukan saat survei.', $gerai->catatan_admin);
        $this->assertNull($gerai->diverifikasi_pada);
    }

    public function test_membekukan_gerai_menghapusnya_dari_pencarian_tanpa_membatalkan_booking(): void
    {
        $booking = $this->buatBooking($this->aktif);

        $this->ubahStatus($this->aktif, [
            'status' => 'nonaktif', 'catatan' => 'Banyak keluhan pelanggan.',
        ])->assertSessionHas('sukses');

        $this->assertSame('nonaktif', $this->aktif->fresh()->status);
        $this->assertSame(0, Barbershop::aktif()->count());

        // booking yang terlanjur masuk tetap ada — pembatalannya bukan urusan sistem
        $this->assertSame('menunggu', $booking->fresh()->status);
    }

    public function test_tanggal_verifikasi_tidak_tertimpa_saat_gerai_diaktifkan_lagi(): void
    {
        $this->ubahStatus($this->pendaftar, ['status' => 'aktif']);
        $pertama = $this->pendaftar->fresh()->diverifikasi_pada;

        Carbon::setTestNow(Carbon::parse('2027-02-01 09:00:00'));

        $this->ubahStatus($this->pendaftar, ['status' => 'nonaktif', 'catatan' => 'Dibekukan sementara.']);
        $this->ubahStatus($this->pendaftar, ['status' => 'aktif']);

        $this->assertEquals($pertama, $this->pendaftar->fresh()->diverifikasi_pada);
    }

    public function test_menyimpan_status_yang_sama_tidak_mengubah_apa_pun(): void
    {
        $this->ubahStatus($this->pendaftar, ['status' => 'menunggu'])
            ->assertSessionHas('peringatan');

        $this->assertNull($this->pendaftar->fresh()->catatan_admin);
    }

    // =============================================== daftar & saring

    public function test_daftar_mitra_memuat_seluruh_gerai_apa_pun_statusnya(): void
    {
        $this->actingAs($this->super)->get(route('super.mitra'))
            ->assertOk()
            ->assertSee('Razor Barbershop')
            ->assertSee('Gunting Emas Barbershop');
    }

    public function test_daftar_mitra_bisa_disaring_per_status_dan_kata_kunci(): void
    {
        $this->actingAs($this->super)->get(route('super.mitra', ['status' => 'menunggu']))
            ->assertSee('Gunting Emas Barbershop')
            ->assertDontSee('Razor Barbershop');

        $this->actingAs($this->super)->get(route('super.mitra', ['cari' => 'Razor']))
            ->assertSee('Razor Barbershop')
            ->assertDontSee('Gunting Emas Barbershop');
    }

    public function test_status_yang_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->super)
            ->get(route('super.mitra', ['status' => 'entah']))
            ->assertSessionHasErrors('status');
    }

    public function test_halaman_pengguna_memuat_semua_peran_dan_bisa_disaring(): void
    {
        $this->actingAs($this->super)->get(route('super.pengguna'))
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee('Teguh Prasetya')
            ->assertSee('Ahmad Syahputra');

        $this->actingAs($this->super)->get(route('super.pengguna', ['peran' => 'owner']))
            ->assertSee('Teguh Prasetya')
            ->assertDontSee('Ahmad Syahputra');
    }

    public function test_peta_memuat_gerai_yang_belum_diverifikasi_juga(): void
    {
        $this->actingAs($this->super)->get(route('super.peta'))
            ->assertOk()
            ->assertSee('Gunting Emas Barbershop')
            ->assertSee('Menunggu verifikasi');
    }

    // =================================================== statistik

    public function test_statistik_platform_menjumlah_lintas_gerai(): void
    {
        $kedua = $this->buatGerai('mrcut', 'MR.CUT Barbershop', 'aktif');

        $this->buatBooking($this->aktif);
        $this->buatBooking($kedua);

        $this->catat($this->aktif, 400_000);
        $this->catat($kedua, 600_000);

        $kpi = StatistikPlatform::untuk(today()->subDays(29), today())->kpi();

        $this->assertSame(2, $kpi['booking']['nilai']);
        $this->assertSame(1_000_000, $kpi['omzet']['nilai']);
        $this->assertSame(2, $kpi['gerai_aktif']);
        $this->assertSame(1, $kpi['menunggu']);
        $this->assertSame(1, $kpi['pelanggan']);
    }

    public function test_statistik_tidak_ikut_terbatas_oleh_gerai_siapa_yang_login(): void
    {
        $kedua = $this->buatGerai('mrcut', 'MR.CUT Barbershop', 'aktif');

        $this->buatBooking($this->aktif);
        $this->buatBooking($kedua);

        // global scope 'tenant' hanya berlaku untuk owner; dijalankan sebagai
        // owner pun, angka platform harus tetap lintas gerai
        $this->actingAs($this->pemilik);

        $kpi = StatistikPlatform::untuk(today()->subDays(29), today())->kpi();

        $this->assertSame(2, $kpi['booking']['nilai']);
    }

    public function test_peringkat_memuat_gerai_yang_belum_punya_booking(): void
    {
        $this->buatBooking($this->aktif);

        $peringkat = StatistikPlatform::untuk(today()->subDays(29), today())->peringkatGerai();

        $this->assertCount(2, $peringkat);
        $this->assertSame('Razor Barbershop', $peringkat[0]->gerai->nama);
        $this->assertSame(1, $peringkat[0]->total);
        $this->assertSame(0, $peringkat[1]->total);
    }

    public function test_pertumbuhan_selalu_mengisi_dua_belas_bulan(): void
    {
        $this->buatBooking($this->aktif, '2026-12-10');

        $p = StatistikPlatform::untuk(today()->subDays(29), today())->pertumbuhanBulanan();

        $this->assertCount(12, $p['label']);
        $this->assertSame('2026-12-01', end($p['label']));
        $this->assertSame(1, $p['booking'][11]);
        $this->assertSame(0, $p['booking'][0]);
    }

    public function test_antrean_verifikasi_mendahulukan_yang_paling_lama_menunggu(): void
    {
        $lama = $this->buatGerai('barberhouse', 'Barberhouse Senggoro', 'menunggu');
        $lama->forceFill(['created_at' => now()->subDays(20)])->save();

        $antrean = StatistikPlatform::untuk(today(), today())->antreanVerifikasi();

        $this->assertSame('Barberhouse Senggoro', $antrean[0]->nama);
        $this->assertSame('Gunting Emas Barbershop', $antrean[1]->nama);
    }

    // ============================================ pendaftaran mitra

    public function test_mitra_yang_baru_mendaftar_berstatus_menunggu(): void
    {
        $this->post('/daftar-mitra', [
            'name' => 'Rian Hidayat', 'email' => 'rian@barbergo.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'nama_gerai' => 'Barber Baru', 'alamat' => 'Jl. Pramuka No. 21, Bengkalis',
            'lat' => 1.4742, 'lng' => 102.1089, 'telp_gerai' => '0813-7788-1201',
            'buka' => '10:00', 'tutup' => '21:00',
        ])->assertRedirect(route('admin.layanan.index'));

        $gerai = Barbershop::firstWhere('nama', 'Barber Baru');

        $this->assertNotNull($gerai);
        $this->assertSame('menunggu', $gerai->status);
        $this->assertFalse($gerai->tayang());

        // belum tayang di pencarian sampai super admin menyetujuinya
        $this->get(route('gerai.show', $gerai))->assertNotFound();
    }

    // ==================================================== pembantu

    private function buatBooking(Barbershop $gerai, string $tanggal = '2026-12-20'): Booking
    {
        $layanan = Service::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $gerai->id, 'slug' => 'regular-'.$gerai->id,
            'nama' => 'Regular Hair Cut', 'harga' => 30_000, 'durasi_menit' => 30, 'aktif' => true,
        ]);

        return Booking::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $gerai->id, 'user_id' => $this->pelanggan->id,
            'service_id' => $layanan->id, 'kode_tiket' => Booking::buatKodeTiket(),
            'tanggal' => $tanggal, 'jam' => '14:00:00', 'harga' => 30_000, 'status' => 'menunggu',
        ]);
    }

    private function catat(Barbershop $gerai, int $nominal): void
    {
        Transaction::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $gerai->id, 'jenis' => 'pemasukan', 'kategori' => 'Layanan',
            'deskripsi' => 'Pemasukan layanan', 'nominal' => $nominal,
            'tanggal' => '2026-12-20', 'otomatis' => false,
        ]);
    }
}
