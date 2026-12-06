<?php

namespace App\Support;

/**
 * Panduan singkat per halaman.
 *
 * Setiap halaman punya satu kartu "Panduan" berisi tiga sampai lima butir.
 * Butirnya menyebut label tombol yang benar-benar terlihat di halaman itu,
 * supaya pembaca dapat langsung mencocokkan kalimat dengan layar.
 *
 * Teks disimpan di satu tempat agar mudah diperiksa: bila label tombol
 * berubah, panduan halaman ikut diperbarui di sini.
 */
class Panduan
{
    /**
     * @return array{judul: string, butir: array<int, string>}|null
     */
    public static function untuk(?string $rute): ?array
    {
        if ($rute === null) {
            return null;
        }

        if ($rute === 'filament.admin.pages.dashboard') {
            return static::dasbor();
        }

        return [
            'filament.admin.resources.keluarga.index' => [
                'judul' => 'Mencari dan membuka data keluarga',
                'butir' => [
                    'Ketik nama kepala keluarga atau nomor KK pada kotak Cari.',
                    'Saring dengan Kelompok Dasawisma atau Kategori anggota, misalnya Balita.',
                    'Tekan satu baris untuk membuka rincian keluarga. Tombol Ubah ada di halaman rincian.',
                    'Tekan Tambah keluarga untuk mendata rumah tangga baru.',
                ],
            ],
            'filament.admin.resources.keluarga.create' => [
                'judul' => 'Mengisi keluarga baru',
                'butir' => [
                    'Bagian A: pilih kelompok Dasawisma, lalu isi nama kepala keluarga dan alamat.',
                    'Bagian B: satu baris untuk setiap anggota. Tanggal lahir menentukan balita, wanita usia subur, dan lanjut usia.',
                    'Bagian E: keadaan rumah. Bagian F (pekarangan) dan H (peristiwa) boleh dikosongkan bila belum ada.',
                    'Periksa penghitung bagian terisi di atas formulir. Tekan Simpan Data di bagian bawah, lalu tunggu notifikasi hijau.',
                ],
            ],
            'filament.admin.resources.keluarga.edit' => [
                'judul' => 'Mengubah data keluarga',
                'butir' => [
                    'Ubah hanya bagian yang perlu. Bagian lain dibiarkan apa adanya.',
                    'Bila tanggal lahir berubah, angka balita, wanita usia subur, dan lanjut usia ikut berubah.',
                    'Tekan Simpan Data. Bila data sudah diubah pengguna lain, aplikasi meminta Anda memuat ulang.',
                ],
            ],
            'filament.admin.resources.keluarga.view' => [
                'judul' => 'Membaca rincian keluarga',
                'butir' => [
                    'Bagian atas memuat identitas rumah tangga dan jumlah anggotanya.',
                    'Tekan Ubah untuk memperbaiki data, atau Arsipkan bila keluarga sudah pindah.',
                    'Keluarga yang diarsipkan tidak dihapus dan masih dapat dikembalikan.',
                ],
            ],
            'filament.admin.resources.wilayah.index' => [
                'judul' => 'Menyusun wilayah',
                'butir' => [
                    'Pilih Bagan Struktur untuk melihat susunan bercabang, atau Daftar untuk mencari nama wilayah dengan cepat.',
                    'Bagan dibaca dari atas: Desa, Dusun, RW, RT, lalu Dasawisma. Tanda panah membuka atau menutup satu cabang.',
                    'Tanda kuning seperti Belum ada RW menandai cabang yang masih kosong.',
                    'Tekan + Tambah bawahan pada baris induk. Jenjang dan induknya sudah terisi otomatis; tombol ini hanya muncul untuk Admin Desa.',
                    'Pengurus PKK hanya melihat cabang dalam wilayah tugasnya. Tombol perubahan tidak muncul.',
                ],
            ],
            'filament.admin.resources.wilayah.create' => [
                'judul' => 'Menambah wilayah',
                'butir' => [
                    'Jenjang menentukan wilayah induk yang boleh dipilih.',
                    'Dasawisma selalu berada di bawah RT, RT di bawah RW, RW di bawah Dusun, dan Dusun di bawah Desa.',
                    'Tekan Buat wilayah. Nama wilayah ditulis tanpa jenjang, misalnya Melati atau RW 01.',
                ],
            ],
            'filament.admin.resources.wilayah.edit' => [
                'judul' => 'Mengubah wilayah',
                'butir' => [
                    'Nama wilayah dapat diperbaiki kapan saja.',
                    'Jenjang hanya dapat diubah bila wilayah ini belum memiliki turunan.',
                    'Wilayah yang sudah berisi keluarga atau akun tidak dapat dihapus.',
                ],
            ],
            'filament.admin.resources.pengguna.index' => [
                'judul' => 'Mengelola akun petugas',
                'butir' => [
                    'Admin Desa melihat seluruh desa. Pengurus PKK dibatasi pada satu wilayah. Kader dibatasi pada satu kelompok Dasawisma.',
                    'Tekan Buat pengguna untuk menambah akun, lalu tentukan peran dan lingkupnya.',
                    'Satu orang sebaiknya memakai satu akun. Kata sandi dapat diatur ulang dari halaman Ubah.',
                ],
            ],
            'filament.admin.resources.pengguna.create' => [
                'judul' => 'Membuat akun petugas',
                'butir' => [
                    'Isi nama, nama pengguna, dan kata sandi awal.',
                    'Pilih peran lebih dahulu; kolom lingkup wilayah muncul sesuai peran.',
                    'Pengurus PKK memilih wilayah tanggung jawab. Kader memilih satu kelompok Dasawisma.',
                    'Tekan Buat pengguna, lalu berikan nama pengguna dan kata sandi kepada petugas.',
                ],
            ],
            'filament.admin.resources.pengguna.edit' => [
                'judul' => 'Mengubah akun petugas',
                'butir' => [
                    'Nama dan lingkup wilayah dapat diubah kapan saja.',
                    'Kosongkan kata sandi bila tidak ingin menggantinya.',
                    'Admin terakhir tidak dapat diturunkan perannya, agar panel tetap dapat dibuka.',
                ],
            ],
            'filament.admin.resources.peristiwa.index' => [
                'judul' => 'Peristiwa warga',
                'butir' => [
                    'Halaman ini memuat kehamilan, kelahiran, kematian, dan perpindahan.',
                    'Tekan Catat peristiwa untuk menambah satu catatan pada keluarga tertentu.',
                    'Peristiwa bertanggal di dalam periode terkunci tidak dapat ditambah.',
                ],
            ],
            'filament.admin.pages.rekap' => [
                'judul' => 'Membaca rekap berjenjang',
                'butir' => [
                    'Pilih jenjang, lalu pilih wilayah. Baris berisi unit tepat di bawah jenjang itu.',
                    'Pada jenjang Desa, setiap baris adalah Dusun. Turunkan jenjang sampai Dasawisma atau keluarga.',
                    'Baris Jumlah adalah total seluruh cakupan, bukan hanya baris yang tampil.',
                    'Angka dihitung ulang setiap halaman dibuka, jadi selalu sama dengan data tersimpan.',
                ],
            ],
            'filament.admin.pages.ekspor' => [
                'judul' => 'Mengunduh workbook resmi',
                'butir' => [
                    'Pilih kelompok Dasawisma dan tanggal acuan rekap.',
                    'Tekan Unduh Workbook (.xlsx). Berkas berisi 31 sheet templat resmi yang sudah terisi.',
                    'Templat asli tidak diubah. Angka memakai tanggal acuan yang Anda pilih.',
                ],
            ],
            'filament.admin.pages.pengaturan' => [
                'judul' => 'Mengatur desa dan periode',
                'butir' => [
                    'Lengkapi identitas desa lebih dahulu. Identitas dipakai di halaman resmi dan workbook.',
                    'Tekan Buat Periode untuk menentukan rentang pendataan.',
                    'Setelah laporan disahkan, tekan Kunci Periode. Data pada rentang itu tidak dapat diubah lagi.',
                    'Buka Kunci hanya bila ada perbaikan. Unduh cadangan sebelum melakukan perubahan besar.',
                ],
            ],
        ][$rute] ?? null;
    }

