<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal kerja per kapster dan kuota tamu per jam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barbers', function (Blueprint $table) {
            // daftar nama hari; null berarti kapster bekerja setiap hari buka
            $table->json('hari_kerja')->nullable()->after('aktif');
        });

        Schema::table('barbershops', function (Blueprint $table) {
            // batas tamu per jam; null berarti mengikuti jumlah kapster aktif
            $table->unsignedTinyInteger('kuota_slot')->nullable()->after('tutup');
        });
    }

    public function down(): void
    {
        Schema::table('barbers', fn (Blueprint $table) => $table->dropColumn('hari_kerja'));
        Schema::table('barbershops', fn (Blueprint $table) => $table->dropColumn('kuota_slot'));
    }
};
