<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menjaga keunikan data pokok yang selama ini hanya diperiksa di formulir.
 *
 * Nomor KK dan NIK boleh kosong, tetapi bila diisi tidak boleh dipakai dua
 * kali. Nama wilayah juga unik dalam satu induk pada jenjang yang sama,
 * sehingga dua RT tidak dapat bernama sama di RW yang sama.
 *
 * Migrasi berhenti dengan pesan yang jelas bila data lama sudah berisi
 * duplikat. Perbaiki datanya lebih dulu, lalu jalankan ulang migrasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        // String kosong diperlakukan sebagai "belum diisi" agar tidak dianggap
        // nomor yang sama berulang kali.
        DB::table('keluarga')->where('no_kk', '')->update(['no_kk' => null]);
        DB::table('anggota')->where('nik', '')->update(['nik' => null]);

        $this->pastikanTidakAdaDuplikat('keluarga', 'no_kk', 'Nomor KK');
        $this->pastikanTidakAdaDuplikat('anggota', 'nik', 'NIK');
        $this->pastikanTidakAdaDuplikatWilayah();

        Schema::table('keluarga', function (Blueprint $table) {
            $table->unique('no_kk', 'keluarga_no_kk_unique');
        });

        Schema::table('anggota', function (Blueprint $table) {
            $table->unique('nik', 'anggota_nik_unique');
        });

        Schema::table('wilayah', function (Blueprint $table) {
            $table->unique(['induk_id', 'tingkat', 'nama'], 'wilayah_induk_tingkat_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::table('keluarga', function (Blueprint $table) {
            $table->dropUnique('keluarga_no_kk_unique');
        });

        Schema::table('anggota', function (Blueprint $table) {
            $table->dropUnique('anggota_nik_unique');
        });

        Schema::table('wilayah', function (Blueprint $table) {
            $table->dropUnique('wilayah_induk_tingkat_nama_unique');
        });
    }

    private function pastikanTidakAdaDuplikat(string $tabel, string $kolom, string $label): void
    {
        $duplikat = DB::table($tabel)
            ->select($kolom)
            ->whereNotNull($kolom)
            ->groupBy($kolom)
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->pluck($kolom)
            ->all();

        if ($duplikat !== []) {
            throw new RuntimeException(
                $label . ' berikut dipakai lebih dari satu kali: ' . implode(', ', $duplikat)
                . '. Perbaiki data pada tabel ' . $tabel . ' sebelum menjalankan migrasi ini.'
            );
        }
    }

    private function pastikanTidakAdaDuplikatWilayah(): void
    {
        $duplikat = DB::table('wilayah')
            ->select(['induk_id', 'tingkat', 'nama'])
            ->groupBy(['induk_id', 'tingkat', 'nama'])
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($duplikat->isNotEmpty()) {
            $daftar = $duplikat
                ->map(fn ($baris) => ($baris->tingkat ?? '?') . ' ' . ($baris->nama ?? '?'))
                ->implode(', ');

            throw new RuntimeException(
                'Wilayah berikut tercatat lebih dari sekali dalam induk yang sama: ' . $daftar
                . '. Gabungkan atau hapus duplikatnya sebelum menjalankan migrasi ini.'
            );
        }
    }
};
