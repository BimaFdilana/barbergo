<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $gerai;
    private Service $service;
    private Barber $barber;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerai = Barbershop::create([
            'slug' => 'gerai', 'nama' => 'Gerai', 'alamat' => '-',
            'lat' => 1.47, 'lng' => 102.11,
        ]);
        $this->service = Service::create([
            'barbershop_id' => $this->gerai->id, 'slug' => 'potong',
            'nama' => 'Potong Rambut', 'harga' => 30000, 'durasi_menit' => 30,
        ]);
        $this->barber = Barber::create([
            'barbershop_id' => $this->gerai->id, 'nama' => 'Kapster Satu',
        ]);
        $this->pelanggan = User::create([
            'name' => 'Pelanggan', 'email' => 'p@test.id',
            'password' => 'rahasia123', 'role' => User::ROLE_CUSTOMER,
        ]);
    }

    private function buatBooking(string $jam = '10:00', string $kode = 'BRG-AAA111'): Booking
    {
        return Booking::create([
            'kode_tiket' => $kode, 'user_id' => $this->pelanggan->id,
            'barbershop_id' => $this->gerai->id, 'service_id' => $this->service->id,
            'barber_id' => $this->barber->id, 'tanggal' => '2026-12-24',
            'jam' => $jam, 'harga' => $this->service->harga, 'status' => 'menunggu',
        ]);
    }

    public function test_kode_tiket_selalu_unik_dan_berformat_benar(): void
    {
        $kode = collect(range(1, 50))->map(fn () => Booking::buatKodeTiket());

        $this->assertCount(50, $kode->unique());
        $kode->each(fn ($k) => $this->assertMatchesRegularExpression('/^BRG-[A-Z0-9]{6}$/', $k));
    }

    public function test_kapster_tidak_bisa_dipesan_dua_kali_di_jam_sama(): void
    {
        $this->buatBooking('10:00', 'BRG-AAA111');

        $this->expectException(QueryException::class);
        $this->buatBooking('10:00', 'BRG-BBB222');
    }

    public function test_menandai_selesai_mencatat_pemasukan_otomatis(): void
    {
        $booking = $this->buatBooking();

        $this->assertSame(0, Transaction::count());

        $booking->tandaiSelesai();

        $this->assertSame('selesai', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->dikonfirmasi_pada);

        $trx = Transaction::first();
        $this->assertSame('pemasukan', $trx->jenis);
        $this->assertSame(30000, $trx->nominal);
        $this->assertSame($booking->id, $trx->booking_id);
        $this->assertTrue($trx->otomatis);
    }

    public function test_menandai_selesai_dua_kali_tidak_menggandakan_pemasukan(): void
    {
        $booking = $this->buatBooking();

        $booking->tandaiSelesai();
        $booking->tandaiSelesai();

        $this->assertSame(1, Transaction::count());
    }

    public function test_kapster_dilaporkan_tidak_tersedia_setelah_dipesan(): void
    {
        $this->assertTrue($this->barber->tersediaPada('2026-12-24', '10:00'));

        $this->buatBooking('10:00');

        $this->assertFalse($this->barber->fresh()->tersediaPada('2026-12-24', '10:00'));
        $this->assertTrue($this->barber->fresh()->tersediaPada('2026-12-24', '11:00'));
    }
}
