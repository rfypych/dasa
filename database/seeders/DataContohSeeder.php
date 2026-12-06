<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\HatinyaPkk;
use App\Models\IndustriRumahTangga;
use App\Models\KegiatanAnggota;
use App\Models\Keluarga;
use App\Models\Peristiwa;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk latihan dan uji penerimaan.
 *
 * Dijalankan terpisah dari DatabaseSeeder dengan perintah
 * php artisan db:seed --class=DataContohSeeder
 * Data contoh masuk ke kelompok Dasawisma pertama yang ditemukan dan
 * dapat diarsipkan dari halaman Arsip sesudah latihan selesai, karena
 * tidak ada data yang dihapus permanen dari antarmuka.
 */
class DataContohSeeder extends Seeder
{
    public function run(): void
    {
        $dasawisma = Wilayah::where('tingkat', 'DASAWISMA')->orderBy('id')->first();
        if (! $dasawisma) {
            $this->command?->warn('Belum ada kelompok Dasawisma. Jalankan DatabaseSeeder terlebih dahulu.');
            return;
        }

        // Keluarga 1: lengkap dengan balita yang aktif ke Posyandu.
        $k1 = Keluarga::create([
            'dasawisma_id' => $dasawisma->id, 'no_kk' => '3521090000001001',
            'nama_kepala' => 'Contoh Slamet Riyadi', 'alamat' => 'Rumah contoh nomor 1',
            'status_data' => 'TERDATA', 'makanan_pokok' => 'Beras',
            'punya_jamban' => true, 'jenis_jamban' => 'Leher Angsa dengan Septic Tank', 'jumlah_jamban' => 1,
            'sumber_air' => 'Sumur Bor', 'tempat_sampah' => true, 'saluran_air_limbah' => true,
            'kriteria_rumah' => 'Sehat', 'ikut_up2k' => true, 'usaha_kesehatan_lingkungan' => true,
        ]);
        Anggota::create([
            'keluarga_id' => $k1->id, 'urutan' => 0, 'nama' => 'Contoh Slamet Riyadi',
            'nik' => '3521090000001002', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Ngawi',
            'tanggal_lahir' => '1982-04-12', 'status_perkawinan' => 'Kawin',
            'status_dalam_keluarga' => 'Kepala Keluarga', 'agama' => 'Islam',
            'pendidikan' => 'SMA', 'pekerjaan' => 'Wiraswasta',
        ]);
        $ibu1 = Anggota::create([
            'keluarga_id' => $k1->id, 'urutan' => 1, 'nama' => 'Contoh Dewi Lestari',
            'nik' => '3521090000001003', 'jenis_kelamin' => 'P', 'tempat_lahir' => 'Ngawi',
            'tanggal_lahir' => '1986-08-25', 'status_perkawinan' => 'Kawin',
            'status_dalam_keluarga' => 'Istri', 'agama' => 'Islam',
            'pendidikan' => 'SMA', 'pekerjaan' => 'Ibu Rumah Tangga',
            'akseptor_kb' => true, 'jenis_kb' => 'Pil', 'punya_tabungan' => true,
        ]);
        $balita = Anggota::create([
            'keluarga_id' => $k1->id, 'urutan' => 2, 'nama' => 'Contoh Putra Riyadi',
            'jenis_kelamin' => 'L', 'tempat_lahir' => 'Ngawi',
            'tanggal_lahir' => '2023-02-14', 'status_dalam_keluarga' => 'Anak',
            'pendidikan' => 'Belum Sekolah', 'ikut_posyandu' => true,
            'frekuensi_posyandu' => 'Rutin setiap bulan', 'ikut_paud' => true,
        ]);
        KegiatanAnggota::create(['anggota_id' => $ibu1->id, 'kegiatan' => 'Arisan', 'ikut' => true]);
        KegiatanAnggota::create(['anggota_id' => $ibu1->id, 'kegiatan' => 'Penghayatan dan Pengamalan Pancasila', 'ikut' => true]);
        HatinyaPkk::create(['keluarga_id' => $k1->id, 'kategori' => 'Tanaman Sayur', 'komoditi' => 'Cabai dan tomat', 'jumlah' => '20 polybag']);

        // Keluarga 2: ibu sedang hamil, untuk latihan Bagian H.
        $k2 = Keluarga::create([
            'dasawisma_id' => $dasawisma->id, 'no_kk' => '3521090000002001',
            'nama_kepala' => 'Contoh Budi Hartono', 'alamat' => 'Rumah contoh nomor 2',
            'status_data' => 'TERDATA', 'makanan_pokok' => 'Beras',
            'punya_jamban' => true, 'jenis_jamban' => 'Leher Angsa dengan Septic Tank', 'jumlah_jamban' => 1,
            'sumber_air' => 'PDAM', 'tempat_sampah' => true, 'saluran_air_limbah' => false,
            'kriteria_rumah' => 'Sehat',
        ]);
        Anggota::create([
            'keluarga_id' => $k2->id, 'urutan' => 0, 'nama' => 'Contoh Budi Hartono',
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '1991-01-30',
            'status_perkawinan' => 'Kawin', 'status_dalam_keluarga' => 'Kepala Keluarga',
            'agama' => 'Islam', 'pendidikan' => 'SMP', 'pekerjaan' => 'Buruh',
        ]);
        $ibu2 = Anggota::create([
            'keluarga_id' => $k2->id, 'urutan' => 1, 'nama' => 'Contoh Ani Hartini',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1994-11-05',
            'status_perkawinan' => 'Kawin', 'status_dalam_keluarga' => 'Istri',
            'agama' => 'Islam', 'pendidikan' => 'SMA', 'pekerjaan' => 'Ibu Rumah Tangga',
            'ikut_posyandu' => true, 'frekuensi_posyandu' => 'Rutin setiap bulan',
        ]);
        Peristiwa::create([
            'keluarga_id' => $k2->id, 'anggota_id' => $ibu2->id,
            'jenis' => 'HAMIL', 'tanggal' => now()->subMonths(3)->toDateString(),
            'keterangan' => 'Data contoh, kehamilan dicatat tiga bulan yang lalu.',
        ]);

        // Keluarga 3: lansia dengan industri rumah tangga.
        $k3 = Keluarga::create([
            'dasawisma_id' => $dasawisma->id, 'no_kk' => '3521090000003001',
            'nama_kepala' => 'Contoh Mbah Karso', 'alamat' => 'Rumah contoh nomor 3',
            'status_data' => 'TERDATA', 'makanan_pokok' => 'Lainnya',
            'punya_jamban' => true, 'jenis_jamban' => 'Cemplung', 'jumlah_jamban' => 1,
            'sumber_air' => 'Sumur Gali', 'tempat_sampah' => false, 'saluran_air_limbah' => false,
            'kriteria_rumah' => 'Kurang Sehat',
        ]);
        Anggota::create([
            'keluarga_id' => $k3->id, 'urutan' => 0, 'nama' => 'Contoh Mbah Karso',
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '1955-07-19',
            'status_perkawinan' => 'Kawin', 'status_dalam_keluarga' => 'Kepala Keluarga',
            'agama' => 'Islam', 'pendidikan' => 'SD', 'pekerjaan' => 'Petani',
        ]);
        Anggota::create([
            'keluarga_id' => $k3->id, 'urutan' => 1, 'nama' => 'Contoh Mbah Karni',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1958-09-02',
            'status_perkawinan' => 'Kawin', 'status_dalam_keluarga' => 'Istri',
            'agama' => 'Islam', 'pendidikan' => 'SD', 'pekerjaan' => 'Ibu Rumah Tangga',
        ]);
        IndustriRumahTangga::create(['keluarga_id' => $k3->id, 'kategori' => 'Makanan', 'komoditi' => 'Keripik singkong', 'jumlah' => '10 kg per minggu']);

        $this->command?->info('Data contoh selesai dimasukkan ke ' . $dasawisma->namaLengkap() . '.');
    }
}
