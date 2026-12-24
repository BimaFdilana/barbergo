<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Avatar ilustrasi bawaan dibagikan acak, jadi orang yang berbeda berwajah
     * sama. Dikosongkan supaya memakai inisial nama; foto unggahan tidak disentuh.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('avatar', 'like', 'assets/avatars/%')
            ->orWhere('avatar', 'assets/logo/logo-mark.svg')
            ->update(['avatar' => null]);

        DB::table('barbers')->where('foto', 'like', 'assets/avatars/%')->update(['foto' => null]);
    }

    public function down(): void
    {
        // pembagian acaknya tidak tercatat, jadi tidak bisa dikembalikan
    }
};
