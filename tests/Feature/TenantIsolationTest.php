<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Membuktikan isolasi data antar-tenant: owner satu gerai tidak boleh
 * melihat layanan, booking, maupun keuangan gerai lain.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $geraiA;
    private Barbershop $geraiB;
    private User $ownerA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->geraiA = Barbershop::create([
            'slug' => 'gerai-a', 'nama' => 'Gerai A', 'alamat' => '-',
            'lat' => 1.47, 'lng' => 102.11,
        ]);
        $this->geraiB = Barbershop::create([
            'slug' => 'gerai-b', 'nama' => 'Gerai B', 'alamat' => '-',
            'lat' => 1.48, 'lng' => 102.12,
        ]);

        $this->ownerA = User::create([
            'name' => 'Owner A', 'email' => 'a@test.id', 'password' => 'rahasia123',
            'role' => User::ROLE_OWNER, 'barbershop_id' => $this->geraiA->id,
        ]);

        foreach ([$this->geraiA, $this->geraiB] as $i => $gerai) {
            $service = Service::create([
                'barbershop_id' => $gerai->id, 'slug' => 'potong',
                'nama' => 'Potong', 'harga' => 25000, 'durasi_menit' => 30,
            ]);
            $barber = Barber::create([
                'barbershop_id' => $gerai->id, 'nama' => 'Kapster '.$i,
            ]);
            $pelanggan = User::create([
                'name' => 'Pelanggan '.$i, 'email' => "p{$i}@test.id",
                'password' => 'rahasia123', 'role' => User::ROLE_CUSTOMER,
            ]);
            Booking::create([
                'kode_tiket' => 'BRG-TES'.$i, 'user_id' => $pelanggan->id,
                'barbershop_id' => $gerai->id, 'service_id' => $service->id,
                'barber_id' => $barber->id, 'tanggal' => '2026-12-23',
                'jam' => '10:00', 'harga' => 25000, 'status' => 'selesai',
            ]);
            Transaction::create([
                'barbershop_id' => $gerai->id, 'jenis' => 'pemasukan',
                'kategori' => 'Layanan', 'deskripsi' => 'Potong',
                'nominal' => 25000, 'tanggal' => '2026-12-23',
            ]);
        }
    }

    public function test_tanpa_login_seluruh_data_terlihat(): void
    {
        $this->assertSame(2, Service::count());
        $this->assertSame(2, Booking::count());
        $this->assertSame(2, Transaction::count());
    }

    public function test_owner_hanya_melihat_data_geraninya_sendiri(): void
    {
        $this->actingAs($this->ownerA);

        $this->assertSame(1, Service::count());
        $this->assertSame(1, Booking::count());
        $this->assertSame(1, Transaction::count());
        $this->assertSame(1, Barber::count());

        $this->assertSame(
            $this->geraiA->id,
            Booking::first()->barbershop_id
        );
    }

    public function test_owner_tidak_bisa_mengambil_data_gerai_lain_lewat_id(): void
    {
        $this->actingAs($this->ownerA);

        $punyaB = Booking::withoutGlobalScope('tenant')
            ->where('barbershop_id', $this->geraiB->id)->first();

        // meski ID-nya ditebak, query bertenant tetap tidak mengembalikannya
        $this->assertNull(Booking::find($punyaB->id));
    }

    public function test_data_baru_milik_owner_otomatis_masuk_geraninya(): void
    {
        $this->actingAs($this->ownerA);

        $baru = Service::create([
            'slug' => 'creambath', 'nama' => 'Creambath',
            'harga' => 60000, 'durasi_menit' => 45,
        ]);

        $this->assertSame($this->geraiA->id, $baru->barbershop_id);
    }

    public function test_pelanggan_tetap_bisa_melihat_seluruh_gerai(): void
    {
        $pelanggan = User::where('role', User::ROLE_CUSTOMER)->first();
        $this->actingAs($pelanggan);

        $this->assertSame(2, Service::count());
        $this->assertSame(2, Barbershop::count());
    }
}
