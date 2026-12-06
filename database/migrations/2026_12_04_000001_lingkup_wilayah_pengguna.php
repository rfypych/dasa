<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lingkup wilayah untuk peran Pengurus PKK.
 *
 * Kader tetap memakai dasawisma_id karena tugasnya hanya satu kelompok.
 * Pengurus dapat diberi satu RT, RW, atau Dusun; bila kolom ini kosong,
 * pengurus berlaku untuk seluruh desa seperti sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('wilayah_id')->nullable()->after('dasawisma_id');
            $table->index('wilayah_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['wilayah_id']);
            $table->dropColumn('wilayah_id');
        });
    }
};