    /** @return array{judul: string, butir: array<int, string>} */
    private static function dasbor(): array
    {
        $pengguna = auth()->user();

        if ($pengguna?->adalahAdmin()) {
            return [
                'judul' => 'Dasbor Admin Desa',
                'butir' => [
                    'Selesaikan empat langkah persiapan di bagian atas halaman ini.',
                    'Kartu angka menghitung seluruh desa. Tekan satu kartu untuk membuka daftar keluarga yang sesuai.',
                    'Grafik menunjukkan sebaran umur, komposisi anggota, dan fasilitas rumah.',
                    'Gunakan menu Keluarga untuk pendataan dan menu Rekap untuk laporan berjenjang.',
                ],
            ];
        }

        if ($pengguna?->adalahPengurus()) {
            return [
                'judul' => 'Dasbor Pengurus PKK',
                'butir' => [
                    'Angka pada kartu hanya menghitung wilayah tanggung jawab Anda.',
                    'Tekan satu kartu untuk membuka daftar keluarga yang sesuai, lalu saring bila perlu.',
                    'Buka menu Rekap untuk memeriksa angka per RW, RT, atau Dasawisma.',
                ],
            ];
        }

        return [
            'judul' => 'Dasbor Kader',
            'butir' => [
                'Semua angka di halaman ini hanya untuk kelompok Dasawisma Anda.',
                'Tekan Tambah keluarga untuk mendata rumah tangga baru.',
                'Tekan satu kartu angka untuk melihat keluarga yang membentuk angka itu.',
                'Buka menu Rekap untuk memeriksa rincian per keluarga.',
            ],
        ];
    }
}
