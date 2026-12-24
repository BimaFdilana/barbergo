<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\OperatingHour;
use App\Models\Service;
use App\Models\User;
use App\Services\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Modul layanan, kapster, jam operasional, dan hari libur di panel mitra.
 */
class LayananKapsterTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $gerai;
    private Barbershop $tetangga;
    private User $pemilik;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00')); // Rabu

        $this->gerai    = $this->buatGerai('razor-barber', 'Razor Barbershop');
        $this->tetangga = $this->buatGerai('mrcut-barber', 'MR.CUT Barbershop');

        $this->pemilik = User::create([
            'name' => 'Teguh Prasetya', 'email' => 'owner@razor.test',
            'password' => 'password', 'role' => 'owner',
            'barbershop_id' => $this->gerai->id,
        ]);

        $this->pelanggan = User::create([
            'name' => 'Ahmad Syahputra', 'email' => 'ahmad@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);
    }

    private function buatGerai(string $slug, string $nama): Barbershop
    {
        $gerai = Barbershop::create([
            'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis, Riau',
            'lat' => 1.469864, 'lng' => 102.114166, 'telp' => '0812-0000-0000',
            'buka' => '10:00:00', 'tutup' => '22:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif',
        ]);

        foreach (OperatingHour::HARI as $hari) {
            $gerai->operatingHours()->create([
                'hari' => $hari, 'jam_buka' => '10:00:00',
                'jam_tutup' => '22:00:00', 'tutup' => false,
            ]);
        }

        return $gerai;
    }

    /** Isian lengkap formulir jam operasional, siap dimodifikasi per tes. */
    private function jadwalPenuh(array $ubah = []): array
    {
        $hari = [];

        foreach (OperatingHour::HARI as $h) {
            $hari[$h] = ['jam_buka' => '10:00', 'jam_tutup' => '22:00'];
        }

        return ['hari' => array_replace_recursive($hari, $ubah)];
    }

    private function buatLayanan(?Barbershop $gerai = null, array $atribut = []): Service
    {
        return Service::withoutGlobalScope('tenant')->create(array_merge([
            'barbershop_id' => ($gerai ?? $this->gerai)->id,
            'slug' => 'regular-hair-cut', 'nama' => 'Regular Hair Cut',
            'harga' => 30000, 'durasi_menit' => 30, 'aktif' => true,
        ], $atribut));
    }

    private function buatKapster(?Barbershop $gerai = null, array $atribut = []): Barber
    {
        return Barber::withoutGlobalScope('tenant')->create(array_merge([
            'barbershop_id' => ($gerai ?? $this->gerai)->id,
            'nama' => 'Dimas Aryo', 'aktif' => true,
        ], $atribut));
    }

    // ===================================================== LAYANAN

    public function test_daftar_layanan_hanya_memuat_milik_gerai_sendiri(): void
    {
        $this->buatLayanan(atribut: ['nama' => 'Punya Razor']);
        $this->buatLayanan($this->tetangga, ['nama' => 'Punya Tetangga']);

        $this->actingAs($this->pemilik)->get(route('admin.layanan.index'))
            ->assertOk()
            ->assertSee('Punya Razor')
            ->assertDontSee('Punya Tetangga');
    }

    public function test_layanan_baru_tersimpan_dengan_slug_dan_gerai_yang_benar(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.layanan.store'), [
                'nama' => 'Premium Hair Cut', 'deskripsi' => 'Potong plus pijat.',
                // formulir mengirim harga berpemisah ribuan
                'harga' => '60.000', 'durasi_menit' => 45, 'aktif' => '1',
            ])
            ->assertRedirect(route('admin.layanan.index'))
            ->assertSessionHas('sukses');

        $layanan = Service::withoutGlobalScope('tenant')->firstWhere('nama', 'Premium Hair Cut');

        $this->assertNotNull($layanan);
        $this->assertSame('premium-hair-cut', $layanan->slug);
        $this->assertSame(60000, $layanan->harga);
        $this->assertSame($this->gerai->id, $layanan->barbershop_id);
        $this->assertTrue($layanan->aktif);
    }

    public function test_nama_layanan_unik_per_gerai_bukan_lintas_gerai(): void
    {
        $this->buatLayanan(atribut: ['nama' => 'Regular Hair Cut']);
        // gerai tetangga boleh memakai nama yang sama
        $this->buatLayanan($this->tetangga, ['nama' => 'Regular Hair Cut']);

        $this->actingAs($this->pemilik)
            ->post(route('admin.layanan.store'), [
                'nama' => 'Regular Hair Cut', 'harga' => 30000, 'durasi_menit' => 30,
            ])
            ->assertSessionHasErrors('nama');

        $this->assertSame(2, Service::withoutGlobalScope('tenant')->count());
    }

    public function test_layanan_bisa_diubah_dan_slugnya_ikut_menyesuaikan(): void
    {
        $layanan = $this->buatLayanan();

        $this->actingAs($this->pemilik)
            ->put(route('admin.layanan.update', $layanan), [
                'nama' => 'Potong Rambut Reguler', 'harga' => 35000,
                'durasi_menit' => 30, 'aktif' => '1',
            ])
            ->assertRedirect(route('admin.layanan.index'));

        $layanan->refresh();
        $this->assertSame('Potong Rambut Reguler', $layanan->nama);
        $this->assertSame('potong-rambut-reguler', $layanan->slug);
        $this->assertSame(35000, $layanan->harga);
    }

    public function test_layanan_tanpa_booking_boleh_dihapus(): void
    {
        $layanan = $this->buatLayanan();

        $this->actingAs($this->pemilik)
            ->delete(route('admin.layanan.destroy', $layanan))
            ->assertRedirect(route('admin.layanan.index'))
            ->assertSessionHas('sukses');

        $this->assertSame(0, Service::withoutGlobalScope('tenant')->count());
    }

    public function test_layanan_yang_sudah_dipakai_booking_tidak_bisa_dihapus(): void
    {
        $layanan = $this->buatLayanan();
        $kapster = $this->buatKapster();

        Booking::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'user_id' => $this->pelanggan->id,
            'service_id' => $layanan->id, 'barber_id' => $kapster->id,
            'kode_tiket' => Booking::buatKodeTiket(), 'tanggal' => today(),
            'jam' => '14:00:00', 'harga' => 30000, 'status' => 'selesai',
        ]);

        $this->actingAs($this->pemilik)
            ->delete(route('admin.layanan.destroy', $layanan))
            ->assertSessionHas('gagal');

        // riwayat booking tetap utuh
        $this->assertSame(1, Service::withoutGlobalScope('tenant')->count());
    }

    public function test_tombol_aktif_menyembunyikan_layanan_dari_halaman_pemesanan(): void
    {
        $layanan = $this->buatLayanan();

        $this->actingAs($this->pemilik)->patch(route('admin.layanan.aktif', $layanan));
        $this->assertFalse($layanan->fresh()->aktif);

        $this->actingAs($this->pemilik)->patch(route('admin.layanan.aktif', $layanan));
        $this->assertTrue($layanan->fresh()->aktif);
    }

    public function test_pemilik_tidak_bisa_menyentuh_layanan_gerai_lain(): void
    {
        $lain = $this->buatLayanan($this->tetangga, ['nama' => 'Punya Tetangga']);

        $this->actingAs($this->pemilik)->get(route('admin.layanan.edit', $lain))->assertNotFound();
        $this->actingAs($this->pemilik)->delete(route('admin.layanan.destroy', $lain))->assertNotFound();
        $this->actingAs($this->pemilik)->patch(route('admin.layanan.aktif', $lain))->assertNotFound();

        $this->assertTrue($lain->fresh()->aktif);
    }

    public function test_foto_layanan_tersimpan_dan_foto_lama_dihapus(): void
    {
        Storage::fake('public');

        $this->actingAs($this->pemilik)->post(route('admin.layanan.store'), [
            'nama' => 'Creambath', 'harga' => 72000, 'durasi_menit' => 45,
            'foto' => UploadedFile::fake()->image('awal.jpg', 600, 600),
        ]);

        $layanan = Service::withoutGlobalScope('tenant')->firstWhere('nama', 'Creambath');
        $lama = $layanan->foto;

        $this->assertStringStartsWith('storage/layanan/', $lama);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $lama));

        $this->actingAs($this->pemilik)->put(route('admin.layanan.update', $layanan), [
            'nama' => 'Creambath', 'harga' => 72000, 'durasi_menit' => 45,
            'foto' => UploadedFile::fake()->image('baru.jpg', 600, 600),
        ]);

        $baru = $layanan->fresh()->foto;

        $this->assertNotSame($lama, $baru);
        // berkas lama tidak boleh menumpuk di disk
        Storage::disk('public')->assertMissing(str_replace('storage/', '', $lama));
        Storage::disk('public')->assertExists(str_replace('storage/', '', $baru));
    }

    public function test_aset_bawaan_tidak_ikut_terhapus_saat_foto_diganti(): void
    {
        Storage::fake('public');

        $layanan = $this->buatLayanan(atribut: ['foto' => 'assets/services/regular-hair-cut.svg']);

        $this->actingAs($this->pemilik)->put(route('admin.layanan.update', $layanan), [
            'nama' => 'Regular Hair Cut', 'harga' => 30000, 'durasi_menit' => 30,
            'foto' => UploadedFile::fake()->image('baru.jpg', 600, 600),
        ]);

        // aset bawaan dipakai bersama gerai lain: tidak boleh ikut dihapus
        $this->assertFileExists(public_path('assets/services/regular-hair-cut.svg'));
    }

    // ===================================================== KAPSTER

    public function test_kapster_baru_tersimpan_beserta_hari_kerjanya(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.kapster.store'), [
                'nama' => 'Erik Saputra', 'spesialisasi' => 'Classic',
                'telp' => '0813-5500-2005', 'aktif' => '1',
                // sengaja tidak urut: harus disimpan urut hari
                'hari_kerja' => ['Rabu', 'Senin', 'Jumat'],
            ])
            ->assertRedirect(route('admin.kapster.index'));

        $kapster = Barber::withoutGlobalScope('tenant')->firstWhere('nama', 'Erik Saputra');

        $this->assertSame(['Senin', 'Rabu', 'Jumat'], $kapster->hari_kerja);
        $this->assertSame($this->gerai->id, $kapster->barbershop_id);
    }

    public function test_kapster_wajib_punya_minimal_satu_hari_kerja(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.kapster.store'), ['nama' => 'Tanpa Jadwal'])
            ->assertSessionHasErrors('hari_kerja');

        $this->assertSame(0, Barber::withoutGlobalScope('tenant')->count());
    }

    public function test_kapster_dengan_riwayat_booking_tidak_bisa_dihapus(): void
    {
        $kapster = $this->buatKapster();
        $layanan = $this->buatLayanan();

        Booking::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'user_id' => $this->pelanggan->id,
            'service_id' => $layanan->id, 'barber_id' => $kapster->id,
            'kode_tiket' => Booking::buatKodeTiket(), 'tanggal' => today()->addDay(),
            'jam' => '14:00:00', 'harga' => 30000, 'status' => 'menunggu',
        ]);

        $this->actingAs($this->pemilik)
            ->delete(route('admin.kapster.destroy', $kapster))
            ->assertSessionHas('gagal');

        $this->assertSame(1, Barber::withoutGlobalScope('tenant')->count());

        // menonaktifkan boleh, dan pemilik diberi tahu soal booking yang menggantung
        $this->actingAs($this->pemilik)->patch(route('admin.kapster.aktif', $kapster));

        $this->assertFalse($kapster->fresh()->aktif);
        $this->assertStringContainsString('tidak ikut batal', session('sukses'));
    }

    public function test_pemilik_tidak_bisa_menyentuh_kapster_gerai_lain(): void
    {
        $lain = $this->buatKapster($this->tetangga, ['nama' => 'Kapster Tetangga']);

        $this->actingAs($this->pemilik)->get(route('admin.kapster.edit', $lain))->assertNotFound();
        $this->actingAs($this->pemilik)->delete(route('admin.kapster.destroy', $lain))->assertNotFound();
    }

    // ============================================== JAM OPERASIONAL

    public function test_jam_operasional_tersimpan_dan_ikut_memperbarui_profil_gerai(): void
    {
        $this->actingAs($this->pemilik)
            ->put(route('admin.jadwal.update'), $this->jadwalPenuh([
                'Senin'  => ['jam_buka' => '09:00', 'jam_tutup' => '21:00'],
                'Minggu' => ['tutup' => '1'],
            ]) + ['kuota_slot' => 3])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $jadwal = $this->gerai->operatingHours()->withoutGlobalScope('tenant')->get()->keyBy('hari');

        $this->assertSame('09:00:00', $jadwal['Senin']->jam_buka);
        $this->assertTrue($jadwal['Minggu']->tutup);
        $this->assertFalse($jadwal['Selasa']->tutup);

        // ringkasan jam di profil gerai mengikuti jadwal terluas
        $this->gerai->refresh();
        $this->assertSame('09:00:00', $this->gerai->buka);
        $this->assertSame('22:00:00', $this->gerai->tutup);
        $this->assertSame(3, $this->gerai->kuota_slot);
    }

    public function test_kuota_kosong_berarti_mengikuti_jumlah_kapster(): void
    {
        $this->gerai->update(['kuota_slot' => 5]);

        $this->actingAs($this->pemilik)
            ->put(route('admin.jadwal.update'), $this->jadwalPenuh() + ['kuota_slot' => '']);

        $this->assertNull($this->gerai->fresh()->kuota_slot);
    }

    public function test_jam_tutup_harus_setelah_jam_buka(): void
    {
        $this->actingAs($this->pemilik)
            ->put(route('admin.jadwal.update'), $this->jadwalPenuh([
                'Rabu' => ['jam_buka' => '22:00', 'jam_tutup' => '10:00'],
            ]))
            ->assertSessionHasErrors('hari.Rabu.jam_tutup');
    }

    public function test_hari_buka_tanpa_jam_ditolak(): void
    {
        $this->actingAs($this->pemilik)
            ->put(route('admin.jadwal.update'), $this->jadwalPenuh([
                'Kamis' => ['jam_buka' => '', 'jam_tutup' => ''],
            ]))
            ->assertSessionHasErrors('hari.Kamis.jam_buka');
    }

    public function test_gerai_tidak_boleh_tutup_tujuh_hari_penuh(): void
    {
        $tutup = [];
        foreach (OperatingHour::HARI as $h) {
            $tutup[$h] = ['tutup' => '1'];
        }

        $this->actingAs($this->pemilik)
            ->put(route('admin.jadwal.update'), ['hari' => $tutup])
            ->assertSessionHasErrors('hari');
    }

    // ================================================== HARI LIBUR

    public function test_hari_libur_tersimpan_dan_bisa_dihapus(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.jadwal.libur'), [
                'keterangan' => 'Libur Lebaran',
                'mulai' => '2026-12-28', 'selesai' => '2026-12-30',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $libur = Holiday::withoutGlobalScope('tenant')->first();

        $this->assertSame($this->gerai->id, $libur->barbershop_id);
        $this->assertSame(3, $libur->jumlah_hari);

        $this->actingAs($this->pemilik)
            ->delete(route('admin.jadwal.libur.hapus', $libur))
            ->assertSessionHas('sukses');

        $this->assertSame(0, Holiday::withoutGlobalScope('tenant')->count());
    }

    public function test_tanggal_selesai_tidak_boleh_mendahului_tanggal_mulai(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.jadwal.libur'), [
                'keterangan' => 'Salah urut',
                'mulai' => '2026-12-30', 'selesai' => '2026-12-28',
            ])
            ->assertSessionHasErrors('selesai');
    }

    public function test_pemilik_diberi_tahu_bila_sudah_ada_booking_di_tanggal_libur(): void
    {
        $kapster = $this->buatKapster();
        $layanan = $this->buatLayanan();

        Booking::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'user_id' => $this->pelanggan->id,
            'service_id' => $layanan->id, 'barber_id' => $kapster->id,
            'kode_tiket' => Booking::buatKodeTiket(), 'tanggal' => '2026-12-29',
            'jam' => '14:00:00', 'harga' => 30000, 'status' => 'menunggu',
        ]);

        $this->actingAs($this->pemilik)->post(route('admin.jadwal.libur'), [
            'keterangan' => 'Libur Lebaran',
            'mulai' => '2026-12-28', 'selesai' => '2026-12-30',
        ]);

        $this->assertStringContainsString('1 booking yang sudah masuk', session('peringatan'));
    }

    // ===================== pengaruhnya pada ketersediaan slot

    public function test_tanggal_libur_tidak_punya_slot_sama_sekali(): void
    {
        $this->buatKapster();
        $slot = app(SlotService::class);

        $this->assertNotEmpty($slot->slot($this->gerai, Carbon::parse('2026-12-29')));

        Holiday::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'mulai' => '2026-12-28',
            'selesai' => '2026-12-30', 'keterangan' => 'Libur Lebaran',
        ]);

        $baru = app(SlotService::class);

        $this->assertEmpty($baru->slot($this->gerai, Carbon::parse('2026-12-29')));
        $this->assertSame('Libur Lebaran', $baru->liburPada($this->gerai, Carbon::parse('2026-12-29')));
    }

    public function test_kuota_membatasi_jumlah_tamu_per_jam(): void
    {
        $this->buatKapster(atribut: ['nama' => 'Kapster A']);
        $this->buatKapster(atribut: ['nama' => 'Kapster B']);

        $besok = Carbon::parse('2026-12-24');

        $tanpaKuota = app(SlotService::class)->slot($this->gerai, $besok)->first();
        $this->assertSame(2, $tanpaKuota['sisa']);

        $this->gerai->update(['kuota_slot' => 1]);

        $denganKuota = app(SlotService::class)->slot($this->gerai, $besok)->first();
        $this->assertSame(1, $denganKuota['sisa']);
        $this->assertTrue($denganKuota['tersedia']);
    }

    public function test_kapster_tidak_ditawarkan_pada_hari_dia_libur(): void
    {
        // hanya bekerja Senin; 24 Desember 2026 jatuh pada Kamis
        $this->buatKapster(atribut: ['nama' => 'Hanya Senin', 'hari_kerja' => ['Senin']]);
        $this->buatKapster(atribut: ['nama' => 'Setiap Hari', 'hari_kerja' => null]);

        $kamis = app(SlotService::class)->kapsterTersedia($this->gerai, '2026-12-24', '14:00');
        $senin = app(SlotService::class)->kapsterTersedia($this->gerai, '2026-12-28', '14:00');

        $this->assertSame(['Setiap Hari'], $kamis->pluck('nama')->all());
        $this->assertSame(['Hanya Senin', 'Setiap Hari'], $senin->pluck('nama')->sort()->values()->all());
    }

    public function test_pelanggan_tidak_bisa_membuka_halaman_mitra(): void
    {
        foreach ([route('admin.layanan.index'), route('admin.kapster.index'), route('admin.jadwal')] as $url) {
            $this->actingAs($this->pelanggan)->get($url)->assertRedirect(route('beranda'));
        }
    }
}
