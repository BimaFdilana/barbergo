<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Halaman Booking di panel mitra: isi daftar, saringan, dan perubahan status. */
class KelolaBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private User $pelanggan;
    private Barbershop $gerai;
    private Barbershop $tetangga;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 14:00:00');

        $this->gerai     = $this->buatGerai('razor');
        $this->tetangga  = $this->buatGerai('mrcut');
        $this->pemilik   = User::create(['name' => 'Teguh Prasetya', 'email' => 'o@razor.test', 'password' => 'password',
            'role' => 'owner', 'barbershop_id' => $this->gerai->id]);
        $this->pelanggan = User::create(['name' => 'Ahmad Syahputra', 'email' => 'a@mail.test', 'password' => 'password',
            'role' => 'customer']);
    }

    private function buatGerai(string $slug): Barbershop
    {
        $gerai = Barbershop::create(['slug' => $slug, 'nama' => ucfirst($slug), 'alamat' => 'Bengkalis', 'lat' => 1.46,
            'lng' => 102.11, 'buka' => '09:00:00', 'tutup' => '21:00:00', 'logo' => 'assets/logo/logo-mark.svg', 'status' => 'aktif']);
        Service::create(['barbershop_id' => $gerai->id, 'slug' => 'potong', 'nama' => 'Potong Rambut', 'harga' => 30000,
            'durasi_menit' => 30, 'aktif' => true]);
        Barber::create(['barbershop_id' => $gerai->id, 'nama' => 'Dimas '.$slug, 'aktif' => true]);

        return $gerai;
    }

    private function pesan(string $kode, string $tanggal, string $jam, string $status = 'menunggu', ?Barbershop $gerai = null): Booking
    {
        $gerai ??= $this->gerai;

        return Booking::withoutGlobalScope('tenant')->create([
            'kode_tiket' => $kode, 'user_id' => $this->pelanggan->id, 'barbershop_id' => $gerai->id,
            'service_id' => Service::withoutGlobalScope('tenant')->where('barbershop_id', $gerai->id)->value('id'),
            'barber_id'  => Barber::withoutGlobalScope('tenant')->where('barbershop_id', $gerai->id)->value('id'),
            'tanggal' => $tanggal, 'jam' => $jam, 'harga' => 30000, 'status' => $status,
        ]);
    }

    private function ubah(Booking $b, string $status)
    {
        return $this->actingAs($this->pemilik)->from(route('admin.booking'))
            ->patch(route('admin.booking.status', $b), ['status' => $status]);
    }

    public function test_daftar_awal_berisi_yang_menunggu_milik_gerai_sendiri(): void
    {
        $this->pesan('BRG-TUNGGU', '2026-12-24', '10:00:00');
        $this->pesan('BRG-BERES1', '2026-12-20', '10:00:00', 'selesai');
        $this->pesan('BRG-ORANGL', '2026-12-24', '10:00:00', 'menunggu', $this->tetangga);

        $this->actingAs($this->pemilik)->get(route('admin.booking'))->assertOk()
            ->assertSee('BRG-TUNGGU')->assertDontSee('BRG-BERES1')->assertDontSee('BRG-ORANGL')
            ->assertDontSee('Dijadwalkan pada');

        $this->get(route('admin.booking', ['status' => 'semua']))
            ->assertSee('BRG-TUNGGU')->assertSee('BRG-BERES1')->assertDontSee('BRG-ORANGL');
    }

    public function test_saringan_kata_kunci_dan_tanggal(): void
    {
        $this->pesan('BRG-AAAAAA', '2026-12-24', '10:00:00');
        $this->pesan('BRG-BBBBBB', '2026-12-25', '10:00:00');

        $this->actingAs($this->pemilik)->get(route('admin.booking', ['cari' => 'aaaa']))
            ->assertSee('BRG-AAAAAA')->assertDontSee('BRG-BBBBBB');
        $this->get(route('admin.booking', ['cari' => 'syahputra']))->assertSee('BRG-AAAAAA')->assertSee('BRG-BBBBBB');
        // % di kotak pencarian adalah huruf biasa, bukan "cocokkan semuanya"
        $this->get(route('admin.booking', ['cari' => '%']))->assertDontSee('BRG-AAAAAA');
        $this->get(route('admin.booking', ['tanggal' => '2026-12-25']))
            ->assertDontSee('BRG-AAAAAA')->assertSee('BRG-BBBBBB');
    }

    public function test_menandai_selesai_mencatat_pemasukan_sekali(): void
    {
        $b = $this->pesan('BRG-HARIIN', '2026-12-23', '13:00:00');

        $this->ubah($b, 'selesai')->assertSessionHas('sukses');
        $this->ubah($b, 'selesai')->assertSessionHas('gagal');

        $this->assertSame('selesai', $b->fresh()->status);
        $this->assertSame(1, Transaction::withoutGlobalScope('tenant')->where('booking_id', $b->id)->count());
    }

    public function test_jadwal_besok_belum_bisa_selesai_atau_hangus(): void
    {
        $b = $this->pesan('BRG-BESOK1', '2026-12-24', '10:00:00');

        $this->ubah($b, 'selesai')->assertSessionHas('gagal');
        $this->ubah($b, 'hangus')->assertSessionHas('gagal');
        $this->assertSame('menunggu', $b->fresh()->status);

        $this->ubah($b, 'batal')->assertSessionHas('sukses');
        $this->assertSame('batal', $b->fresh()->status);
        $this->assertSame(0, Transaction::withoutGlobalScope('tenant')->count());
    }

    public function test_pelanggan_yang_tidak_datang_ditandai_hangus(): void
    {
        $b = $this->pesan('BRG-ALPAAA', '2026-12-23', '10:00:00');

        $this->ubah($b, 'hangus')->assertSessionHas('sukses');
        $this->assertSame('hangus', $b->fresh()->status);
    }

    public function test_booking_gerai_lain_tidak_bisa_diubah(): void
    {
        $b = $this->pesan('BRG-ORANGL', '2026-12-24', '10:00:00', 'menunggu', $this->tetangga);

        $this->ubah($b, 'batal')->assertNotFound();
        $this->assertSame('menunggu', Booking::withoutGlobalScope('tenant')->find($b->id)->status);
    }

    public function test_status_di_luar_daftar_ditolak(): void
    {
        $b = $this->pesan('BRG-ANEHHH', '2026-12-24', '10:00:00');

        $this->ubah($b, 'menunggu')->assertSessionHasErrors('status');
    }

    /** Batas unik dulu ikut menghitung pesanan batal, jadi slotnya terkunci selamanya. */
    public function test_slot_yang_batal_bisa_dipesan_lagi_tapi_tidak_ganda(): void
    {
        $this->pesan('BRG-BATAL1', '2026-12-24', '10:00:00', 'batal');
        $this->pesan('BRG-HANGUS', '2026-12-24', '10:00:00', 'hangus');
        $this->pesan('BRG-BARU01', '2026-12-24', '10:00:00');

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $this->pesan('BRG-GANDA1', '2026-12-24', '10:00:00');
    }

    public function test_avatar_memakai_inisial_bukan_nama_lengkap(): void
    {
        $url = avatar_url(null, 'Ahmad Syahputra');

        $this->assertStringStartsWith('https://ui-avatars.com/api/?name=A+S&', $url);
        $this->assertStringNotContainsString('Syahputra', $url);
        $this->assertSame(asset('storage/kapster/a.webp'), avatar_url('storage/kapster/a.webp', 'Ahmad'));
    }
}
