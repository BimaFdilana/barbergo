<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Beranda hampir seluruhnya diisi data: layanan terlaris, rentang tarif, dan
 * ulasan. Kalau sebuah kueri berhenti mengembalikan baris, halamannya tetap
 * HTTP 200 — hanya bagiannya yang hilang diam-diam. Uji ini membaca isinya,
 * bukan status responsnya.
 */
class BerandaTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $gerai;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00'));

        $this->gerai = Barbershop::create([
            'slug' => 'gerai-uji', 'nama' => 'Gerai Uji',
            'alamat' => 'Bengkalis, Riau', 'lat' => 1.469864, 'lng' => 102.114166,
            'telp' => '0812-0000-0000', 'buka' => '09:00:00', 'tutup' => '21:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif',
        ]);
    }

    private function layanan(string $nama, int $harga, int $durasi = 30): Service
    {
        return Service::create([
            'barbershop_id' => $this->gerai->id,
            'slug'          => \Illuminate\Support\Str::slug($nama),
            'nama'          => $nama,
            'harga'         => $harga,
            'durasi_menit'  => $durasi,
            'foto'          => 'assets/services/'.\Illuminate\Support\Str::slug($nama).'.svg',
            'aktif'         => true,
        ]);
    }

    private function pelanggan(string $nama): User
    {
        return User::create([
            'name' => $nama, 'email' => \Illuminate\Support\Str::slug($nama).'@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);
    }

    private function booking(Service $layanan, User $pelanggan, string $jam): Booking
    {
        return Booking::create([
            'kode_tiket'    => 'BRG-'.strtoupper(\Illuminate\Support\Str::random(6)),
            'user_id'       => $pelanggan->id,
            'barbershop_id' => $this->gerai->id,
            'service_id'    => $layanan->id,
            'tanggal'       => '2026-12-20',
            'jam'           => $jam,
            'harga'         => $layanan->harga,
            'status'        => 'selesai',
        ]);
    }

    public function test_kartu_layanan_diurutkan_dari_yang_paling_sering_dipesan(): void
    {
        $sepi  = $this->layanan('Hair Wash', 15000);
        $ramai = $this->layanan('Regular Hair Cut', 22000);

        $orang = $this->pelanggan('Ahmad Syahputra');
        $this->booking($ramai, $orang, '10:00:00');
        $this->booking($ramai, $orang, '11:00:00');
        $this->booking($sepi, $orang, '12:00:00');

        $html = $this->get(route('home'))->assertOk()->getContent();

        $posisiRamai = strpos($html, 'Regular Hair Cut');
        $posisiSepi  = strpos($html, 'Hair Wash');

        $this->assertNotFalse($posisiRamai, 'Layanan terlaris tidak muncul di beranda.');
        $this->assertNotFalse($posisiSepi);
        $this->assertLessThan($posisiSepi, $posisiRamai,
            'Layanan dengan booking terbanyak harus berada di depan.');
    }

    public function test_rentang_tarif_memakai_harga_terendah_dan_tertinggi_antar_gerai(): void
    {
        $lain = Barbershop::create([
            'slug' => 'gerai-dua', 'nama' => 'Gerai Dua',
            'alamat' => 'Bengkalis, Riau', 'lat' => 1.47, 'lng' => 102.11,
            'telp' => '0812-0000-0001', 'buka' => '09:00:00', 'tutup' => '21:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif',
        ]);

        $this->layanan('Regular Hair Cut', 22000);

        Service::create([
            'barbershop_id' => $lain->id, 'slug' => 'regular-hair-cut',
            'nama' => 'Regular Hair Cut', 'harga' => 30000, 'durasi_menit' => 30,
            'foto' => 'assets/services/regular-hair-cut.svg', 'aktif' => true,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Rp 22.000', $html);
        $this->assertStringContainsString('Rp 30.000', $html);
        $this->assertStringContainsString('tersedia di 2 gerai', $html);
    }

    public function test_gerai_yang_belum_aktif_tidak_ikut_dihitung(): void
    {
        $menunggu = Barbershop::create([
            'slug' => 'gerai-menunggu', 'nama' => 'Gerai Menunggu',
            'alamat' => 'Bengkalis, Riau', 'lat' => 1.47, 'lng' => 102.11,
            'telp' => '0812-0000-0002', 'buka' => '09:00:00', 'tutup' => '21:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'menunggu',
        ]);

        $this->layanan('Regular Hair Cut', 22000);

        // tarif jauh lebih murah, tapi gerainya belum tayang
        Service::create([
            'barbershop_id' => $menunggu->id, 'slug' => 'regular-hair-cut',
            'nama' => 'Regular Hair Cut', 'harga' => 5000, 'durasi_menit' => 30,
            'foto' => 'assets/services/regular-hair-cut.svg', 'aktif' => true,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Rp 5.000', $html,
            'Tarif gerai yang belum diverifikasi tidak boleh ikut tampil.');
        $this->assertStringContainsString('tersedia di 1 gerai', $html);
    }

    public function test_ulasan_yang_tampil_hanya_bintang_lima_yang_berisi(): void
    {
        $layanan = $this->layanan('Regular Hair Cut', 22000);
        $orang   = $this->pelanggan('Yoga Ramadhan');

        $panjang = 'Kapster paham model yang saya mau, hasilnya rapi sekali.';

        foreach ([
            [5, $panjang],
            [5, 'Mantap'],                 // terlalu pendek
            [3, 'Biasa saja, tapi cukup panjang untuk lolos saringan panjang.'],
        ] as $i => [$bintang, $komentar]) {
            Review::create([
                'booking_id'    => $this->booking($layanan, $orang, sprintf('%02d:00:00', 10 + $i))->id,
                'user_id'       => $orang->id,
                'barbershop_id' => $this->gerai->id,
                'rating'        => $bintang,
                'komentar'      => $komentar,
                'tanggal'       => '2026-12-21',
            ]);
        }

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString($panjang, $html);
        $this->assertStringNotContainsString('Mantap', $html);
        $this->assertStringNotContainsString('Biasa saja', $html);
    }

    public function test_beranda_tetap_utuh_saat_belum_ada_gerai_sama_sekali(): void
    {
        $this->gerai->delete();

        $html = $this->get(route('home'))->assertOk()->getContent();

        // bagian yang bergantung data boleh hilang, kerangkanya tidak
        $this->assertStringContainsString('Potong rambut tanpa', $html);
        $this->assertStringContainsString('Tiga langkah, selesai', $html);
        $this->assertStringContainsString('Punya barbershop?', $html);
    }

    public function test_foto_gerai_tampil_di_pencarian_dan_halaman_gerai(): void
    {
        $this->gerai->update(['foto' => 'assets/gerai/razor-barber.webp']);

        $this->get(route('cari'))->assertOk()->assertSee('assets/gerai/razor-barber-kecil.webp');
        $this->get(route('gerai.show', $this->gerai))->assertOk()->assertSee('assets/gerai/razor-barber.webp');
    }

    public function test_gerai_tanpa_foto_memakai_logonya(): void
    {
        $this->assertSame('assets/logo/logo-mark.svg', $this->gerai->gambar);

        $this->get(route('cari'))->assertOk()->assertDontSee('-kecil.webp');
        $this->get(route('gerai.show', $this->gerai))->assertOk()->assertDontSee('Tampilan Gerai Uji');
    }

    /** Potongan kecilnya berkas terpisah; kalau lupa dibuat, gambarnya rusak tanpa galat. */
    public function test_setiap_foto_gerai_punya_potongan_kecil(): void
    {
        $foto = array_filter(glob(public_path('assets/gerai/*.webp')), fn ($f) => ! str_ends_with($f, '-kecil.webp'));

        $this->assertCount(5, $foto);
        foreach ($foto as $f) {
            $this->assertFileExists(str_replace('.webp', '-kecil.webp', $f));
        }
    }

    public function test_halaman_tentang_tidak_mendaftar_nama_gerai(): void
    {
        $this->get(route('tentang'))->assertOk()->assertDontSee('Gerai Uji');
    }
}
