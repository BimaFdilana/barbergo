<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Akun super admin, termasuk akun developer yang perannya sudah digabung.
 *
 * Aman dijalankan kapan saja di database yang sudah berisi:
 *
 *     php artisan db:seed --class=SuperAdminSeeder
 *
 * Hanya menambah akun yang belum ada. Akun lain, booking, dan keuangan tidak
 * disentuh, dan kata sandi akun yang sudah ada tidak diganti.
 */
class SuperAdminSeeder extends Seeder
{
    private const AKUN = [
        'admin@barbergo.test'     => 'Super Admin',
        'developer@barbergo.test' => 'Developer BarberGo',
    ];

    public function run(): void
    {
        $sandi = self::sandiDemo();

        foreach (self::AKUN as $email => $nama) {
            $ada = User::where('email', $email)->first();

            if (! $ada) {
                User::forceCreate([
                    'name'              => $nama,
                    'email'             => $email,
                    'email_verified_at' => now(),
                    'password'          => $sandi,
                    'role'              => User::ROLE_SUPERADMIN,
                ]);
            }

            // email yang terlanjur dipakai peran lain tidak dinaikkan diam-diam
            $this->command?->getOutput()->writeln(match (true) {
                ! $ada                => "  <fg=green>✓</> {$email} dibuat",
                $ada->isSuperadmin()  => "  <fg=yellow>-</> {$email} sudah ada, tidak diubah",
                default               => "  <fg=red>!</> {$email} sudah dipakai akun {$ada->role}, dilewati",
            });
        }
    }

    /** Kata sandi akun contoh. Bawaannya umum diketahui, jadi ditolak di server. */
    public static function sandiDemo(): string
    {
        $sandi = config('app.sandi_demo');

        if (app()->isProduction() && (blank($sandi) || $sandi === 'password')) {
            throw new RuntimeException('Isi SANDI_DEMO di .env dengan sandi yang kuat sebelum mengisi data demo.');
        }

        return $sandi ?: 'password';
    }
}
