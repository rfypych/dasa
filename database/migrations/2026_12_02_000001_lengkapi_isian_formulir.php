<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Melengkapi isian formulir yang sebelumnya belum tertampung:
 * - jumlah KK dalam satu rumah (sheet Data Keluarga butir 1),
 * - jenis usaha UP2K (sheet Data Keluarga butir 9),
 * - berkebutuhan khusus/disabilitas per anggota (kolom J Catatan Keluarga
 *   dan kolom rekap BERKEBUTUHAN KHUSUS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keluarga', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_kk')->default(1)->after('nama_kepala');
            $table->string('jenis_usaha_up2k')->nullable()->after('ikut_up2k');
        });

        Schema::table('anggota', function (Blueprint $table) {
            $table->boolean('berkebutuhan_khusus')->default(false)->after('pekerjaan');
        });
    }

    public function down(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->dropColumn('berkebutuhan_khusus');
        });

        Schema::table('keluarga', function (Blueprint $table) {
            $table->dropColumn(['jumlah_kk', 'jenis_usaha_up2k']);
        });
    }
};
