<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barbershops', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('nama');
            $table->text('alamat');
            // presisi 7 desimal ~ 1 cm, cukup untuk perhitungan Haversine
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 11, 7);
            $table->string('telp', 25)->nullable();
            $table->time('buka')->nullable();
            $table->time('tutup')->nullable();
            $table->string('logo')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            // mempercepat penyaringan bounding-box sebelum hitung Haversine
            $table->index(['lat', 'lng']);
            $table->index('aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barbershops');
    }
};
