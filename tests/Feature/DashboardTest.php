<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Review;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Dashboard mitra: ketepatan angka agregat, kebocoran antar gerai, dan
 * validasi tiket di meja kasir.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $gerai;
    private Barbershop $tetangga;
    private Service $layanan;
    private Barber $kapster;
    private Barber $kapsterB;
    private int $urut = 0;
    private User $pemilik;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        // Rabu, supaya kolom heatmap bisa diperiksa dengan pasti
        Carbon::setTestNow(Carbon::parse('2026-12-23 14:00:00'));

        $this->gerai    = $this->buatGerai('razor-barber', 'Razor Barbershop', '10:00:00', '22:00:00');
        $this->tetangga = $this->buatGerai('mrcut-barber', 'MR.CUT Barbershop', '09:00:00', '21:00:00');

        $this->layanan = Service::create([
            'barbershop_id' => $this->gerai->id, 'slug' => 'regular-hair-cut',
            'nama' => 'Regular Hair Cut', 'harga' => 30000, 'durasi_menit' => 30,
            'foto' => 'assets/services/regular-hair-cut.svg', 'aktif' => true,
        ]);

        $this->kapster = Barber::create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Dimas Aryo',
            'spesialisasi' => 'Fade', 'foto' => 'assets/avatars/dimas-aryo.svg', 'aktif' => true,
        ]);
        $this->kapsterB = Barber::create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Erik Saputra',
            'spesialisasi' => 'Classic', 'foto' => 'assets/avatars/erik-saputra.svg', 'aktif' => true,
        ]);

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

    private function buatGerai(string $slug, string $nama, string $buka, string $tutup): Barbershop
    {
        $gerai = Barbershop::create([
            'slug' => $slug, 'nama' => $nama, 'alamat' => 'Bengkalis, Riau',
            'lat' => 1.469864, 'lng' => 102.114166, 'telp' => '0812-0000-0000',
            'buka' => $buka, 'tutup' => $tutup,
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif',
        ]);

        foreach (OperatingHour::HARI as $hari) {
            $gerai->operatingHours()->create([
                'hari' => $hari, 'jam_buka' => $buka,
                'jam_tutup' => $tutup, 'tutup' => false,
            ]);
        }

        return $gerai;
    }

    private function dashboard(?Barbershop $gerai = null, int $hari = 30): DashboardService
    {
        return DashboardService::untuk(
            $gerai ?? $this->gerai,
            today()->copy()->subDays($hari - 1),
            today(),
        );
    }

    /**
     * Satu kapster tidak boleh punya dua booking pada jam yang sama, jadi
     * jam dan kapster berganti otomatis kecuali tes menentukannya sendiri.
     */
    private function buatBooking(array $atribut = []): Booking
    {
        $n = $this->urut++;

        return Booking::withoutGlobalScope('tenant')->create(array_merge([
            'barbershop_id' => $this->gerai->id,
            'user_id'       => $this->pelanggan->id,
            'service_id'    => $this->layanan->id,
            'barber_id'     => ($n % 2 === 0 ? $this->kapster : $this->kapsterB)->id,
            'kode_tiket'    => Booking::buatKodeTiket(),
            'tanggal'       => today(),
            'jam'           => sprintf('%02d:00:00', 10 + $n % 12),
            'harga'         => 30000,
            'status'        => 'menunggu',
        ], $atribut));
    }

    private function catat(string $jenis, int $nominal, $tanggal, string $kategori = 'Layanan'): Transaction
    {
        return Transaction::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id,
            'jenis'         => $jenis,
            'kategori'      => $kategori,
            'deskripsi'     => 'Uji',
            'nominal'       => $nominal,
            'tanggal'       => $tanggal,
            'otomatis'      => false,
        ]);
    }

    // =========================================================== KPI

    public function test_pendapatan_hari_ini_dan_selisihnya_terhadap_kemarin(): void
    {
        $this->catat('pemasukan', 200_000, today());
        $this->catat('pemasukan',  50_000, today());
        $this->catat('pemasukan', 100_000, today()->copy()->subDay());

        $kpi = $this->dashboard()->kpi();

        $this->assertSame(250_000, $kpi['pendapatan']['mentah']);
        $this->assertSame('Rp 250.000', $kpi['pendapatan']['nilai']);
        // naik dari 100.000 ke 250.000 = +150%
        $this->assertSame(150.0, $kpi['pendapatan']['delta']);
    }

    public function test_selisih_tidak_dihitung_ketika_periode_pembanding_kosong(): void
    {
        $this->catat('pemasukan', 200_000, today());

        $kpi = $this->dashboard()->kpi();

        // membagi dengan nol akan menghasilkan persentase tak terhingga,
        // jadi kartunya memilih tidak menampilkan apa pun
        $this->assertNull($kpi['pendapatan']['delta']);
    }

    public function test_saldo_kas_adalah_seluruh_pemasukan_dikurangi_pengeluaran(): void
    {
        $this->catat('pemasukan',   900_000, today()->copy()->subMonths(3));
        $this->catat('pengeluaran', 400_000, today(), 'Sewa Tempat');

        // saldo mengabaikan periode yang dipilih: ini uang yang benar-benar ada
        $this->assertSame(500_000, $this->dashboard(hari: 7)->kpi()['saldo']['mentah']);
    }

    public function test_sparkline_pendapatan_berisi_empat_belas_hari(): void
    {
        $this->catat('pemasukan', 70_000, today()->copy()->subDays(3));

        $spark = $this->dashboard()->kpi()['pendapatan']['sparkline'];

        $this->assertCount(14, $spark);
        $this->assertSame(70_000, $spark[10]);   // 14 hari, indeks ke-10 = 3 hari lalu
        $this->assertSame(0, $spark[13]);
    }

    public function test_tingkat_kehadiran_hanya_menghitung_booking_yang_sudah_tuntas(): void
    {
        $bulanIni = today()->copy()->startOfMonth()->addDays(2);

        $this->buatBooking(['status' => 'selesai', 'tanggal' => $bulanIni]);
        $this->buatBooking(['status' => 'selesai', 'tanggal' => $bulanIni]);
        $this->buatBooking(['status' => 'hangus',  'tanggal' => $bulanIni]);
        $this->buatBooking(['status' => 'batal',   'tanggal' => $bulanIni]);
        // masih menunggu: belum bisa dinilai hadir atau tidak
        $this->buatBooking(['status' => 'menunggu', 'tanggal' => $bulanIni]);

        $this->assertSame(50.0, $this->dashboard()->kpi()['kehadiran']['mentah']);
    }

    // ====================================================== arus kas

    public function test_arus_kas_mengisi_hari_tanpa_transaksi_dengan_nol(): void
    {
        $this->catat('pemasukan',   300_000, today());
        $this->catat('pengeluaran', 120_000, today()->copy()->subDays(2), 'Promosi');

        $arus = $this->dashboard(hari: 7)->arusKas();

        $this->assertCount(7, $arus['tanggal']);
        $this->assertSame(today()->toDateString(), end($arus['tanggal']));
        $this->assertSame(300_000, $arus['pemasukan'][6]);
        $this->assertSame(0,       $arus['pemasukan'][5]);
        $this->assertSame(120_000, $arus['pengeluaran'][4]);
        $this->assertSame(420_000, array_sum($arus['pemasukan']) + array_sum($arus['pengeluaran']));
    }

    public function test_komposisi_layanan_meringkas_sisanya_menjadi_lainnya(): void
    {
        // tujuh layanan: lima teratas tampil apa adanya, dua sisanya digabung
        foreach (range(1, 7) as $n) {
            $layanan = Service::create([
                'barbershop_id' => $this->gerai->id, 'slug' => "layanan-{$n}",
                'nama' => "Layanan {$n}", 'harga' => $n * 10_000, 'durasi_menit' => 30,
                'foto' => 'assets/services/regular-hair-cut.svg', 'aktif' => true,
            ]);

            $this->buatBooking([
                'status' => 'selesai', 'service_id' => $layanan->id, 'harga' => $n * 10_000,
            ]);
        }

        $komposisi = $this->dashboard()->komposisiLayanan();

        $this->assertCount(6, $komposisi);
        $this->assertSame('Layanan 7', $komposisi->first()->nama);
        $this->assertSame('Lainnya', $komposisi->last()->nama);
        // dua termurah yang tersisa: 10.000 + 20.000
        $this->assertSame(30_000, (int) $komposisi->last()->total);
        $this->assertSame(2, (int) $komposisi->last()->jumlah);
    }

    // ================================================ jam & kapster

    public function test_jam_dashboard_mengikuti_jam_operasional_gerai(): void
    {
        // Razor buka 10.00–22.00, jadi slot terakhir mulai 21.00
        $this->assertSame(range(10, 21), $this->dashboard()->jamOperasi());
        $this->assertSame(range(9, 20), $this->dashboard($this->tetangga)->jamOperasi());
    }

    public function test_heatmap_menempatkan_booking_pada_hari_dan_jam_yang_tepat(): void
    {
        // 23 Desember 2026 jatuh pada hari Rabu
        $this->buatBooking(['jam' => '14:00:00', 'barber_id' => $this->kapster->id]);
        $this->buatBooking(['jam' => '14:00:00', 'barber_id' => $this->kapsterB->id, 'status' => 'selesai']);
        // dibatalkan: tidak menandakan jam ramai
        $this->buatBooking(['jam' => '15:00:00', 'status' => 'batal']);

        $heatmap = $this->dashboard()->heatmapJam();

        $this->assertSame(2, $heatmap['Rabu'][14]);
        $this->assertSame(0, $heatmap['Rabu'][15]);
        $this->assertSame(0, $heatmap['Kamis'][14]);
        $this->assertSame(range(10, 21), array_keys($heatmap['Rabu']));
    }

    public function test_performa_kapster_hanya_menghitung_booking_selesai(): void
    {
        $satu = ['barber_id' => $this->kapster->id];
        $this->buatBooking($satu + ['status' => 'selesai', 'harga' => 30_000]);
        $this->buatBooking($satu + ['status' => 'selesai', 'harga' => 45_000]);
        $this->buatBooking($satu + ['status' => 'menunggu', 'harga' => 60_000]);

        $kapster = $this->dashboard()->performaKapster()->first();

        $this->assertSame('Dimas Aryo', $kapster->nama);
        $this->assertSame(2, $kapster->jumlah);
        $this->assertSame(75_000, $kapster->pendapatan);
        $this->assertNull($kapster->rating);
    }

    public function test_funnel_menghitung_konversi_tiap_tahap(): void
    {
        $diulas = $this->buatBooking(['status' => 'selesai']);
        $this->buatBooking(['status' => 'selesai']);
        $this->buatBooking(['status' => 'menunggu']);
        $this->buatBooking(['status' => 'batal']);

        Review::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->gerai->id, 'booking_id' => $diulas->id,
            'user_id' => $this->pelanggan->id, 'rating' => 5,
            'komentar' => 'Rapi', 'tanggal' => today(),
        ]);

        $funnel = $this->dashboard()->funnel();

        $this->assertSame([4, 3, 2, 1], array_column($funnel['tahap'], 'jumlah'));
        $this->assertSame(1, $funnel['batal']);
        $this->assertSame(0, $funnel['hangus']);
        $this->assertSame(25.0, $funnel['tahap'][3]['persen']);     // 1 dari 4 booking
        $this->assertSame(50.0, $funnel['tahap'][3]['konversi']);   // 1 dari 2 yang selesai
    }

    // ============================================= isolasi antar gerai

    public function test_dashboard_tidak_memuat_angka_gerai_lain(): void
    {
        $this->catat('pemasukan', 500_000, today());

        Transaction::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->tetangga->id, 'jenis' => 'pemasukan',
            'kategori' => 'Layanan', 'deskripsi' => 'Punya tetangga',
            'nominal' => 9_000_000, 'tanggal' => today(), 'otomatis' => false,
        ]);

        $kpi = $this->dashboard()->kpi();

        $this->assertSame(500_000, $kpi['pendapatan']['mentah']);
        $this->assertSame(500_000, $kpi['saldo']['mentah']);
        $this->assertSame(0, $this->dashboard($this->tetangga)->kpi()['booking']['mentah']);
    }

    public function test_halaman_dashboard_hanya_untuk_pemilik(): void
    {
        // urutan penting: actingAs bertahan sampai akhir tes
        $this->get('/admin')->assertRedirect(route('masuk'));
        $this->actingAs($this->pelanggan)->get('/admin')->assertRedirect(route('beranda'));

        $this->actingAs($this->pemilik)->get('/admin')
            ->assertOk()
            ->assertSee('Razor Barbershop')
            ->assertSee('Validasi tiket');
    }

    public function test_rentang_tanggal_sendiri_ditolak_bila_tidak_masuk_akal(): void
    {
        $this->actingAs($this->pemilik)
            ->get('/admin?dari=2026-12-20&sampai=2026-12-10')
            ->assertSessionHasErrors('sampai');

        $this->actingAs($this->pemilik)
            ->get('/admin?dari=2026-12-20')
            ->assertSessionHasErrors('sampai');

        $this->actingAs($this->pemilik)
            ->get('/admin?dari=2026-12-20&sampai=2026-12-22')
            ->assertOk()
            ->assertSee('20 Des 2026 – 22 Des 2026');
    }

    // =============================================== validasi tiket

    public function test_validasi_tiket_menandai_selesai_dan_mencatat_pemasukan(): void
    {
        $booking = $this->buatBooking(['harga' => 72_000]);

        $this->actingAs($this->pemilik)
            ->post(route('admin.validasi'), ['kode' => $booking->kode_tiket])
            ->assertRedirect();

        $this->actingAs($this->pemilik)
            ->post(route('admin.validasi.selesai', $booking))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $booking->refresh();
        $this->assertSame('selesai', $booking->status);
        $this->assertNotNull($booking->dikonfirmasi_pada);

        $transaksi = Transaction::withoutGlobalScope('tenant')
            ->where('booking_id', $booking->id)->first();

        $this->assertNotNull($transaksi);
        $this->assertSame('pemasukan', $transaksi->jenis);
        $this->assertSame(72_000, $transaksi->nominal);
        $this->assertTrue($transaksi->otomatis);
    }

    public function test_tiket_kemarin_yang_diselesaikan_hari_ini_masuk_pendapatan_hari_ini(): void
    {
        $lewatKasir = $this->buatBooking(['status' => 'menunggu', 'tanggal' => today()->subDays(3), 'harga' => 24_000]);
        $lewatDaftar = $this->buatBooking(['status' => 'menunggu', 'tanggal' => today()->subDay(), 'harga' => 30_000]);
        $this->actingAs($this->pemilik);

        $this->post(route('admin.validasi.selesai', $lewatKasir));
        $this->assertSame(24_000, $this->dashboard()->kpi()['pendapatan']['mentah']);

        $this->patch(route('admin.booking.status', $lewatDaftar), ['status' => 'selesai']);
        $this->assertSame(54_000, $this->dashboard()->kpi()['pendapatan']['mentah']);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee(['Rp 54.000', 'kemarin Rp 0']);
        $this->assertSame(54_000, last($this->dashboard()->kpi()['pendapatan']['sparkline']));
    }

    public function test_pemberitahuan_panel_hanya_muncul_sekali(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'password' => 'password', 'role' => 'superadmin']);

        foreach ([
            [$this->pemilik, route('admin.dashboard')],
            [$this->pemilik, route('admin.booking')],
            [$this->pemilik, route('admin.layanan.index')],
            [$this->pemilik, route('admin.kapster.index')],
            [$this->pemilik, route('admin.jadwal')],
            [$this->pemilik, route('admin.keuangan')],
            [$this->pemilik, route('admin.keuangan.create')],
            [$admin, route('super.dashboard')],
            [$admin, route('super.mitra')],
            [$admin, route('super.mitra.show', $this->gerai)],
        ] as [$akun, $url]) {
            $html = $this->actingAs($akun)->withSession(['sukses' => 'Pesan uji tunggal.'])->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'Pesan uji tunggal.'), $url);
        }
    }

    public function test_tiket_yang_sudah_selesai_tidak_dicatat_dua_kali(): void
    {
        $booking = $this->buatBooking(['harga' => 72_000]);

        $this->actingAs($this->pemilik)->post(route('admin.validasi.selesai', $booking));
        $this->actingAs($this->pemilik)->post(route('admin.validasi.selesai', $booking))
            ->assertSessionHas('validasi.status', 'gagal');

        $this->assertSame(1, Transaction::withoutGlobalScope('tenant')
            ->where('booking_id', $booking->id)->count());
    }

    public function test_kode_tanpa_awalan_tetap_dikenali_dan_kode_asing_ditolak(): void
    {
        $booking = $this->buatBooking();
        $polos   = str_replace('BRG-', '', $booking->kode_tiket);

        $this->actingAs($this->pemilik)
            ->post(route('admin.validasi'), ['kode' => strtolower($polos)])
            ->assertSessionHas('validasi.status', 'ketemu');

        $this->actingAs($this->pemilik)
            ->post(route('admin.validasi'), ['kode' => 'ZZZZZZ'])
            ->assertSessionHas('validasi.status', 'gagal');
    }

    public function test_pemilik_tidak_bisa_memvalidasi_tiket_gerai_lain(): void
    {
        $lain = Booking::withoutGlobalScope('tenant')->create([
            'barbershop_id' => $this->tetangga->id,
            'user_id'       => $this->pelanggan->id,
            'service_id'    => $this->layanan->id,
            'kode_tiket'    => Booking::buatKodeTiket(),
            'tanggal'       => today(), 'jam' => '14:00:00',
            'harga'         => 30000, 'status' => 'menunggu',
        ]);

        $this->actingAs($this->pemilik)
            ->post(route('admin.validasi'), ['kode' => $lain->kode_tiket])
            ->assertSessionHas('validasi.status', 'gagal');

        $this->actingAs($this->pemilik)
            ->post(route('admin.validasi.selesai', $lain))
            ->assertNotFound();

        $this->assertSame('menunggu', $lain->fresh()->status);
    }
}
