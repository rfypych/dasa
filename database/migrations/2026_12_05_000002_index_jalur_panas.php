<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks untuk jalur yang paling sering dibaca: rekap per kelompok,
 * peristiwa per tanggal, dan riwayat per entitas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keluarga', function (Blueprint $table) {
            $table->index(['dasawisma_id', 'status_data'], 'keluarga_dasawisma_status_index');
        });

        Schema::table('peristiwa', function (Blueprint $table) {
            $table->index('tanggal', 'peristiwa_tanggal_index');
        });

        Schema::table('riwayat', function (Blueprint $table) {
            $table->index(['entitas', 'entitas_id'], 'riwayat_entitas_index');
        });

        Schema::table('wilayah', function (Blueprint $table) {
            $table->index('tingkat', 'wilayah_tingkat_index');
        });
    }

    public function down(): void
    {
        Schema::table('keluarga', function (Blueprint $table) {
            $table->dropIndex('keluarga_dasawisma_status_index');
        });

        Schema::table('peristiwa', function (Blueprint $table) {
            $table->dropIndex('peristiwa_tanggal_index');
        });

        Schema::table('riwayat', function (Blueprint $table) {
            $table->dropIndex('riwayat_entitas_index');
        });

        Schema::table('wilayah', function (Blueprint $table) {
            $table->dropIndex('wilayah_tingkat_index');
        });
    }
};
