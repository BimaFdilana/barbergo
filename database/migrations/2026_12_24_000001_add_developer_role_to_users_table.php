<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'developer', 'owner', 'customer'])
                  ->default('customer')->change();
        });
    }

    public function down(): void
    {
        // enum tidak bisa disempitkan selama masih ada baris yang memakainya
        DB::table('users')->where('role', 'developer')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'owner', 'customer'])
                  ->default('customer')->change();
        });
    }
};
