<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            // kode yang ditunjukkan pelanggan di gerai, format BRG-XXXXXX
            $table->string('kode_tiket', 16)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('barber_id')->nullable()->constrained()->nullOnDelete();
            $table->date('tanggal');
            $table->time('jam');
            // harga disalin saat booking supaya riwayat tidak berubah bila tarif naik
            $table->unsignedInteger('harga');
            $table->enum('status', ['menunggu', 'selesai', 'batal', 'hangus'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('dikonfirmasi_pada')->nullable();
            $table->timestamps();

            $table->index(['barbershop_id', 'tanggal']);
            $table->index(['barbershop_id', 'status']);
            $table->index(['user_id', 'tanggal']);
            // mencegah satu kapster dipesan dua kali di jam yang sama
            $table->unique(['barber_id', 'tanggal', 'jam'], 'bookings_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
