<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Hal-hal yang gampang rusak diam-diam: kerangka halaman, halaman galat, dan
 * penanda aksesibilitas. Semuanya pernah salah tanpa memunculkan error apa pun.
 */
class TampilanTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00'));

        $this->pelanggan = User::create([
            'name' => 'Ahmad Syahputra', 'email' => 'ahmad01@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);
    }

    // =================================================== kerangka

    public function test_kontainer_halaman_memakai_atribut_class_yang_dikutip(): void
    {
        // pernah ditulis `<div {{ '...' ? '' : 'class=mx-auto max-w-7xl px-4' }}>`:
        // tanpa tanda kutip, peramban hanya membaca `class="mx-auto"` dan seluruh
        // halaman kehilangan lebar maksimum serta jarak tepinya — tanpa error
        $html = $this->get(route('tentang'))->assertOk()->getContent();

        $this->assertStringContainsString('class="mx-auto max-w-7xl px-4', $html);
        $this->assertStringNotContainsString('<div class=mx-auto', $html);
    }

    public function test_setiap_halaman_hanya_punya_satu_h1(): void
    {
        $halaman = [route('home'), route('cari'), route('tentang'), route('masuk'), route('daftar'), route('mitra.daftar')];

        foreach ($halaman as $url) {
            $html = $this->get($url)->getContent();

            $this->assertSame(1, substr_count($html, '<h1'),
                "Halaman {$url} harus punya tepat satu <h1>.");
        }
    }

    public function test_tombol_menu_akun_punya_nama_yang_terbaca(): void
    {
        // namanya disembunyikan di layar kecil, jadi tanpa aria-label tombol ini
        // tidak punya nama sama sekali untuk pembaca layar
        $html = $this->actingAs($this->pelanggan)->get(route('beranda'))->getContent();

        $this->assertStringContainsString('aria-label="Menu akun Ahmad Syahputra"', $html);
    }

    public function test_setiap_layout_menyediakan_tautan_lewati_ke_konten(): void
    {
        $html = $this->get(route('masuk'))->getContent();

        $this->assertStringContainsString('href="#konten"', $html);
        $this->assertStringContainsString('id="konten"', $html);
    }

    // ============================================== halaman galat

    public function test_halaman_galat_punya_tampilan_sendiri(): void
    {
        foreach ([403, 404, 419, 429] as $kode) {
            $html = view("errors.{$kode}", ['exception' => new HttpException($kode)])->render();

            $this->assertStringContainsString((string) $kode, $html);
            $this->assertStringContainsString('<h1', $html, "Halaman {$kode} harus punya judul.");
            $this->assertStringContainsString('href', $html, "Halaman {$kode} harus menawarkan jalan keluar.");
        }
    }

    public function test_alamat_yang_tidak_ada_memakai_halaman_404_sendiri(): void
    {
        $this->get('/alamat-karangan')
            ->assertNotFound()
            ->assertSee('Halaman ini tidak ada')
            ->assertSee('Cari barbershop');
    }

    public function test_halaman_500_tidak_bergantung_pada_database_atau_vite(): void
    {
        // SESSION_DRIVER dan CACHE_STORE dua-duanya `database`; kalau halaman 500
        // memakai layout biasa, galat database justru menghasilkan layar putih
        // komentar dibuang dulu: komentarnya sendiri menyebut auth() sebagai
        // penjelasan kenapa halaman ini tidak boleh memakainya
        $sumber = preg_replace('/\{\{--.*?--\}\}/s', '',
            file_get_contents(resource_path('views/errors/500.blade.php')));

        foreach (['@extends', '@vite', 'auth()', 'Barbershop::', '@include'] as $terlarang) {
            $this->assertStringNotContainsString($terlarang, $sumber,
                "Halaman 500 tidak boleh memakai {$terlarang}.");
        }

        $html = view('errors.500')->render();

        $this->assertStringContainsString('Ada yang bermasalah di sisi kami', $html);
        $this->assertStringContainsString('<style>', $html);   // gayanya ikut di dalam berkas
    }

    public function test_halaman_503_juga_berdiri_sendiri(): void
    {
        $sumber = preg_replace('/\{\{--.*?--\}\}/s', '',
            file_get_contents(resource_path('views/errors/503.blade.php')));

        $this->assertStringNotContainsString('@extends', $sumber);
        $this->assertStringContainsString('Sedang dalam perawatan', view('errors.503')->render());
    }

    // ======================================== koordinat tanpa tetikus

    public function test_koordinat_gerai_bisa_diisi_tanpa_peta(): void
    {
        // kolomnya dulu `<input type="hidden">` yang hanya terisi dengan mengklik
        // peta — pendaftaran jadi mustahil diselesaikan lewat papan ketik saja
        $html = $this->get(route('mitra.daftar'))->assertOk()->getContent();

        $this->assertStringContainsString('<label for="lat"', $html);
        $this->assertStringContainsString('<label for="lng"', $html);
        $this->assertStringNotContainsString('type="hidden" name="lat"', $html);
    }

    public function test_pendaftaran_mitra_menerima_koordinat_berkoma(): void
    {
        $this->post('/daftar-mitra', [
            'name' => 'Rian Hidayat', 'email' => 'rian@barbergo.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'nama_gerai' => 'Barber Koma', 'alamat' => 'Jl. Pramuka No. 21, Bengkalis',
            'lat' => '1,4742', 'lng' => '102,1089', 'telp_gerai' => '0813-7788-1201',
            'buka' => '10:00', 'tutup' => '21:00',
        ])->assertSessionHasNoErrors();

        $gerai = Barbershop::withoutGlobalScope('tenant')->firstWhere('nama', 'Barber Koma');

        $this->assertNotNull($gerai);
        $this->assertEqualsWithDelta(1.4742, (float) $gerai->lat, 0.000001);
        $this->assertEqualsWithDelta(102.1089, (float) $gerai->lng, 0.000001);
    }

    // ======================================= pendaftaran mitra bertahap

    private function isianMitra(array $ganti = []): array
    {
        return array_merge([
            'name' => 'Rian Hidayat', 'email' => 'rian@barbergo.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'nama_gerai' => 'Barber Baru', 'alamat' => 'Jl. Pramuka No. 21, Bengkalis',
            'lat' => '1.4742', 'lng' => '102.1089', 'telp_gerai' => '0813-7788-1201',
            'buka' => '10:00', 'tutup' => '21:00',
        ], $ganti);
    }

    public function test_form_mitra_dibagi_jadi_tiga_langkah(): void
    {
        $html = $this->get(route('mitra.daftar'))->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Langkah pendaftaran"', $html);

        foreach (['Profil gerai', 'Titik lokasi', 'Akun pemilik'] as $judul) {
            $this->assertStringContainsString($judul, $html);
        }

        foreach ([1, 2, 3] as $n) {
            $this->assertStringContainsString("x-show=\"langkah === {$n}\"", $html,
                "Langkah {$n} harus punya pembungkus x-show sendiri.");
        }
    }

    public function test_form_mitra_mematikan_validasi_bawaan_peramban(): void
    {
        // kolom di langkah yang tersembunyi tetap `required`; kalau peramban
        // ikut memeriksanya saat kirim, ia menolak mengirim karena tidak bisa
        // memberi fokus ke kolom yang tidak terlihat — tanpa pesan apa pun
        $this->get(route('mitra.daftar'))->assertSee('novalidate', false);
    }

    /**
     * Validasi server gagal → langkah yang memuat kolomnya yang dibuka.
     *
     * Kalau selalu kembali ke langkah 1, pendaftar membaca "ada yang salah"
     * sementara kolom yang ditolak ada di langkah lain dan tidak kelihatan.
     */
    public function test_galat_server_membuka_langkah_yang_memuat_kolomnya(): void
    {
        $kasus = [
            1 => ['nama_gerai' => ''],
            2 => ['lat' => '55'],              // di luar rentang Indonesia
            3 => ['password_confirmation' => 'beda123'],
        ];

        foreach ($kasus as $langkah => $ganti) {
            // followingRedirects: halaman hasil harus dibaca dalam permintaan
            // yang sama, karena daftar galat hanya bertahan satu permintaan
            $html = $this->from(route('mitra.daftar'))
                ->followingRedirects()
                ->post('/daftar-mitra', $this->isianMitra($ganti))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('Pendaftaran belum bisa diproses', $html);

            $this->assertStringContainsString("langkahAwal: {$langkah},", $html,
                "Galat di langkah {$langkah} harus membuka langkah {$langkah}.");
        }
    }

    public function test_pendaftar_kembali_ke_langkah_satu_saat_form_bersih(): void
    {
        $this->get(route('mitra.daftar'))->assertSee('langkahAwal: 1,', false);
    }

    // ============================================= lencana status

    /**
     * Lencana status pernah membawa lambang tambahan per varian. Dua merugikan:
     * `warning` memakai emoji jam pasir — dirender dengan font emoji sistem,
     * jadi turun dari garis dasar dan tidak ikut warna teksnya, dan di halaman
     * Booking Saya muncul delapan sekaligus; `neutral` memakai tanda pisah yang
     * cuma terbaca sebagai garis nyasar sebelum teks. Teks lencananya sendiri
     * yang menanggung status, jadi keduanya tidak menambah apa pun.
     */
    public function test_lencana_status_tidak_memakai_lambang_hias(): void
    {
        foreach (['good', 'warning', 'critical', 'info', 'neutral'] as $varian) {
            $html = Blade::render(
                '<x-badge :variant="$v">Menunggu verifikasi</x-badge>',
                ['v' => $varian],
            );

            $terlihat = trim(strip_tags($html));

            $this->assertSame('Menunggu verifikasi', $terlihat,
                "Lencana `{$varian}` menambah lambang di luar teksnya: `{$terlihat}`");

            $this->assertDoesNotMatchRegularExpression(
                '/[\x{1F300}-\x{1FAFF}\x{1F000}-\x{1F2FF}\x{23F0}-\x{23FF}]/u',
                $html, "Lencana `{$varian}` memuat emoji.");
        }
    }

    public function test_halaman_mitra_tidak_memakai_emoji(): void
    {
        Barbershop::create([
            'slug' => 'gunting-emas', 'nama' => 'Gunting Emas Barbershop',
            'alamat' => 'Bengkalis, Riau', 'lat' => 1.47, 'lng' => 102.11,
            'telp' => '0812-0000-0000', 'buka' => '09:00:00', 'tutup' => '21:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'menunggu',
        ]);

        $super = User::create([
            'name' => 'Super Admin', 'email' => 'admin@barbergo.test',
            'password' => 'password', 'role' => 'superadmin',
        ]);

        $html = $this->actingAs($super)->get('/super/mitra')->assertOk()->getContent();
        $html = preg_replace('/\{\{--.*?--\}\}/s', '', $html);

        // rentang sama dengan uji komponen di atas: jam pasir ⏳ itu U+23F3,
        // ada di blok 2300 — bukan di 1F000+ seperti kebanyakan emoji lain
        preg_match_all(
            '/[\x{1F300}-\x{1FAFF}\x{1F000}-\x{1F2FF}\x{23F0}-\x{23FF}\x{2B00}-\x{2BFF}]/u',
            $html, $cocok);

        $this->assertSame([], $cocok[0],
            'Halaman mitra memuat emoji: '.implode(' ', array_unique($cocok[0])));

        // statusnya tetap terbaca tanpa melihat warna
        $this->assertStringContainsString('Menunggu verifikasi', $html);
    }

    // ============================================= tujuan setelah masuk

    public function test_tiap_peran_diarahkan_ke_panelnya_sendiri_setelah_masuk(): void
    {
        $gerai = Barbershop::create([
            'slug' => 'razor-barber', 'nama' => 'Razor Barbershop', 'alamat' => 'Bengkalis, Riau',
            'lat' => 1.469864, 'lng' => 102.114166, 'telp' => '0812-0000-0000',
            'buka' => '10:00:00', 'tutup' => '22:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif',
        ]);

        foreach (OperatingHour::HARI as $hari) {
            $gerai->operatingHours()->create([
                'hari' => $hari, 'jam_buka' => '10:00:00', 'jam_tutup' => '22:00:00', 'tutup' => false,
            ]);
        }

        User::create([
            'name' => 'Teguh Prasetya', 'email' => 'owner@razor.test',
            'password' => 'password', 'role' => 'owner', 'barbershop_id' => $gerai->id,
        ]);

        User::create([
            'name' => 'Super Admin', 'email' => 'admin@barbergo.test',
            'password' => 'password', 'role' => 'superadmin',
        ]);

        $tujuan = [
            'ahmad01@mail.test'    => route('beranda'),
            'owner@razor.test'     => route('admin.dashboard'),
            'admin@barbergo.test'  => route('super.dashboard'),
        ];

        foreach ($tujuan as $email => $harusnya) {
            $this->flushSession();   // `url.intended` percobaan sebelumnya jangan ikut

            $this->post('/masuk', ['email' => $email, 'password' => 'password'])
                ->assertRedirect($harusnya);

            $this->post('/keluar');
        }
    }

    public function test_halaman_masuk_tidak_membocorkan_akun_demo(): void
    {
        $this->get(route('masuk'))->assertOk()
            ->assertDontSee('Akun demo')->assertDontSee('barbergo.test')->assertDontSee('mail.test');
    }
}
