<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hari libur dan tutup sementara, di luar jadwal mingguan biasa.
 *
 * Disimpan sebagai rentang tanggal supaya libur Lebaran seminggu cukup satu
 * baris, bukan tujuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            $table->date('mulai');
            $table->date('selesai');
            $table->string('keterangan');
            $table->timestamps();

            // pencarian "apakah tanggal ini libur" selalu lewat dua kolom ini
            $table->index(['barbershop_id', 'mulai', 'selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
