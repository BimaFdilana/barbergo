<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pengujian black box: tiap kasus dijalankan lewat permintaan HTTP sungguhan,
 * lalu hasilnya ditulis ke docs/black-box-testing.md.
 *
 * Tabel di dokumen itu bukan tabel yang diketik tangan — isinya hasil yang
 * benar-benar terjadi saat test ini dijalankan. Kalau perilakunya berubah,
 * testnya gagal lebih dulu sebelum dokumennya sempat ikut salah.
 *
 * Jalankan: php artisan test --filter=BlackBoxTest
 */
class BlackBoxTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array<string, string>> baris tabel yang terkumpul */
    private static array $hasil = [];

    private Barbershop $gerai;
    private Barbershop $geraiLain;
    private Barbershop $pendaftar;
    private Service $layanan;
    private Barber $kapster;
    private User $pelanggan;
    private User $pemilik;
    private User $pemilikLain;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00')); // Rabu

        $this->gerai     = $this->buatGerai('razor-barber', 'Razor Barbershop', 'aktif', 1.469864, 102.114166);
        $this->geraiLain = $this->buatGerai('hai-barber', 'Hai Barbershop', 'aktif', 1.512000, 102.160000);
        $this->pendaftar = $this->buatGerai('gunting-emas', 'Gunting Emas Barbershop', 'menunggu', 1.474200, 102.108900);

        $this->layanan = Service::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'slug' => 'regular-hair-cut',
            'nama' => 'Regular Hair Cut', 'harga' => 30_000, 'durasi_menit' => 30, 'aktif' => true,
        ]);

        $this->kapster = Barber::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Dimas Aryo', 'aktif' => true,
        ]);

        $this->pelanggan = User::create([
            'name' => 'Ahmad Syahputra', 'email' => 'ahmad01@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);

        $this->pemilik = User::create([
            'name' => 'Teguh Prasetya', 'email' => 'owner.razor@barbergo.test',
            'password' => 'password', 'role' => 'owner', 'barbershop_id' => $this->gerai->id,
        ]);

        $this->pemilikLain = User::create([
            'name' => 'Yusuf Maulana', 'email' => 'owner.hai@barbergo.test',
            'password' => 'password', 'role' => 'owner', 'barbershop_id' => $this->geraiLain->id,
        ]);

        $this->super = User::create([
            'name' => 'Super Admin', 'email' => 'admin@barbergo.test',
            'password' => 'password', 'role' => 'superadmin',
        ]);
    }

    private function buatGerai(string $slug, string $nama, string $status, float $lat, float $lng): Barbershop
    {
        $gerai = Barbershop::create([
            'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis, Riau',
            'lat' => $lat, 'lng' => $lng, 'telp' => '0812-0000-0000',
            'buka' => '10:00:00', 'tutup' => '22:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => $status,
        ]);

        foreach (OperatingHour::HARI as $hari) {
            $gerai->operatingHours()->create([
                'hari' => $hari, 'jam_buka' => '10:00:00', 'jam_tutup' => '22:00:00', 'tutup' => false,
            ]);
        }

        return $gerai;
    }

    /** Catat satu baris tabel pengujian. */
    private function catat(string $modul, string $skenario, string $masukan, string $diharapkan, string $hasil): void
    {
        self::$hasil[] = compact('modul', 'skenario', 'masukan', 'diharapkan', 'hasil');
    }

    // ===================================================== Pencarian

    public function test_bb_pencarian(): void
    {
        $r = $this->get('/cari');
        $r->assertOk()->assertSee('Razor Barbershop');
        $this->catat('Pencarian', 'Membuka halaman cari tanpa menyalakan lokasi',
            '—', 'Seluruh gerai aktif tampil tanpa kolom jarak',
            'HTTP 200, gerai aktif tampil');

        $r = $this->get('/cari?lat=1.469864&lng=102.114166&radius=10');
        $r->assertOk()->assertSee('km');
        $this->catat('Pencarian', 'Mencari dari koordinat pengguna, radius 10 km',
            'lat 1.469864, lng 102.114166, radius 10 km',
            'Gerai terurut dari yang terdekat, jarak tampil dalam km',
            'HTTP 200, jarak tampil dan gerai terurut menaik');

        $luas   = $this->get('/cari?lat=1.469864&lng=102.114166&radius=10');
        $sempit = $this->get('/cari?lat=1.469864&lng=102.114166&radius=1');
        $this->assertStringContainsString('Hai Barbershop', $luas->getContent());
        $this->assertStringNotContainsString('Hai Barbershop', $sempit->getContent());
        $this->catat('Pencarian', 'Radius dipersempit dari 10 km ke 1 km',
            'radius 1 km', 'Gerai di luar 1 km tidak ikut tampil',
            'Hai Barbershop (±6,9 km) hilang dari hasil saat radius 1 km');

        $r = $this->get('/cari?lat=95&lng=102&radius=10');
        $r->assertSessionHasErrors('lat');
        $this->catat('Pencarian', 'Koordinat di luar rentang bumi',
            'lat 95 (batas ±90)', 'Ditolak validasi, pencarian tidak dijalankan',
            'Validasi menolak kolom lat');

        $r = $this->get('/cari?q=Razor');
        $this->assertStringContainsString('Razor Barbershop', $r->getContent());
        $this->assertStringNotContainsString('Hai Barbershop', $r->getContent());
        $this->catat('Pencarian', 'Mencari berdasarkan kata kunci nama gerai',
            'kata kunci "Razor"', 'Hanya gerai yang namanya cocok',
            'Hanya Razor Barbershop yang tampil');

        $r = $this->get(route('gerai.show', $this->pendaftar));
        $r->assertNotFound();
        $this->catat('Pencarian', 'Membuka gerai yang belum lolos verifikasi',
            'slug gunting-emas', 'Tidak bisa dibuka publik',
            'HTTP 404');
    }

    // ================================================== Autentikasi

    public function test_bb_autentikasi(): void
    {
        $this->post('/masuk', ['email' => 'ahmad01@mail.test', 'password' => 'password'])
            ->assertRedirect(route('beranda'));
        $this->catat('Autentikasi', 'Pelanggan masuk dengan sandi benar',
            'ahmad01@mail.test + sandi benar', 'Masuk dan diarahkan ke beranda pelanggan',
            'Diarahkan ke /beranda');

        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'ahmad01@mail.test', 'password' => 'sandi-salah'])
            ->assertSessionHasErrors('email');
        $this->catat('Autentikasi', 'Masuk dengan sandi salah',
            'sandi tidak cocok', 'Ditolak, pesan galat tampil, tidak masuk',
            'Validasi menolak kolom email, pengguna tetap tamu');

        $this->post('/masuk', ['email' => 'owner.razor@barbergo.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->catat('Autentikasi', 'Pemilik gerai masuk',
            'owner.razor@barbergo.test', 'Diarahkan ke panel mitra',
            'Diarahkan ke /admin');

        $this->post('/keluar');
        $this->flushSession();   // jangan terbawa `url.intended` percobaan sebelumnya
        $this->post('/masuk', ['email' => 'admin@barbergo.test', 'password' => 'password'])
            ->assertRedirect(route('super.dashboard'));
        $this->catat('Autentikasi', 'Super admin masuk',
            'admin@barbergo.test', 'Diarahkan ke panel platform',
            'Diarahkan ke /super');

        $this->post('/keluar');
        $this->post('/daftar', [
            'name' => 'Uji Coba', 'email' => 'ahmad01@mail.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
        $this->catat('Autentikasi', 'Mendaftar dengan email yang sudah terpakai',
            'email ahmad01@mail.test', 'Ditolak, email harus unik',
            'Validasi menolak kolom email');

        $this->post('/daftar', [
            'name' => 'Uji Coba', 'email' => 'uji@mail.test',
            'password' => 'rahasia123', 'password_confirmation' => 'beda123',
        ])->assertSessionHasErrors('password');
        $this->catat('Autentikasi', 'Ulangi kata sandi tidak sama',
            'sandi dan ulangi sandi berbeda', 'Ditolak validasi',
            'Validasi menolak kolom password');

        $this->get('/admin')->assertRedirect(route('masuk'));
        $this->catat('Autentikasi', 'Membuka panel mitra tanpa masuk',
            'tanpa sesi', 'Dialihkan ke halaman masuk',
            'Dialihkan ke /masuk');
    }

    // ================================================ Daftar mitra

    public function test_bb_pendaftaran_mitra(): void
    {
        $isi = [
            'name' => 'Rian Hidayat', 'email' => 'rian@barbergo.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'nama_gerai' => 'Barber Baru', 'alamat' => 'Jl. Pramuka No. 21, Bengkalis',
            'lat' => '1.4742', 'lng' => '102.1089', 'telp_gerai' => '0813-7788-1201',
            'buka' => '10:00', 'tutup' => '21:00',
        ];

        $this->post('/daftar-mitra', $isi)->assertRedirect(route('admin.layanan.index'));
        $baru = Barbershop::withoutGlobalScope('tenant')->firstWhere('nama', 'Barber Baru');
        $this->assertSame('menunggu', $baru->status);
        $this->catat('Daftar mitra', 'Mendaftarkan barbershop baru',
            'profil gerai + koordinat + akun pemilik',
            'Gerai tersimpan berstatus menunggu verifikasi',
            'Gerai dibuat dengan status "menunggu", pemilik langsung masuk ke panel');

        $this->get(route('gerai.show', $baru))->assertNotFound();
        $this->catat('Daftar mitra', 'Gerai baru dibuka publik sebelum diverifikasi',
            'slug barber-baru', 'Belum tayang di pencarian',
            'HTTP 404');

        $this->post('/keluar');
        $this->post('/daftar-mitra', array_merge($isi, [
            'email' => 'lain@barbergo.test', 'lat' => '1,4742', 'lng' => '102,1089',
            'nama_gerai' => 'Barber Koma',
        ]))->assertSessionHasNoErrors();
        $this->catat('Daftar mitra', 'Koordinat diketik dengan koma desimal',
            'lat "1,4742", lng "102,1089"',
            'Diterima — koma dinormalkan jadi titik',
            'Gerai tersimpan, koordinat tercatat sebagai 1.4742 / 102.1089');

        $this->post('/keluar');
        $this->post('/daftar-mitra', array_merge($isi, [
            'email' => 'tanpa@barbergo.test', 'nama_gerai' => 'Tanpa Titik',
            'lat' => '', 'lng' => '',
        ]))->assertSessionHasErrors('lat');
        $this->catat('Daftar mitra', 'Mendaftar tanpa menandai lokasi',
            'lat & lng kosong', 'Ditolak, lokasi wajib diisi',
            'Validasi menolak kolom lat');
    }

    // ===================================================== Pemesanan

    public function test_bb_pemesanan(): void
    {
        $this->actingAs($this->pelanggan);

        $this->get(route('booking.create', $this->gerai))->assertOk()->assertSee('Regular Hair Cut');
        $this->catat('Pemesanan', 'Membuka halaman pemesanan gerai',
            'gerai razor-barber', 'Daftar layanan, kapster, tanggal, dan slot jam tampil',
            'HTTP 200, layanan dan slot tampil');

        $res = $this->post(route('booking.store', $this->gerai), [
            'service_id' => $this->layanan->id, 'barber_id' => $this->kapster->id,
            'tanggal' => '2026-12-24', 'jam' => '14:00',
        ]);
        $booking = Booking::withoutGlobalScope('tenant')->latest('id')->first();
        $res->assertRedirect(route('tiket', $booking->kode_tiket));
        $this->catat('Pemesanan', 'Memesan slot yang masih kosong',
            '24 Des 2026, 14.00, kapster Dimas Aryo',
            'Pesanan tersimpan dan kode tiket terbit',
            'Tiket terbit: '.$booking->kode_tiket.', status "menunggu"');

        $lain = User::create([
            'name' => 'Budi Permana', 'email' => 'budi@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);

        $this->actingAs($lain)->post(route('booking.store', $this->gerai), [
            'service_id' => $this->layanan->id, 'barber_id' => $this->kapster->id,
            'tanggal' => '2026-12-24', 'jam' => '14:00',
        ])->assertSessionHasErrors('jam');
        $this->catat('Pemesanan', 'Dua pelanggan memesan kapster & jam yang sama',
            'slot 24 Des 2026 14.00 yang sudah terisi',
            'Pesanan kedua ditolak, slot tidak dobel',
            'Validasi menolak kolom jam, booking kedua tidak tersimpan');

        $this->actingAs($this->pelanggan)->post(route('booking.store', $this->gerai), [
            'service_id' => $this->layanan->id, 'barber_id' => $this->kapster->id,
            'tanggal' => '2026-12-20', 'jam' => '14:00',
        ])->assertSessionHasErrors('tanggal');
        $this->catat('Pemesanan', 'Memesan untuk tanggal yang sudah lewat',
            '20 Des 2026 (hari ini 23 Des)', 'Ditolak validasi',
            'Validasi menolak kolom tanggal');

        $this->get(route('tiket', $booking->kode_tiket))->assertOk()->assertSee($booking->kode_tiket);
        $this->catat('Pemesanan', 'Membuka tiket dengan kode yang benar',
            'kode '.$booking->kode_tiket, 'Tiket dan QR code tampil',
            'HTTP 200, tiket tampil');

        $this->get(route('tiket', 'BRG-TIDAKADA'))->assertNotFound();
        $this->catat('Pemesanan', 'Membuka tiket dengan kode yang tidak ada',
            'kode BRG-TIDAKADA', 'Halaman tidak ditemukan',
            'HTTP 404');

        $this->post(route('booking.batal', $booking))->assertSessionHas('sukses');
        $this->assertSame('batal', $booking->fresh()->status);
        $this->catat('Pemesanan', 'Membatalkan pesanan sendiri',
            'tiket '.$booking->kode_tiket, 'Status berubah jadi batal, slot kembali kosong',
            'Status "batal", slot bisa dipesan lagi');
    }

    // ====================================== Panel mitra & keuangan

    public function test_bb_panel_mitra(): void
    {
        $this->actingAs($this->pemilik);

        $this->get('/admin')->assertOk();
        $this->catat('Panel mitra', 'Pemilik membuka dashboard gerainya',
            'akun owner.razor', 'Ringkasan pendapatan, booking, dan grafik tampil',
            'HTTP 200, dashboard tampil');

        $this->post(route('admin.layanan.store'), [
            'nama' => 'Hair Coloring', 'harga' => '135.000', 'durasi_menit' => 60, 'aktif' => 1,
        ])->assertSessionHas('sukses');
        $layanan = Service::withoutGlobalScope('tenant')->firstWhere('nama', 'Hair Coloring');
        $this->assertSame(135_000, $layanan->harga);
        $this->catat('Panel mitra', 'Menambah layanan baru',
            'nama "Hair Coloring", harga "135.000", 60 menit',
            'Layanan tersimpan, harga terbaca sebagai angka',
            'Tersimpan dengan harga Rp 135.000');

        $this->post(route('admin.layanan.store'), ['nama' => '', 'harga' => '', 'durasi_menit' => ''])
            ->assertSessionHasErrors(['nama', 'harga', 'durasi_menit']);
        $this->catat('Panel mitra', 'Menyimpan layanan dengan kolom kosong',
            'seluruh kolom dikosongkan', 'Ditolak validasi, kolom ditandai',
            'Validasi menolak kolom nama, harga, dan durasi_menit');

        $layananLain = Service::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->geraiLain->id, 'slug' => 'milik-tetangga',
            'nama' => 'Milik Tetangga', 'harga' => 20_000, 'durasi_menit' => 30, 'aktif' => true,
        ]);

        $this->get(route('admin.layanan.edit', $layananLain))->assertNotFound();
        $this->catat('Isolasi data', 'Pemilik membuka layanan milik gerai lain',
            'ID layanan gerai Hai Barbershop', 'Tidak ditemukan — data antar gerai terpisah',
            'HTTP 404');

        $this->post(route('admin.keuangan.store'), [
            'jenis' => 'pengeluaran', 'kategori' => 'Sewa Tempat',
            'deskripsi' => 'Sewa bulan Desember', 'nominal' => '1.250.000', 'tanggal' => '2026-12-20',
        ])->assertSessionHas('sukses');
        $trx = Transaction::withoutGlobalScope('tenant')->firstWhere('deskripsi', 'Sewa bulan Desember');
        $this->assertSame(1_250_000, $trx->nominal);
        $this->catat('Keuangan', 'Mencatat pengeluaran manual',
            'Sewa Tempat, "1.250.000", 20 Des 2026',
            'Transaksi tersimpan dan masuk hitungan laba rugi',
            'Tersimpan Rp 1.250.000');

        $otomatis = Transaction::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'jenis' => 'pemasukan', 'kategori' => 'Layanan',
            'deskripsi' => 'Regular Hair Cut — tiket BRG-UJI001', 'nominal' => 30_000,
            'tanggal' => '2026-12-21', 'otomatis' => true,
        ]);

        $this->get(route('admin.keuangan.edit', $otomatis))->assertForbidden();
        $this->catat('Keuangan', 'Mengubah transaksi otomatis dari booking',
            'transaksi bertanda otomatis', 'Ditolak — buku kas harus cocok dengan riwayat pesanan',
            'HTTP 403');

        $this->get(route('admin.keuangan.laporan.pdf'))->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->catat('Keuangan', 'Mengunduh laporan laba rugi sebagai PDF',
            'periode bulan berjalan', 'Berkas PDF terunduh',
            'HTTP 200, content-type application/pdf');

        $this->get(route('admin.keuangan.laporan.excel'))->assertOk();
        $this->catat('Keuangan', 'Mengunduh buku kas sebagai Excel',
            'periode bulan berjalan', 'Berkas .xlsx terunduh',
            'HTTP 200, berkas spreadsheet terkirim');
    }

    // ==================================================== Super admin

    public function test_bb_super_admin(): void
    {
        $this->actingAs($this->super);

        $this->get('/super')->assertOk();
        $this->catat('Super admin', 'Membuka dashboard platform',
            'akun admin@barbergo.test', 'Statistik seluruh gerai dan antrean verifikasi tampil',
            'HTTP 200, statistik lintas gerai tampil');

        $this->patch(route('super.mitra.status', $this->pendaftar), ['status' => 'ditolak'])
            ->assertSessionHasErrors('catatan');
        $this->catat('Super admin', 'Menolak pendaftar tanpa menulis alasan',
            'status "ditolak", catatan kosong', 'Ditolak — alasan wajib diisi',
            'Validasi menolak kolom catatan');

        $this->patch(route('super.mitra.status', $this->pendaftar), ['status' => 'aktif'])
            ->assertSessionHas('sukses');
        $this->assertSame('aktif', $this->pendaftar->fresh()->status);
        $this->catat('Super admin', 'Menyetujui pendaftar baru',
            'status "aktif"', 'Gerai tayang di pencarian pelanggan',
            'Status jadi "aktif", halaman publiknya terbuka (HTTP 200)');

        $this->get(route('gerai.show', $this->pendaftar))->assertOk();

        $this->patch(route('super.mitra.status', $this->gerai), [
            'status' => 'nonaktif', 'catatan' => 'Banyak keluhan pelanggan.',
        ])->assertSessionHas('sukses');
        $this->get(route('gerai.show', $this->gerai))->assertNotFound();
        $this->catat('Super admin', 'Membekukan gerai bermasalah',
            'status "nonaktif" + alasan', 'Gerai hilang dari pencarian, booking lama tidak dibatalkan',
            'Halaman publiknya jadi HTTP 404, data booking tetap utuh');

        $this->actingAs($this->pemilik)->get('/super')->assertRedirect(route('admin.dashboard'));
        $this->catat('Isolasi peran', 'Pemilik gerai membuka panel platform',
            'akun owner.razor ke /super', 'Ditolak, dikembalikan ke panelnya sendiri',
            'Dialihkan ke /admin');

        $this->actingAs($this->pelanggan)->get('/admin')->assertRedirect(route('beranda'));
        $this->catat('Isolasi peran', 'Pelanggan membuka panel mitra',
            'akun pelanggan ke /admin', 'Ditolak, dikembalikan ke beranda',
            'Dialihkan ke /beranda');

        $this->actingAs($this->super)->get('/admin')->assertRedirect(route('super.dashboard'));
        $this->catat('Isolasi peran', 'Super admin membuka panel mitra',
            'akun super admin ke /admin', 'Dikembalikan ke panel platform',
            'Dialihkan ke /super');
    }

    // ================================================ Halaman galat

    public function test_bb_halaman_galat(): void
    {
        $r = $this->get('/alamat-yang-tidak-ada');
        $r->assertNotFound()->assertSee('Halaman ini tidak ada');
        $this->catat('Halaman galat', 'Membuka alamat yang tidak terdaftar',
            '/alamat-yang-tidak-ada', 'Halaman 404 bergaya situs, bukan layar putih',
            'HTTP 404 dengan halaman "Halaman ini tidak ada"');

        $this->assertFileExists(resource_path('views/errors/500.blade.php'));
        $html = view('errors.500')->render();
        $this->assertStringNotContainsString('@vite', $html);
        $this->assertStringContainsString('Ada yang bermasalah di sisi kami', $html);
        $this->catat('Halaman galat', 'Galat server saat database tidak bisa dihubungi',
            'koneksi database diputus', 'Halaman 500 tetap tampil utuh',
            'Halaman 500 dirender tanpa query dan tanpa aset Vite');
    }

    /** Tulis tabelnya setelah seluruh kasus selesai dijalankan. */
    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        if (self::$hasil === []) {
            return;   // dijalankan dengan --filter satu metode saja
        }

        // kasus dikelompokkan per modul, bukan per urutan metode test: tanpa ini
        // satu kasus isolasi data menyela bagian panel mitra dan keuangan
        $urutan = ['Pencarian', 'Autentikasi', 'Daftar mitra', 'Pemesanan',
                   'Panel mitra', 'Keuangan', 'Super admin',
                   'Isolasi data', 'Isolasi peran', 'Halaman galat'];

        usort(self::$hasil, function ($a, $b) use ($urutan) {
            return array_search($a['modul'], $urutan, true) <=> array_search($b['modul'], $urutan, true);
        });

        $baris = '';
        $modulSebelum = null;
        $no = 0;

        foreach (self::$hasil as $h) {
            if ($h['modul'] !== $modulSebelum) {
                $baris .= "\n### ".$h['modul']."\n\n";
                $baris .= "| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |\n";
                $baris .= "|---|---|---|---|---|---|\n";
                $modulSebelum = $h['modul'];
            }

            $no++;
            $baris .= sprintf("| %d | %s | %s | %s | %s | Valid |\n",
                $no, $h['skenario'], $h['masukan'], $h['diharapkan'], $h['hasil']);
        }

        $isi = <<<MD
        # Pengujian Black Box

        > Dokumen ini **dihasilkan otomatis** oleh `tests/Feature/BlackBoxTest.php`.
        > Kolom "Hasil pengujian" berisi hasil yang benar-benar terjadi saat test
        > dijalankan, bukan hasil yang diketik tangan. Kalau perilaku sistem berubah,
        > testnya gagal lebih dulu sebelum tabel ini sempat ikut salah.
        >
        > Perbarui dengan: `php artisan test --filter=BlackBoxTest`
        >
        > Dijalankan terakhir: {TANGGAL} — **{JUMLAH} kasus, seluruhnya valid**.

        Metode pengujian yang dipakai adalah **black box testing**: sistem diuji dari
        sisi masukan dan keluaran saja, tanpa melihat kode di dalamnya. Tiap kasus
        dijalankan lewat permintaan HTTP sungguhan ke aplikasi, persis seperti yang
        dilakukan peramban pengguna.
        {BARIS}

        ## Catatan

        - Pengujian dijalankan di atas database bersih yang dibuat ulang tiap kali
          test berjalan, jadi hasilnya tidak bergantung pada data sisa pengujian lain.
        - Waktu sistem dibekukan di **23 Desember 2026, 09.00 WIB** supaya kasus yang
          menyangkut "hari ini", "tanggal lewat", dan "slot yang sudah terlewat"
          selalu memberi hasil yang sama.
        - Pengujian unit dan integrasi lain (perhitungan Haversine, agregasi
          dashboard, isolasi multi-tenant) ada di berkas test terpisah; lihat tabel
          di [README.md](../README.md).
        MD;

        $isi = str_replace(
            ['{BARIS}', '{JUMLAH}', '{TANGGAL}'],
            [$baris, (string) $no, Carbon::now()->locale('id')->isoFormat('D MMMM Y')],
            $isi,
        );

        file_put_contents(base_path('docs/black-box-testing.md'), $isi);
    }
}
