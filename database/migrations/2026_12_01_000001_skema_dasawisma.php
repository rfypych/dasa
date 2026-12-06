<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penyesuaian tabel pengguna bawaan Laravel: login memakai nama pengguna,
        // bukan email, sesuai standar ramah lanjut usia pada Bagian 16 spesifikasi.
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('id');
            $table->string('email')->nullable()->change();
            $table->string('peran', 20)->default('KADER')->after('password');
            $table->unsignedBigInteger('dasawisma_id')->nullable()->after('peran');
        });

        Schema::create('wilayah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('induk_id')->nullable()->constrained('wilayah')->cascadeOnDelete();
            $table->string('tingkat', 20); // DESA, DUSUN, RW, RT, DASAWISMA
            $table->string('nama');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('dasawisma_id')->references('id')->on('wilayah')->nullOnDelete();
        });

        Schema::create('keluarga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dasawisma_id')->constrained('wilayah')->cascadeOnDelete();
            $table->string('no_kk', 16)->nullable();
            $table->string('nama_kepala');
            $table->string('alamat')->nullable();
            $table->string('status_data', 20)->default('TERDATA'); // KERANGKA, TERDATA, ARSIP
            // Kondisi rumah dan kegiatan keluarga (sumber: sheet Data Keluarga)
            $table->string('makanan_pokok')->nullable();
            $table->boolean('punya_jamban')->nullable();
            $table->string('jenis_jamban')->nullable();
            $table->unsignedSmallInteger('jumlah_jamban')->nullable();
            $table->string('sumber_air')->nullable();
            $table->boolean('tempat_sampah')->nullable();
            $table->boolean('saluran_air_limbah')->nullable();
            $table->string('kriteria_rumah')->nullable();
            $table->boolean('ikut_up2k')->nullable();
            $table->boolean('usaha_kesehatan_lingkungan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keluarga_id')->constrained('keluarga')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            // Dua puluh butir sheet Data Warga
            $table->string('no_registrasi')->nullable();
            $table->string('nik', 16)->nullable();
            $table->string('nama');
            $table->string('jabatan_pkk')->nullable();
            $table->string('jenis_kelamin', 1); // L atau P
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('status_perkawinan')->nullable();
            $table->string('status_dalam_keluarga')->nullable();
            $table->string('agama')->nullable();
            $table->string('alamat')->nullable();
            $table->string('pendidikan')->nullable();
            $table->string('pekerjaan')->nullable();
            $table->boolean('akseptor_kb')->nullable();
            $table->string('jenis_kb')->nullable();
            $table->boolean('ikut_posyandu')->nullable();
            $table->string('frekuensi_posyandu')->nullable();
            $table->boolean('ikut_bkb')->nullable();
            $table->boolean('punya_tabungan')->nullable();
            $table->boolean('ikut_kelompok_belajar')->nullable();
            $table->string('jenis_kelompok_belajar')->nullable();
            $table->boolean('ikut_paud')->nullable();
            $table->boolean('ikut_koperasi')->nullable();
            $table->string('jenis_koperasi')->nullable();
            $table->timestamps();
        });

        Schema::create('kegiatan_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_id')->constrained('anggota')->cascadeOnDelete();
            $table->string('kegiatan');
            $table->boolean('ikut')->default(false);
            $table->string('keterangan')->nullable(); // kolom Keterangan pada sheet Kegiatan Warga
            $table->unique(['anggota_id', 'kegiatan']);
        });

        Schema::create('hatinya_pkk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keluarga_id')->constrained('keluarga')->cascadeOnDelete();
            $table->string('kategori');
            $table->string('komoditi');
            $table->string('jumlah')->nullable();
            $table->timestamps();
        });

        Schema::create('industri_rumah_tangga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keluarga_id')->constrained('keluarga')->cascadeOnDelete();
            $table->string('kategori');
            $table->string('komoditi');
            $table->string('jumlah')->nullable();
            $table->timestamps();
        });

        Schema::create('peristiwa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keluarga_id')->constrained('keluarga')->cascadeOnDelete();
            $table->foreignId('anggota_id')->nullable()->constrained('anggota')->nullOnDelete();
            // HAMIL, MELAHIRKAN, KELAHIRAN, NIFAS_SELESAI, MENYUSUI_SELESAI, KEHAMILAN_SELESAI, KEMATIAN
            $table->string('jenis', 30);
            $table->date('tanggal');
            // Catatan kelahiran (sumber: kolom Rekap Bumil)
            $table->string('nama_bayi')->nullable();
            $table->string('jenis_kelamin_bayi', 1)->nullable();
            $table->boolean('akte_kelahiran')->nullable();
            // Catatan kematian (sumber: kolom Rekap Bumil)
            $table->string('nama_meninggal')->nullable();
            $table->string('status_meninggal', 20)->nullable(); // IBU, BAYI, BALITA
            $table->string('jenis_kelamin_meninggal', 1)->nullable();
            $table->string('sebab_meninggal')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('terkunci')->default(false);
            $table->timestamps();
        });

        Schema::create('riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi');
            $table->string('entitas')->nullable();
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('draf_formulir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('keluarga_id')->nullable()->constrained('keluarga')->cascadeOnDelete();
            $table->longText('isi');
            $table->timestamps();
            $table->unique(['pengguna_id', 'keluarga_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draf_formulir');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('riwayat');
        Schema::dropIfExists('periode');
        Schema::dropIfExists('peristiwa');
        Schema::dropIfExists('industri_rumah_tangga');
        Schema::dropIfExists('hatinya_pkk');
        Schema::dropIfExists('kegiatan_anggota');
        Schema::dropIfExists('anggota');
        Schema::dropIfExists('keluarga');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['dasawisma_id']);
        });
        Schema::dropIfExists('wilayah');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'peran', 'dasawisma_id']);
        });
    }
};
