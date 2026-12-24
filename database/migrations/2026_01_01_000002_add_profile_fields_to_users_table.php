<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'owner', 'customer'])
                  ->default('customer')->after('email');
            $table->string('telp', 25)->nullable()->after('role');
            // diisi hanya untuk role owner: menentukan tenant mana yang dikelola
            $table->foreignId('barbershop_id')->nullable()->after('telp')
                  ->constrained('barbershops')->nullOnDelete();
            $table->string('avatar')->nullable()->after('barbershop_id');

            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['barbershop_id']);
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'telp', 'barbershop_id', 'avatar']);
        });
    }
};
