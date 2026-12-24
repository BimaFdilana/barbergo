<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Status verifikasi gerai, menggantikan kolom `aktif`.
 *
 * Sebelumnya "gerai ini tayang atau tidak" hanya boolean, jadi tidak ada
 * bedanya antara gerai baru yang belum diperiksa, gerai yang ditolak, dan
 * gerai yang dibekukan karena bermasalah. Tiga keadaan itu butuh penanganan
 * berbeda, dan satu kolom status mencegah dua sumber kebenaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barbershops', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'aktif', 'ditolak', 'nonaktif'])
                ->default('menunggu')->after('deskripsi');
            $table->string('catatan_admin')->nullable()->after('status');
            $table->timestamp('diverifikasi_pada')->nullable()->after('catatan_admin');
        });

        // gerai yang sudah ada dianggap sudah lolos verifikasi
        DB::table('barbershops')->update([
            'status'            => DB::raw("CASE WHEN aktif = 1 THEN 'aktif' ELSE 'nonaktif' END"),
            'diverifikasi_pada' => DB::raw('created_at'),
        ]);

        Schema::table('barbershops', function (Blueprint $table) {
            $table->dropIndex(['aktif']);
            $table->dropColumn('aktif');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('barbershops', function (Blueprint $table) {
            $table->boolean('aktif')->default(true)->after('deskripsi');
        });

        DB::table('barbershops')->update([
            'aktif' => DB::raw("CASE WHEN status = 'aktif' THEN 1 ELSE 0 END"),
        ]);

        Schema::table('barbershops', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'catatan_admin', 'diverifikasi_pada']);
            $table->index('aktif');
        });
    }
};
