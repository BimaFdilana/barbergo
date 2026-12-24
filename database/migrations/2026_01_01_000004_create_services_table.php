<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->unsignedSmallInteger('durasi_menit')->default(30);
            $table->string('foto')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['barbershop_id', 'slug']);
            $table->index(['barbershop_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
