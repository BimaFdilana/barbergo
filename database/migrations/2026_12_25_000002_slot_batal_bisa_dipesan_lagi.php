<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas unik lama ikut menghitung pesanan yang batal dan hangus, sehingga
     * slotnya tampil kosong tetapi pemesan berikutnya selalu ditolak. Kolom
     * bantu ini kosong untuk status itu, dan NULL tidak pernah bentrok.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // kunci asing barber_id selama ini menumpang pada indeks unik lama
            $table->index('barber_id');
            $table->unsignedBigInteger('kapster_terpakai')->nullable()
                ->virtualAs("case when status in ('menunggu', 'selesai') then barber_id end");
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique('bookings_slot_unique');
            $table->unique(['kapster_terpakai', 'tanggal', 'jam'], 'bookings_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique('bookings_slot_unique');
            $table->dropColumn('kapster_terpakai');
            $table->unique(['barber_id', 'tanggal', 'jam'], 'bookings_slot_unique');
        });
        Schema::table('bookings', fn (Blueprint $table) => $table->dropIndex(['barber_id']));
    }
};
