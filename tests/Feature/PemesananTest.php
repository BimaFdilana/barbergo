<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Services\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Alur pemesanan pelanggan: pemilihan slot, pencegahan bentrok, penerbitan
 * kode tiket, pembatalan, dan ulasan.
 */
class PemesananTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $gerai;
    private Service $layanan;
    private Barber $kapsterA;
    private Barber $kapsterB;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        // waktu dibekukan supaya "hari ini" dan "jam lewat" selalu sama
        Carbon::setTestNow(Carbon::parse('2026-12-23 14:00:00')); // Rabu

        $this->gerai = Barbershop::create([
            'slug' => 'razor-barber', 'nama' => 'Razor Barbershop',
            'alamat' => 'Bengkalis, Riau', 'lat' => 1.469864, 'lng' => 102.114166,
            'telp' => '0812-0000-0000', 'buka' => '10:00:00', 'tutup' => '22:00:00',
            'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif',
        ]);

        foreach (OperatingHour::HARI as $hari) {
            $this->gerai->operatingHours()->create([
                'hari' => $hari, 'jam_buka' => '10:00:00',
                'jam_tutup' => '22:00:00', 'tutup' => $hari === 'Minggu',
            ]);
        }

        $this->layanan = Service::create([
            'barbershop_id' => $this->gerai->id, 'slug' => 'regular-hair-cut',
            'nama' => 'Regular Hair Cut', 'harga' => 30000, 'durasi_menit' => 30,
            'foto' => 'assets/services/regular-hair-cut.svg', 'aktif' => true,
        ]);

        $this->kapsterA = Barber::create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Dimas Aryo',
            'spesialisasi' => 'Fade', 'foto' => 'assets/avatars/dimas-aryo.svg', 'aktif' => true,
        ]);
        $this->kapsterB = Barber::create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Erik Saputra',
            'spesialisasi' => 'Classic', 'foto' => 'assets/avatars/erik-saputra.svg', 'aktif' => true,
        ]);

        $this->pelanggan = User::create([
            'name' => 'Ahmad Syahputra', 'email' => 'ahmad@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pelangganLain(): User
    {
        return User::create([
            'name' => 'Citra Lestari', 'email' => 'citra@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);
    }

    /** Gerai kedua dengan satu kapster dan satu layanan, buka tiap hari. */
    private function pesanDiGeraiLain(string $tanggal, string $jam): \Illuminate\Testing\TestResponse
    {
        $lain = Barbershop::firstOrCreate(['slug' => 'gerai-lain'], [
            'nama' => 'Gerai Lain', 'alamat' => '-', 'lat' => 1.47, 'lng' => 102.11,
            'buka' => '09:00:00', 'tutup' => '21:00:00', 'status' => 'aktif',
        ]);
        $layanan = Service::withoutGlobalScope('tenant')->firstOrCreate(
            ['barbershop_id' => $lain->id, 'slug' => 'cukur'],
            ['nama' => 'Cukur', 'harga' => 20000, 'durasi_menit' => 20, 'aktif' => true]);
        Barber::withoutGlobalScope('tenant')->firstOrCreate(
            ['barbershop_id' => $lain->id, 'nama' => 'Fikri'], ['aktif' => true]);

        return $this->actingAs($this->pelanggan)->post(route('booking.store', $lain), [
            'service_id' => $layanan->id, 'tanggal' => $tanggal, 'jam' => $jam,
        ]);
    }

    private function besok(): string
    {
        return today()->addDay()->toDateString();
    }

    private function pesan(array $ganti = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->pelanggan)->post(
            route('booking.store', $this->gerai),
            array_merge([
                'service_id' => $this->layanan->id,
                'barber_id'  => $this->kapsterA->id,
                'tanggal'    => $this->besok(),
                'jam'        => '14:00',
            ], $ganti)
        );
    }

    // ------------------------------------------------------------ slot

    public function test_slot_kosong_pada_hari_gerai_libur(): void
    {
        $minggu = Carbon::parse('2026-12-27');   // Minggu

        $this->assertNull(app(SlotService::class)->jamOperasional($this->gerai, $minggu));
        $this->assertCount(0, app(SlotService::class)->slot($this->gerai, $minggu));
    }

    public function test_slot_dibuat_sepanjang_jam_operasional(): void
    {
        $slot = app(SlotService::class)->slot($this->gerai, today()->addDay());

        // 10.00 sampai 21.00 — slot terakhir mulai sebelum jam tutup
        $this->assertCount(12, $slot);
        $this->assertSame('10:00', $slot->first()['jam']);
        $this->assertSame('21:00', $slot->last()['jam']);
    }

    public function test_jam_yang_sudah_lewat_hari_ini_tidak_bisa_dipilih(): void
    {
        $slot = app(SlotService::class)->slot($this->gerai, today());

        $this->assertFalse($slot->firstWhere('jam', '13:00')['tersedia']);
        $this->assertSame('lewat', $slot->firstWhere('jam', '13:00')['alasan']);
        $this->assertTrue($slot->firstWhere('jam', '15:00')['tersedia']);
    }

    public function test_slot_penuh_ketika_seluruh_kapster_terisi(): void
    {
        foreach ([$this->kapsterA, $this->kapsterB] as $k) {
            Booking::create([
                'kode_tiket' => Booking::buatKodeTiket(), 'user_id' => $this->pelanggan->id,
                'barbershop_id' => $this->gerai->id, 'service_id' => $this->layanan->id,
                'barber_id' => $k->id, 'tanggal' => $this->besok(), 'jam' => '16:00:00',
                'harga' => 30000, 'status' => 'menunggu',
            ]);
        }

        $slot = app(SlotService::class)->slot($this->gerai, today()->addDay());
        $jam16 = $slot->firstWhere('jam', '16:00');

        $this->assertFalse($jam16['tersedia']);
        $this->assertSame('penuh', $jam16['alasan']);
        $this->assertSame(0, $jam16['sisa']);
    }

    public function test_pesanan_yang_dibatalkan_mengembalikan_slotnya(): void
    {
        Booking::create([
            'kode_tiket' => Booking::buatKodeTiket(), 'user_id' => $this->pelanggan->id,
            'barbershop_id' => $this->gerai->id, 'service_id' => $this->layanan->id,
            'barber_id' => $this->kapsterA->id, 'tanggal' => $this->besok(), 'jam' => '16:00:00',
            'harga' => 30000, 'status' => 'batal',
        ]);

        $this->assertTrue(
            app(SlotService::class)->tersedia($this->gerai, $this->besok(), '16:00', $this->kapsterA->id)
        );
    }

    public function test_kapster_yang_libur_hari_itu_tidak_bisa_dipesan(): void
    {
        // besok Kamis; kapster A hanya masuk Senin
        $this->kapsterA->update(['hari_kerja' => ['Senin']]);

        $slot = app(SlotService::class)->slot($this->gerai, today()->addDay(), $this->kapsterA->id);
        $this->assertFalse($slot->contains('tersedia', true));
        $this->assertSame('libur', $slot->first()['alasan']);

        $this->pesan()->assertSessionHasErrors('jam');
        $this->assertSame(0, Booking::withoutGlobalScope('tenant')->count());

        $this->get(route('booking.create', [$this->gerai, 'service' => $this->layanan->id,
            'barber' => $this->kapsterA->id, 'tanggal' => $this->besok(), 'langkah' => 'jadwal']))
            ->assertOk()->assertSee('Dimas Aryo libur pada tanggal ini');
    }

    // ------------------------------------------- satu booking per hari

    public function test_satu_hari_hanya_satu_booking_di_gerai_mana_pun(): void
    {
        $this->pesan()->assertSessionHasNoErrors();

        $this->pesanDiGeraiLain($this->besok(), '14:00')->assertSessionHasErrors('tanggal');
        $this->pesanDiGeraiLain($this->besok(), '18:00')->assertSessionHasErrors('tanggal');
        $this->pesan(['jam' => '18:00'])->assertSessionHasErrors('tanggal');
        $this->assertSame(1, Booking::withoutGlobalScope('tenant')->count());

        // hari lain dan pelanggan lain tidak terpengaruh
        $this->pesanDiGeraiLain('2026-12-25', '14:00')->assertSessionHasNoErrors();
        $this->pelanggan = $this->pelangganLain();
        $this->pesanDiGeraiLain($this->besok(), '18:00')->assertSessionHasNoErrors();
    }

    public function test_hanya_pembatalan_yang_mengembalikan_jatah_hari_itu(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();

        foreach (['selesai', 'hangus'] as $status) {
            $booking->update(['status' => $status]);
            $this->pesanDiGeraiLain($this->besok(), '16:00')->assertSessionHasErrors('tanggal');
        }

        $booking->update(['status' => 'menunggu']);
        $this->post(route('booking.batal', $booking))->assertSessionHas('sukses');
        $this->pesanDiGeraiLain($this->besok(), '16:00')->assertSessionHasNoErrors();
    }

    public function test_formulir_menjelaskan_tanggal_yang_sudah_dipesan(): void
    {
        $this->pesan(['tanggal' => today()->toDateString(), 'jam' => '18:00']);
        $kode = Booking::withoutGlobalScope('tenant')->first()->kode_tiket;

        // hari ini dilewati, jadi formulir langsung membuka besok
        $this->get(route('booking.create', $this->gerai))->assertViewHas('tanggal', $this->besok());

        $this->get(route('booking.create', [$this->gerai, 'service' => $this->layanan->id,
            'tanggal' => today()->toDateString(), 'langkah' => 'jadwal']))
            ->assertOk()->assertSee('Kamu sudah punya booking pada tanggal ini')
            ->assertSee(route('tiket', $kode))->assertDontSee('Pesan Sekarang');
    }

    // ------------------------------------------------------- formulir

    public function test_formulir_membuka_hari_berikutnya_bila_slot_hari_ini_habis(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 21:30:00'));

        $this->actingAs($this->pelanggan)->get(route('booking.create', $this->gerai))
            ->assertOk()->assertViewHas('tanggal', '2026-12-24');
    }

    public function test_wizard_membuka_langkah_sesuai_pilihan_yang_sudah_ada(): void
    {
        $buka = fn (array $q = []) => $this->actingAs($this->pelanggan)
            ->get(route('booking.create', [$this->gerai, ...$q]))->assertOk();
        $lengkap = ['service' => $this->layanan->id, 'tanggal' => $this->besok(), 'jam' => '15:00'];

        // mulai dari awal tanpa layanan terpilih; dari halaman gerai langsung ke kapster
        $buka()->assertViewHas('langkah', 'layanan')->assertViewHas('terpilih', null)->assertViewHas('kurang', null);
        $buka(['service' => $this->layanan->id])->assertViewHas('langkah', 'kapster');
        $buka([...$lengkap, 'langkah' => 'konfirmasi'])->assertViewHas('langkah', 'konfirmasi')
            ->assertSee('Pesan Sekarang')->assertSee('pukul 15.00');

        // langkah tidak bisa dilompati lewat alamat
        $buka(['langkah' => 'konfirmasi'])->assertViewHas('langkah', 'layanan')->assertSee('Pilih dulu layanan');
        $buka(['service' => $this->layanan->id, 'langkah' => 'konfirmasi'])
            ->assertViewHas('langkah', 'jadwal')->assertSee('Pilih dulu jam');
        $buka([...$lengkap, 'jam' => '23:00', 'langkah' => 'konfirmasi'])
            ->assertViewHas('langkah', 'jadwal')->assertSee('Jam itu sudah tidak tersedia');
        $buka(['langkah' => 'ngawur'])->assertViewHas('langkah', 'layanan');
    }

    public function test_slot_yang_keburu_diambil_mengembalikan_ke_langkah_jadwal(): void
    {
        $this->pesan(['jam' => '15:00']);
        $this->pelanggan = $this->pelangganLain();

        $konfirmasi = route('booking.create', [$this->gerai, 'service' => $this->layanan->id,
            'barber' => $this->kapsterA->id, 'tanggal' => $this->besok(), 'jam' => '15:00', 'langkah' => 'konfirmasi']);

        $this->from($konfirmasi);
        $this->pesan(['jam' => '15:00'])->assertRedirect($konfirmasi);
        $this->get($konfirmasi)->assertViewHas('langkah', 'jadwal')->assertSee('keburu dipesan orang lain');
    }

    public function test_gerai_tanpa_kapster_melewati_langkah_kapster(): void
    {
        Barber::withoutGlobalScope('tenant')->update(['aktif' => false]);

        $this->actingAs($this->pelanggan)
            ->get(route('booking.create', [$this->gerai, 'service' => $this->layanan->id]))
            ->assertViewHas('langkah', 'jadwal')->assertSee('Belum ada kapster yang bertugas');
    }

    public function test_jam_terpilih_dipertahankan_hanya_selama_masih_kosong(): void
    {
        $url = fn (string $jam) => route('booking.create', [
            $this->gerai, 'barber' => $this->kapsterA->id, 'tanggal' => $this->besok(), 'jam' => $jam,
        ]);
        $this->pesan(['jam' => '14:00']);
        $this->actingAs($this->pelangganLain());

        $this->get($url('15:00'))->assertViewHas('jamTerpilih', '15:00');
        $this->get($url('14:00'))->assertViewHas('jamTerpilih', null);
        $this->get($url('99:99'))->assertViewHas('jamTerpilih', null);
    }

    // --------------------------------------------------------- memesan

    public function test_pelanggan_bisa_memesan_slot_kosong(): void
    {
        $this->pesan()->assertRedirect();

        $booking = Booking::withoutGlobalScope('tenant')->first();

        $this->assertNotNull($booking);
        $this->assertSame('menunggu', $booking->status);
        $this->assertSame(30000, $booking->harga);
        $this->assertSame($this->kapsterA->id, $booking->barber_id);
        $this->assertMatchesRegularExpression('/^BRG-[A-Z0-9]{6}$/', $booking->kode_tiket);
    }

    public function test_harga_disalin_saat_memesan_sehingga_kebal_perubahan_tarif(): void
    {
        $this->pesan();
        $this->layanan->update(['harga' => 99000]);

        $this->assertSame(30000, Booking::withoutGlobalScope('tenant')->first()->harga);
    }

    public function test_kapster_dipilihkan_otomatis_bila_pelanggan_tidak_menentukan(): void
    {
        $this->pesan(['barber_id' => null])->assertRedirect();

        $this->assertNotNull(Booking::withoutGlobalScope('tenant')->first()->barber_id);
    }

    public function test_slot_kapster_yang_sudah_terisi_ditolak(): void
    {
        $this->pesan()->assertRedirect();

        $this->pelanggan = $this->pelangganLain();
        $this->pesan()->assertSessionHasErrors('jam');

        $this->assertSame(1, Booking::withoutGlobalScope('tenant')->count());
    }

    public function test_pelanggan_lain_masih_bisa_memesan_jam_sama_dengan_kapster_berbeda(): void
    {
        $this->pesan()->assertRedirect();

        $this->pelanggan = $this->pelangganLain();
        $this->pesan(['barber_id' => $this->kapsterB->id])->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::withoutGlobalScope('tenant')->count());
    }

    public function test_tanggal_yang_sudah_lewat_ditolak(): void
    {
        $this->pesan(['tanggal' => today()->subDay()->toDateString()])
            ->assertSessionHasErrors('tanggal');
    }

    public function test_tanggal_lebih_dari_dua_minggu_ditolak(): void
    {
        $this->pesan(['tanggal' => today()->addDays(20)->toDateString()])
            ->assertSessionHasErrors('tanggal');
    }

    public function test_memesan_pada_hari_gerai_libur_ditolak(): void
    {
        $this->pesan(['tanggal' => '2026-12-27'])   // Minggu
            ->assertSessionHasErrors('tanggal');
    }

    public function test_layanan_milik_gerai_lain_ditolak(): void
    {
        $lain = Barbershop::create([
            'slug' => 'lain', 'nama' => 'Gerai Lain', 'alamat' => '-',
            'lat' => 1.47, 'lng' => 102.11, 'buka' => '09:00:00', 'tutup' => '21:00:00',
        ]);
        $layananLain = Service::create([
            'barbershop_id' => $lain->id, 'slug' => 'x', 'nama' => 'Cukur',
            'harga' => 20000, 'durasi_menit' => 20, 'aktif' => true,
        ]);

        $this->pesan(['service_id' => $layananLain->id])
            ->assertSessionHasErrors('service_id');
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('booking.create', $this->gerai))->assertRedirect(route('masuk'));
    }

    // ----------------------------------------------------------- tiket

    public function test_pemesan_bisa_membuka_tiketnya(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();

        $this->actingAs($this->pelanggan)
            ->get(route('tiket', $booking->kode_tiket))
            ->assertOk()
            ->assertSee($booking->kode_tiket)
            ->assertSee('Razor Barbershop');
    }

    public function test_pelanggan_lain_tidak_bisa_membuka_tiket_orang(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();

        $orangLain = User::create([
            'name' => 'Budi', 'email' => 'budi@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);

        $this->actingAs($orangLain)
            ->get(route('tiket', $booking->kode_tiket))
            ->assertForbidden();
    }

    // ------------------------------------------------------ pembatalan

    public function test_pesanan_bisa_dibatalkan_sebelum_batas_waktu(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();

        $this->actingAs($this->pelanggan)
            ->post(route('booking.batal', $booking))
            ->assertRedirect(route('booking.index'));

        $this->assertSame('batal', $booking->fresh()->status);
    }

    public function test_pembatalan_ditutup_satu_jam_sebelum_jadwal(): void
    {
        $this->pesan(['tanggal' => today()->toDateString(), 'jam' => '15:00']);
        $booking = Booking::withoutGlobalScope('tenant')->first();

        // jadwal 15.00: pukul 14.01 sudah terlambat, tepat pukul 14.00 masih boleh
        Carbon::setTestNow(Carbon::parse('2026-12-23 14:01:00'));
        $this->actingAs($this->pelanggan)
            ->post(route('booking.batal', $booking))
            ->assertRedirect();

        $this->assertSame('menunggu', $booking->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-12-23 14:00:00'));
        $this->post(route('booking.batal', $booking))->assertSessionHas('sukses');
        $this->assertSame('batal', $booking->fresh()->status);
    }

    public function test_pembatalan_pesanan_orang_lain_ditolak(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();

        $orangLain = User::create([
            'name' => 'Budi', 'email' => 'budi2@mail.test',
            'password' => 'password', 'role' => 'customer',
        ]);

        $this->actingAs($orangLain)
            ->post(route('booking.batal', $booking))
            ->assertForbidden();

        $this->assertSame('menunggu', $booking->fresh()->status);
    }

    // ----------------------------------------------------- daftar pesanan

    public function test_kartu_jadwal_mengingatkan_20_menit_sebelumnya(): void
    {
        $this->pesanan('2026-12-23', '15:00:00');   // layanan 30 menit
        $this->actingAs($this->pelanggan);

        foreach ([
            '14:39:59' => 'nanti',
            '14:40:00' => 'segera',
            '14:59:59' => 'segera',
            '15:00:00' => 'masuk',
            '15:29:59' => 'masuk',
            '15:30:00' => 'lewat',
        ] as $jam => $keadaan) {
            Carbon::setTestNow("2026-12-23 {$jam}");
            $this->get(route('beranda'))->assertOk()->assertSee('data-keadaan="'.$keadaan.'"', false);
        }
    }

    public function test_beranda_menaruh_jadwal_di_atas_daftar_gerai(): void
    {
        $this->pesanan('2026-12-24', '15:00:00');

        $this->actingAs($this->pelanggan)->get(route('beranda'))->assertOk()
            ->assertSeeInOrder(['Jadwal kamu', 'Lihat Tiket', 'Semua barbershop'])
            ->assertSee('data-keadaan="nanti"', false);
    }

    private function pesanan(string $tanggal, string $jam, string $status = 'menunggu', ?User $milik = null): Booking
    {
        return Booking::create([
            'kode_tiket' => Booking::buatKodeTiket(), 'user_id' => ($milik ?? $this->pelanggan)->id,
            'barbershop_id' => $this->gerai->id, 'service_id' => $this->layanan->id,
            'tanggal' => $tanggal, 'jam' => $jam, 'harga' => 30000, 'status' => $status,
        ]);
    }

    public function test_order_membuka_jadwal_terdekat_lebih_dulu(): void
    {
        // sekarang 23 Des 14.00
        $lewat  = $this->pesanan('2026-12-23', '10:00:00');
        $jauh   = $this->pesanan('2026-12-30', '10:00:00');
        $dekat  = $this->pesanan('2026-12-23', '18:00:00');
        $this->pesanan('2026-12-22', '10:00:00', 'selesai');
        $this->pesanan('2026-12-24', '10:00:00', milik: $this->pelangganLain());

        $this->actingAs($this->pelanggan)->get(route('booking.index'))->assertOk()
            ->assertViewHas('status', 'menunggu')
            ->assertViewHas('daftar', fn ($d) => $d->pluck('id')->all() === [$dekat->id, $jauh->id, $lewat->id])
            ->assertSee('Jadwalnya sudah lewat');
    }

    public function test_tab_order_menyaring_menurut_status(): void
    {
        $id = [];
        foreach (Booking::STATUS as $i => $status) {
            $id[$status] = $this->pesanan('2026-12-'.(24 + $i), '10:00:00', $status)->id;
        }

        $this->actingAs($this->pelanggan);
        foreach (Booking::STATUS as $status) {
            $this->get(route('booking.index', ['status' => $status]))->assertOk()
                ->assertViewHas('daftar', fn ($d) => $d->pluck('id')->all() === [$id[$status]]);
        }

        $this->get(route('booking.index', ['status' => 'semua']))
            ->assertViewHas('daftar', fn ($d) => $d->total() === 4);
        $this->get(route('booking.index', ['status' => 'ngawur']))->assertViewHas('status', 'menunggu');
    }

    // ---------------------------------------------------------- ulasan

    public function test_ulasan_hanya_bisa_ditulis_setelah_layanan_selesai(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();

        $this->actingAs($this->pelanggan)
            ->get(route('ulasan.create', $booking))
            ->assertForbidden();

        $booking->update(['status' => 'selesai']);

        $this->actingAs($this->pelanggan)
            ->get(route('ulasan.create', $booking))
            ->assertOk();
    }

    public function test_ulasan_tersimpan_dan_menaikkan_rata_rata_gerai(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();
        $booking->update(['status' => 'selesai']);

        $this->actingAs($this->pelanggan)
            ->post(route('ulasan.store', $booking), ['rating' => 5, 'komentar' => 'Rapi sekali.'])
            ->assertRedirect(route('booking.index'));

        $this->assertDatabaseHas('reviews', [
            'booking_id'    => $booking->id,
            'barbershop_id' => $this->gerai->id,
            'rating'        => 5,
        ]);

        $this->assertSame(
            5.0,
            Barbershop::aktif()->denganRingkasan()->find($this->gerai->id)->rata_rating
        );
    }

    public function test_satu_pesanan_hanya_bisa_diulas_sekali(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();
        $booking->update(['status' => 'selesai']);

        Review::create([
            'booking_id' => $booking->id, 'user_id' => $this->pelanggan->id,
            'barbershop_id' => $this->gerai->id, 'rating' => 4, 'tanggal' => today(),
        ]);

        $this->actingAs($this->pelanggan)
            ->post(route('ulasan.store', $booking), ['rating' => 1])
            ->assertRedirect(route('booking.index'));

        $this->assertSame(1, Review::withoutGlobalScope('tenant')->count());
    }

    public function test_rating_di_luar_rentang_ditolak(): void
    {
        $this->pesan();
        $booking = Booking::withoutGlobalScope('tenant')->first();
        $booking->update(['status' => 'selesai']);

        $this->actingAs($this->pelanggan)
            ->post(route('ulasan.store', $booking), ['rating' => 9])
            ->assertSessionHasErrors('rating');
    }
}
