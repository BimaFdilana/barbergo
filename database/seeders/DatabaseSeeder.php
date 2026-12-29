<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // BarberGoSeeder mengosongkan tabel, jadi harus berjalan lebih dulu
        $this->call([BarberGoSeeder::class, SuperAdminSeeder::class]);
    }
}
