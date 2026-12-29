<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_akun_super_admin_yang_bisa_masuk(): void
    {
        config(['app.sandi_demo' => null]);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(['admin@barbergo.test', 'developer@barbergo.test'],
            User::role('superadmin')->orderBy('email')->pluck('email')->all());

        $this->post(route('masuk'), ['email' => 'developer@barbergo.test', 'password' => 'password'])
            ->assertRedirect(route('super.dashboard'));
    }

    public function test_dijalankan_ulang_tidak_menggandakan_atau_mengubah_akun(): void
    {
        $admin = User::create(['name' => 'Admin Lama', 'email' => 'admin@barbergo.test', 'password' => 'sandi-sendiri', 'role' => 'superadmin']);
        $lain  = User::create(['name' => 'Pelanggan', 'email' => 'developer@barbergo.test', 'password' => 'rahasia', 'role' => 'customer']);

        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame('Admin Lama', $admin->fresh()->name);
        $this->assertTrue(Hash::check('sandi-sendiri', $admin->fresh()->password));
        $this->assertTrue($lain->fresh()->isCustomer());
    }

    public function test_sandi_bawaan_ditolak_di_server(): void
    {
        config(['app.sandi_demo' => 'password']);
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        (new SuperAdminSeeder)->run();
    }
}
