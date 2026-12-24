<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->string('spesialisasi')->nullable();
            $table->string('telp', 25)->nullable();
            $table->string('foto')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['barbershop_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barbers');
    }
};
