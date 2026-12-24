<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            $table->enum('jenis', ['pemasukan', 'pengeluaran']);
            $table->string('kategori', 60);
            $table->string('deskripsi');
            $table->unsignedInteger('nominal');
            $table->date('tanggal');
            // terisi bila transaksi dibuat otomatis dari booking yang selesai
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('otomatis')->default(false);
            $table->timestamps();

            $table->index(['barbershop_id', 'tanggal']);
            $table->index(['barbershop_id', 'jenis', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
