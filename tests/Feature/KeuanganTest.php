<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LaporanKeuangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Modul keuangan: ringkasan, buku kas, laba rugi, dan ekspornya.
 */
class KeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $gerai;
    private Barbershop $tetangga;
    private User $pemilik;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00'));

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

    private function catat(array $atribut): Transaction
    {
        return Transaction::withoutGlobalScope('tenant')->create(array_merge([
            'barbershop_id' => $this->gerai->id,
            'jenis'         => 'pengeluaran',
            'kategori'      => 'Sewa Tempat',
            'deskripsi'     => 'Sewa ruko Desember',
            'nominal'       => 1_200_000,
            'tanggal'       => '2026-12-05',
            'otomatis'      => false,
        ], $atribut));
    }

    private function laporan(string $dari = '2026-12-01', string $sampai = '2026-12-31', array $saringan = []): LaporanKeuangan
    {
        return LaporanKeuangan::untuk(
            $this->gerai, Carbon::parse($dari), Carbon::parse($sampai), $saringan
        );
    }

    // ================================================== ringkasan

    public function test_ringkasan_memisahkan_pemasukan_pengeluaran_dan_laba(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'nominal' => 5_000_000]);
        $this->catat(['nominal' => 2_000_000]);
        // milik gerai lain: tidak boleh ikut terhitung
        $this->catat(['barbershop_id' => $this->tetangga->id, 'jenis' => 'pemasukan', 'nominal' => 9_000_000]);

        $r = $this->laporan()->ringkasan();

        $this->assertSame(5_000_000, $r['pemasukan']['nilai']);
        $this->assertSame(2_000_000, $r['pengeluaran']['nilai']);
        $this->assertSame(3_000_000, $r['saldo']['nilai']);
    }

    public function test_pengeluaran_yang_naik_ditandai_sebagai_kabar_buruk(): void
    {
        $r = $this->laporan()->ringkasan();

        // arah yang dianggap bagus dipakai komponen KPI untuk memilih warna
        $this->assertSame('naik', $r['pemasukan']['baik']);
        $this->assertSame('turun', $r['pengeluaran']['baik']);
    }

    public function test_delta_dihitung_terhadap_periode_sepanjang_ini_sebelumnya(): void
    {
        // periode 1–10 Des; pembandingnya 22–30 Nov (10 hari sebelumnya)
        $this->catat(['jenis' => 'pemasukan', 'nominal' => 2_000_000, 'tanggal' => '2026-12-05']);
        $this->catat(['jenis' => 'pemasukan', 'nominal' => 1_000_000, 'tanggal' => '2026-11-25']);

        $r = $this->laporan('2026-12-01', '2026-12-10')->ringkasan();

        $this->assertSame(2_000_000, $r['pemasukan']['nilai']);
        $this->assertSame(100.0, $r['pemasukan']['delta']);
    }

    public function test_delta_kosong_bila_periode_pembanding_tidak_punya_angka(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'nominal' => 2_000_000]);

        // tidak ada apa pun di periode sebelumnya: persentase tidak bisa dihitung
        $this->assertNull($this->laporan()->ringkasan()['pemasukan']['delta']);
    }

    public function test_saldo_kas_menghitung_seluruh_riwayat_di_luar_periode(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'nominal' => 8_000_000, 'tanggal' => '2026-03-01']);
        $this->catat(['nominal' => 3_000_000, 'tanggal' => '2026-12-05']);

        $r = $this->laporan()->ringkasan();

        $this->assertSame(0, $r['pemasukan']['nilai']);   // Maret di luar periode
        $this->assertSame(5_000_000, $r['kas']);          // kas tetap seluruh riwayat
    }

    // =================================================== arus kas

    public function test_arus_kas_selalu_mengisi_dua_belas_bulan_termasuk_yang_kosong(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'nominal' => 4_000_000, 'tanggal' => '2026-12-05']);
        $this->catat(['nominal' => 1_000_000, 'tanggal' => '2026-10-05']);

        $a = $this->laporan()->arusKasBulanan();

        $this->assertCount(12, $a['label']);
        $this->assertSame('2026-01-01', $a['label'][0]);
        $this->assertSame('2026-12-01', end($a['label']));

        $this->assertSame(4_000_000, $a['pemasukan'][11]);
        $this->assertSame(1_000_000, $a['pengeluaran'][9]);
        $this->assertSame(-1_000_000, $a['saldo'][9]);
        $this->assertSame(0, $a['pemasukan'][0]);
    }

    // ================================================== laba rugi

    public function test_laba_rugi_mengelompokkan_per_kategori_dengan_porsinya(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'nominal' => 8_000_000]);
        $this->catat(['kategori' => 'Gaji Kapster', 'nominal' => 3_000_000]);
        $this->catat(['kategori' => 'Sewa Tempat', 'nominal' => 1_000_000]);

        $l = $this->laporan()->labaRugi();

        $this->assertSame(8_000_000, $l['totalPendapatan']);
        $this->assertSame(4_000_000, $l['totalBeban']);
        $this->assertSame(4_000_000, $l['laba']);
        $this->assertSame(50.0, $l['margin']);

        // beban diurutkan dari yang terbesar
        $this->assertSame('Gaji Kapster', $l['beban'][0]->kategori);
        $this->assertSame(75.0, $l['beban'][0]->persen);
        $this->assertSame(25.0, $l['beban'][1]->persen);
    }

    public function test_margin_kosong_bila_belum_ada_pendapatan(): void
    {
        $this->catat(['nominal' => 500_000]);

        $l = $this->laporan()->labaRugi();

        $this->assertNull($l['margin']);
        $this->assertSame(-500_000, $l['laba']);
    }

    // =================================================== penyaring

    public function test_buku_kas_bisa_disaring_per_jenis_kategori_sumber_dan_kata_kunci(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'deskripsi' => 'Potong rambut', 'otomatis' => true]);
        $this->catat(['kategori' => 'Gaji Kapster', 'deskripsi' => 'Gaji Dimas Desember']);
        $this->catat(['kategori' => 'Listrik & Air', 'deskripsi' => 'Bayar listrik']);

        $this->assertCount(2, $this->laporan(saringan: ['jenis' => 'pengeluaran'])->semuaTransaksi());
        $this->assertCount(1, $this->laporan(saringan: ['kategori' => 'Gaji Kapster'])->semuaTransaksi());
        $this->assertCount(1, $this->laporan(saringan: ['sumber' => 'otomatis'])->semuaTransaksi());
        $this->assertCount(2, $this->laporan(saringan: ['sumber' => 'manual'])->semuaTransaksi());
        $this->assertCount(1, $this->laporan(saringan: ['cari' => 'listrik'])->semuaTransaksi());
    }

    public function test_penyaring_tidak_mengubah_angka_laba_rugi(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'nominal' => 6_000_000]);
        $this->catat(['nominal' => 1_000_000]);

        // laba rugi adalah laporan periode, bukan ringkasan dari saringan tabel
        $l = $this->laporan(saringan: ['jenis' => 'pengeluaran'])->labaRugi();

        $this->assertSame(6_000_000, $l['totalPendapatan']);
        $this->assertSame(5_000_000, $l['laba']);
    }

    // =================================================== halaman

    public function test_halaman_keuangan_hanya_menampilkan_transaksi_gerai_sendiri(): void
    {
        $this->catat(['deskripsi' => 'Punya Razor']);
        $this->catat(['barbershop_id' => $this->tetangga->id, 'deskripsi' => 'Punya Tetangga']);

        $this->actingAs($this->pemilik)->get(route('admin.keuangan'))
            ->assertOk()
            ->assertSee('Punya Razor')
            ->assertDontSee('Punya Tetangga');
    }

    public function test_rentang_sendiri_dipakai_bila_kedua_tanggal_diisi(): void
    {
        $this->catat(['deskripsi' => 'Di dalam rentang', 'tanggal' => '2026-12-05']);
        $this->catat(['deskripsi' => 'Di luar rentang', 'tanggal' => '2026-12-20']);

        $this->actingAs($this->pemilik)
            ->get(route('admin.keuangan', ['dari' => '2026-12-01', 'sampai' => '2026-12-10']))
            ->assertOk()
            ->assertSee('Di dalam rentang')
            ->assertDontSee('Di luar rentang');
    }

    public function test_rentang_sendiri_butuh_kedua_tanggal_dan_urutan_yang_benar(): void
    {
        $this->actingAs($this->pemilik)
            ->get(route('admin.keuangan', ['dari' => '2026-12-10']))
            ->assertSessionHasErrors('sampai');

        $this->actingAs($this->pemilik)
            ->get(route('admin.keuangan', ['dari' => '2026-12-20', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }

    public function test_pelanggan_tidak_bisa_membuka_halaman_keuangan(): void
    {
        $this->actingAs($this->pelanggan)
            ->get(route('admin.keuangan'))
            ->assertRedirect(route('beranda'));
    }

    // =========================================== transaksi manual

    public function test_transaksi_manual_tersimpan_untuk_gerai_sendiri(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.keuangan.store'), [
                'jenis' => 'pengeluaran', 'kategori' => 'Listrik & Air',
                'deskripsi' => 'Bayar listrik Desember',
                // formulir mengirim nominal berpemisah ribuan
                'nominal' => '1.250.000', 'tanggal' => '2026-12-20',
            ])
            ->assertRedirect(route('admin.keuangan'))
            ->assertSessionHas('sukses');

        $t = Transaction::withoutGlobalScope('tenant')->firstWhere('deskripsi', 'Bayar listrik Desember');

        $this->assertSame(1_250_000, $t->nominal);
        $this->assertSame($this->gerai->id, $t->barbershop_id);
        $this->assertFalse($t->otomatis);
    }

    public function test_kategori_harus_cocok_dengan_jenis_transaksinya(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.keuangan.store'), [
                // "Gaji Kapster" adalah kategori pengeluaran, bukan pemasukan
                'jenis' => 'pemasukan', 'kategori' => 'Gaji Kapster',
                'deskripsi' => 'Salah kategori', 'nominal' => 50_000, 'tanggal' => '2026-12-20',
            ])
            ->assertSessionHasErrors('kategori');

        $this->assertSame(0, Transaction::withoutGlobalScope('tenant')->count());
    }

    public function test_tanggal_transaksi_tidak_boleh_melewati_hari_ini(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.keuangan.store'), [
                'jenis' => 'pengeluaran', 'kategori' => 'Promosi',
                'deskripsi' => 'Nota masa depan', 'nominal' => 50_000,
                'tanggal' => '2027-01-05',
            ])
            ->assertSessionHasErrors('tanggal');
    }

    public function test_nominal_minimal_seribu_rupiah(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('admin.keuangan.store'), [
                'jenis' => 'pengeluaran', 'kategori' => 'Kebersihan',
                'deskripsi' => 'Terlalu kecil', 'nominal' => '500', 'tanggal' => '2026-12-20',
            ])
            ->assertSessionHasErrors('nominal');
    }

    public function test_transaksi_manual_bisa_diubah_dan_dihapus(): void
    {
        $t = $this->catat(['deskripsi' => 'Sewa ruko']);

        $this->actingAs($this->pemilik)
            ->put(route('admin.keuangan.update', $t), [
                'jenis' => 'pengeluaran', 'kategori' => 'Sewa Tempat',
                'deskripsi' => 'Sewa ruko (revisi)', 'nominal' => '1.400.000',
                'tanggal' => '2026-12-05',
            ])
            ->assertRedirect(route('admin.keuangan'));

        $t->refresh();
        $this->assertSame('Sewa ruko (revisi)', $t->deskripsi);
        $this->assertSame(1_400_000, $t->nominal);

        $this->actingAs($this->pemilik)
            ->delete(route('admin.keuangan.destroy', $t))
            ->assertSessionHas('sukses');

        $this->assertSame(0, Transaction::withoutGlobalScope('tenant')->count());
    }

    public function test_transaksi_otomatis_dari_booking_tidak_bisa_diubah_atau_dihapus(): void
    {
        $booking = $this->buatBookingSelesai();
        $t = Transaction::withoutGlobalScope('tenant')->firstWhere('booking_id', $booking->id);

        $this->assertNotNull($t, 'booking selesai harus mencatat pemasukan otomatis');
        $this->assertTrue($t->otomatis);

        $this->actingAs($this->pemilik)->get(route('admin.keuangan.edit', $t))->assertForbidden();
        $this->actingAs($this->pemilik)->put(route('admin.keuangan.update', $t), [
            'jenis' => 'pemasukan', 'kategori' => 'Lainnya',
            'deskripsi' => 'Coba ubah', 'nominal' => 10_000, 'tanggal' => '2026-12-20',
        ])->assertForbidden();

        $this->actingAs($this->pemilik)
            ->delete(route('admin.keuangan.destroy', $t))
            ->assertSessionHas('gagal');

        // catatan kas tetap cocok dengan riwayat bookingnya
        $this->assertDatabaseHas('transactions', ['id' => $t->id, 'nominal' => $t->nominal]);
    }

    public function test_transaksi_gerai_lain_tidak_bisa_disentuh(): void
    {
        $lain = $this->catat(['barbershop_id' => $this->tetangga->id, 'deskripsi' => 'Punya Tetangga']);

        $this->actingAs($this->pemilik)->get(route('admin.keuangan.edit', $lain))->assertNotFound();
        $this->actingAs($this->pemilik)->delete(route('admin.keuangan.destroy', $lain))->assertNotFound();

        $this->assertDatabaseHas('transactions', ['id' => $lain->id]);
    }

    // ====================================================== ekspor

    public function test_ekspor_pdf_terunduh_sebagai_berkas_pdf(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'nominal' => 3_000_000]);

        $res = $this->actingAs($this->pemilik)
            ->get(route('admin.keuangan.laporan.pdf', ['periode' => 'bulan-ini']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString(
            'laporan-keuangan-razor-barbershop-2026-12-01-sd-2026-12-31.pdf',
            $res->headers->get('content-disposition'),
        );
        // dompdf mengirim berkas utuh, bukan aliran
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_ekspor_excel_terunduh_sebagai_berkas_xlsx(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'nominal' => 3_000_000]);

        $res = $this->actingAs($this->pemilik)
            ->get(route('admin.keuangan.laporan.excel', ['periode' => 'bulan-ini']))
            ->assertOk()
            ->assertHeader(
                'content-type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            );

        // xlsx adalah arsip zip: dua bita pertamanya PK
        $this->assertStringStartsWith('PK', $res->streamedContent());
    }

    public function test_ekspor_tidak_pernah_memuat_angka_gerai_lain(): void
    {
        $this->catat(['deskripsi' => 'Beli pomade Razor']);
        $this->catat(['barbershop_id' => $this->tetangga->id, 'deskripsi' => 'Beli pomade Tetangga']);

        $isi = $this->actingAs($this->pemilik)
            ->get(route('admin.keuangan.laporan.excel', ['periode' => 'bulan-ini']))
            ->streamedContent();

        $this->assertStringNotContainsString('Tetangga', $isi);
    }

    public function test_halaman_laporan_menampilkan_laba_dan_tombol_ekspor(): void
    {
        $this->catat(['jenis' => 'pemasukan', 'kategori' => 'Layanan', 'nominal' => 4_000_000]);
        $this->catat(['nominal' => 1_000_000]);

        $this->actingAs($this->pemilik)->get(route('admin.keuangan.laporan'))
            ->assertOk()
            ->assertSee('Laba bersih')
            ->assertSee('Rp 3.000.000')
            ->assertSee(route('admin.keuangan.laporan.pdf'), false)
            ->assertSee(route('admin.keuangan.laporan.excel'), false);
    }

    private function buatBookingSelesai(): Booking
    {
        $layanan = Service::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'slug' => 'regular-hair-cut',
            'nama' => 'Regular Hair Cut', 'harga' => 30_000, 'durasi_menit' => 30, 'aktif' => true,
        ]);

        $kapster = Barber::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Dimas Aryo', 'aktif' => true,
        ]);

        $booking = Booking::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'user_id' => $this->pelanggan->id,
            'service_id' => $layanan->id, 'barber_id' => $kapster->id,
            'kode_tiket' => Booking::buatKodeTiket(), 'tanggal' => '2026-12-20',
            'jam' => '14:00:00', 'harga' => 30_000, 'status' => 'menunggu',
        ]);

        $booking->tandaiSelesai();

        return $booking;
    }
}
