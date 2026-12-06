<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tiga kolom "Kegiatan PKK yang diikuti" pada sheet Catatan Keluarga
 * (Pangan, Sandang, Perencanaan Sehat) belum punya isian padanannya.
 * Kolom lain pada blok yang sama sudah diturunkan dari data yang ada:
 * Penghayatan dan Gotong Royong dari Kegiatan Warga, Pendidikan dari
 * kelompok belajar, Berkoperasi dari kegiatan koperasi, dan Kesehatan dari
 * Posyandu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->boolean('ikut_pangan')->nullable()->after('ikut_koperasi');
            $table->boolean('ikut_sandang')->nullable()->after('ikut_pangan');
            $table->boolean('ikut_perencanaan_sehat')->nullable()->after('ikut_sandang');
        });
    }

    public function down(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->dropColumn(['ikut_pangan', 'ikut_sandang', 'ikut_perencanaan_sehat']);
        });
    }
};
