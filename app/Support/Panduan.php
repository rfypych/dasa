<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Pusat panduan DASA untuk seluruh peran (Admin Desa, Pengurus PKK, dan Kader).
 *
 * Satu berkas memegang tiga hal:
 *   1. Panduan singkat per halaman (butir teks) — disesuaikan dengan kewenangan
 *      peran yang sedang masuk.
 *   2. Langkah sorot interaktif — dipakai maskot Wisma untuk menunjuk bagian
 *      layar yang benar-benar ada di DOM untuk peran tersebut.
 *   3. Sambutan pertama per peran — muncul sekali per akun, dapat dibuka ulang
 *      kapan saja dari dialog Panduan.
 */
class Panduan
{
    /**
     * Nama rute halaman panel yang sedang ditampilkan.
     *
     * Saat Livewire menggambar ulang halaman (misalnya berpindah langkah
     * formulir), rute permintaan bukan rute halaman melainkan rute pembaruan
     * Livewire. Halaman asal dibaca dari memo komponen Livewire agar panduan
     * Wisma tidak hilang setelah pengguna menekan Selanjutnya.
     */
    public static function rutePanel(): ?string
    {
        $nama = request()->route()?->getName();

        if (is_string($nama) && $nama !== '' && ! str_contains($nama, 'livewire.')) {
            return $nama;
        }

        $jalur = static::jalurKomponenLivewire();

        return $jalur === null ? null : static::ruteDariJalur($jalur);
    }

    /** Jalur halaman asal yang dikirim Livewire pada permintaan pembaruan. */
    private static function jalurKomponenLivewire(): ?string
    {
        $snapshot = request()->input('components.0.snapshot');

        if (! is_string($snapshot)) {
            return null;
        }

        $memo = json_decode($snapshot, true)['memo'] ?? null;

        return is_array($memo) && is_string($memo['path'] ?? null) ? $memo['path'] : null;
    }

    /** Nama rute untuk satu jalur panel, tanpa menyentuh objek rute yang aktif. */
    private static function ruteDariJalur(string $jalur): ?string
    {
        $jalur = trim((string) parse_url($jalur, PHP_URL_PATH), '/');

        if ($jalur === '') {
            return null;
        }

        foreach (Route::getRoutes() as $rute) {
            if ($rute->uri() !== $jalur || ! in_array('GET', $rute->methods(), true)) {
                continue;
            }

            $nama = $rute->getName();

            return is_string($nama) ? $nama : null;
        }

        return null;
    }

    /**
     * Panduan untuk satu rute dan peran.
     *
     * @return array{judul: string, butir: array<int, string>, langkah_interaktif?: array<int, array<string, string>>}|null
     */
    public static function untuk(?string $rute, ?string $peran = null): ?array
    {
        if ($rute === null || $rute === '') {
            return null;
        }

        $role = static::peran($peran);

        // Halaman dasbor memakai nama rute "dasbor" pada panel ini. Nama
        // "dashboard" tetap diterima agar tes dan tautan lama tidak patah.
        if (in_array($rute, ['filament.admin.pages.dasbor', 'filament.admin.pages.dashboard'], true)) {
            return static::dasbor($role);
        }

        $halaman = static::halamanUntuk($rute, $role);

        if ($halaman === null) {
            return null;
        }

        $langkah = static::langkahUntuk($rute, $role);

        if ($langkah !== []) {
            $halaman['langkah_interaktif'] = $langkah;
        }

        return $halaman;
    }

    /**
     * Panduan singkat Wisma untuk setiap langkah pada satu rute formulir.
     *
     * @return array<int, array{judul: string, isi: string}>
     */
    public static function langkahFormulir(?string $rute, ?string $peran = null): array
    {
        $ruteFormulirKeluarga = is_string($rute) && (
            str_ends_with($rute, '.keluarga.create') || str_ends_with($rute, '.keluarga.edit')
        );

        return $ruteFormulirKeluarga ? static::langkahKeluarga($peran) : [];
    }

    /**
     * Panduan singkat Wisma untuk setiap langkah formulir keluarga.
     *
     * Formulir keluarga memakai daftar ini langsung, tanpa membaca rute,
     * supaya pengingat di dalam wizard tetap muncul saat Livewire menggambar
     * ulang halaman setelah pengguna berpindah langkah.
     *
     * @return array<int, array{judul: string, isi: string}>
     */
    public static function langkahKeluarga(?string $peran = null): array
    {
        $role = static::peran($peran);

        return [
            [
                'judul' => 'Keluarga',
                'isi' => $role === 'KADER'
                    ? 'Kelompok Dasawisma Anda sudah terpilih. Tulis nama kepala persis seperti Kartu Keluarga, lalu nomor KK 16 angka tanpa spasi.'
                    : 'Pilih kelompok Dasawisma lebih dahulu, lalu tulis nama kepala persis seperti Kartu Keluarga dan nomor KK 16 angka tanpa spasi.',
            ],
            [
                'judul' => 'Anggota',
                'isi' => 'Isi satu baris untuk setiap anggota rumah. Tanggal lahir menentukan balita, wanita usia subur, dan lansia. Centang kegiatan yang diikuti.',
            ],
            [
                'judul' => 'Rumah',
                'isi' => 'Jawab keadaan rumah: jamban, sumber air, tempat sampah, dan saluran limbah. Pilih yang paling mendekati kenyataan.',
            ],
            [
                'judul' => 'Pekarangan',
                'isi' => 'Catat tanaman pekarangan (Hatinya PKK) dan usaha rumah tangga bila ada. Bagian ini boleh dikosongkan.',
            ],
            [
                'judul' => 'Peristiwa',
                'isi' => 'Catat kehamilan, kelahiran, atau kematian yang terjadi bulan ini. Bila tidak ada, lanjutkan dan simpan.',
            ],
        ];
    }


    /**
     * Judul dan butir panduan per halaman, disesuaikan dengan peran pengguna.
     *
     * @return array{judul: string, butir: array<int, string>}|null
     */
    private static function halamanUntuk(string $rute, string $role): ?array
    {
        return match ($rute) {
            'filament.admin.resources.keluarga.index' => match ($role) {
                'KADER' => [
                    'judul' => 'Mencari dan membuka data keluarga',
                    'butir' => [
                        'Daftar ini hanya menampilkan keluarga di kelompok Dasawisma Anda.',
                        'Ketik nama kepala keluarga atau nomor KK pada kotak Cari.',
                        'Gunakan saringan Kategori anggota (misalnya Balita atau Lansia) untuk memantau warga kelompok.',
                        'Tekan satu baris untuk membuka rincian keluarga, lalu tekan Ubah data keluarga bila ada perbaikan.',
                        'Tekan Tambah keluarga untuk mendata rumah tangga baru.',
                    ],
                ],
                'PENGURUS' => [
                    'judul' => 'Mencari dan membuka data keluarga',
                    'butir' => [
                        'Daftar ini mencakup seluruh keluarga di wilayah binaan Anda.',
                        'Ketik nama kepala keluarga atau nomor KK pada kotak Cari, lalu saring per Kelompok Dasawisma atau Kategori anggota.',
                        'Tekan satu baris untuk membaca rincian, mengubah data, mengarsipkan, atau mengunduh Excel satu keluarga.',
                        'Tekan Tambah keluarga untuk mendata rumah tangga baru, atau Lihat rekap untuk ringkasan berjenjang.',
                    ],
                ],
                default => [
                    'judul' => 'Mencari dan membuka data keluarga',
                    'butir' => [
                        'Ketik nama kepala keluarga atau nomor KK pada kotak Cari.',
                        'Saring dengan Kelompok Dasawisma atau Kategori anggota, misalnya Balita.',
                        'Tekan satu baris untuk membuka rincian keluarga. Tombol Ubah ada di halaman rincian.',
                        'Tekan Tambah keluarga untuk mendata rumah tangga baru.',
                    ],
                ],
            },

            'filament.admin.resources.keluarga.create' => match ($role) {
                'KADER' => [
                    'judul' => 'Mengisi keluarga baru',
                    'butir' => [
                        'Bagian A: kelompok Dasawisma Anda sudah terpilih otomatis, tinggal isi nama kepala keluarga, nomor KK, dan alamat.',
                        'Bagian B: satu baris untuk setiap anggota. Tanggal lahir otomatis menentukan balita, wanita usia subur, dan lanjut usia.',
                        'Bagian E: keadaan rumah. Bagian F (pekarangan) dan H (peristiwa) boleh dikosongkan bila belum ada.',
                        'Pantau kartu kelengkapan Wisma di atas formulir, lalu tekan Simpan Data di bagian bawah.',
                    ],
                ],
                default => [
                    'judul' => 'Mengisi keluarga baru',
                    'butir' => [
                        'Bagian A: pilih kelompok Dasawisma, lalu isi nama kepala keluarga dan alamat.',
                        'Bagian B: satu baris untuk setiap anggota. Tanggal lahir menentukan balita, wanita usia subur, dan lanjut usia.',
                        'Bagian E: keadaan rumah. Bagian F (pekarangan) dan H (peristiwa) boleh dikosongkan bila belum ada.',
                        'Periksa penghitung bagian terisi di atas formulir. Tekan Simpan Data di bagian bawah, lalu tunggu notifikasi hijau.',
                    ],
                ],
            },

            'filament.admin.resources.keluarga.edit' => [
                'judul' => 'Mengubah data keluarga',
                'butir' => [
                    'Ubah hanya bagian yang perlu. Bagian lain dibiarkan apa adanya.',
                    'Bila tanggal lahir berubah, angka balita, wanita usia subur, dan lanjut usia ikut berubah.',
                    'Tekan Simpan Data. Bila data sudah diubah pengguna lain, aplikasi meminta Anda memuat ulang.',
                ],
            ],

            'filament.admin.resources.keluarga.view' => match ($role) {
                'KADER' => [
                    'judul' => 'Membaca rincian keluarga',
                    'butir' => [
                        'Bagian atas memuat identitas rumah tangga, kelompok Dasawisma, dan jumlah anggotanya.',
                        'Tekan Ubah data keluarga di bagian atas halaman untuk memperbaiki isian anggota, rumah, atau kegiatan.',
                        'Tekan Unduh Excel bila perlu mencetak salinan workbook resmi khusus keluarga ini.',
                    ],
                ],
                default => [
                    'judul' => 'Membaca rincian keluarga',
                    'butir' => [
                        'Bagian atas memuat identitas rumah tangga dan jumlah anggotanya.',
                        'Tekan Ubah data keluarga untuk memperbaiki data, atau Arsipkan bila keluarga sudah pindah.',
                        'Keluarga yang diarsipkan tidak dihapus dan masih dapat dikembalikan lewat tombol Kembalikan dari arsip.',
                        'Tekan Unduh Excel untuk mengunduh workbook resmi khusus keluarga ini.',
                    ],
                ],
            },

            'filament.admin.resources.peristiwa.index' => match ($role) {
                'KADER' => [
                    'judul' => 'Peristiwa warga kelompok',
                    'butir' => [
                        'Halaman ini mencatat kehamilan, kelahiran, kematian, dan perpindahan warga di kelompok Dasawisma Anda.',
                        'Tekan Catat peristiwa di bagian atas halaman untuk menambah catatan tanpa membuka ulang seluruh formulir keluarga.',
                        'Gunakan kotak Cari atau saringan Jenis peristiwa untuk memeriksa riwayat bulanan.',
                        'Bila periode sedang dikunci oleh Admin Desa, penambahan atau perubahan catatan ditutup sementara.',
                    ],
                ],
                default => [
                    'judul' => 'Peristiwa warga',
                    'butir' => [
                        'Halaman ini memuat kehamilan, kelahiran, kematian, dan perpindahan pada wilayah cakupan Anda.',
                        'Tekan Catat peristiwa untuk menambah satu catatan pada keluarga tertentu.',
                        'Peristiwa bertanggal di dalam periode terkunci tidak dapat ditambah atau diubah.',
                    ],
                ],
            },

            'filament.admin.resources.peristiwa.create',
            'filament.admin.resources.peristiwa.edit' => [
                'judul' => str_ends_with($rute, '.create') ? 'Mencatat peristiwa baru' : 'Mengubah catatan peristiwa',
                'butir' => [
                    'Pilih keluarga lebih dahulu, lalu pilih jenis peristiwa (hamil, melahirkan, kematian, atau pindah).',
                    'Isi tanggal kejadian dengan tepat karena rekap bulanan menghitung peristiwa berdasarkan tanggal tersebut.',
                    'Kolom ibu, nama bayi, atau keterangan muncul menyesuaikan jenis peristiwa yang dipilih.',
                    'Tekan tombol simpan di bawah formulir setelah seluruh kolom wajib terisi.',
                ],
            ],

            'filament.admin.resources.wilayah.index' => match ($role) {
                'PENGURUS' => [
                    'judul' => 'Memantau bagan wilayah binaan',
                    'butir' => [
                        'Halaman ini menampilkan susunan wilayah dari Desa hingga Dasawisma dalam cakupan tugas Anda.',
                        'Tekan tanda panah di kiri baris untuk membuka atau menutup cabang Dusun, RW, RT, dan Dasawisma.',
                        'Ketik nama wilayah, pilih satu jenjang pada saringan, atau aktifkan Hanya yang belum lengkap untuk menemukan cabang kosong.',
                        'Tanda kuning seperti Belum ada RW menandai cabang yang perlu dilengkapi oleh Admin Desa.',
                    ],
                ],
                default => [
                    'judul' => 'Menyusun wilayah',
                    'butir' => [
                        'Halaman ini menampilkan Bagan Struktur, yaitu susunan wilayah dari Desa sampai Dasawisma dalam satu pohon.',
                        'Bagan dibaca dari atas: Desa, Dusun, RW, RT, lalu Dasawisma. Tanda panah membuka atau menutup satu cabang.',
                        'Ketik nama wilayah pada kotak cari, pilih satu jenjang pada saringan, atau nyalakan Hanya yang belum lengkap untuk melihat cabang kosong.',
                        'Tanda kuning seperti Belum ada RW menandai cabang yang masih kosong.',
                        'Tekan + Tambah bawahan pada baris induk. Jenjang dan induknya sudah terisi otomatis.',
                    ],
                ],
            },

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

            'filament.admin.pages.rekap' => match ($role) {
                'KADER' => [
                    'judul' => 'Membaca rekap kelompok Dasawisma',
                    'butir' => [
                        'Halaman ini menampilkan rekap otomatis khusus kelompok Dasawisma Anda.',
                        'Baris pada tabel memperlihatkan rincian setiap keluarga beserta jumlah keseluruhan di baris paling bawah.',
                        'Bagian kedua merinci ibu hamil, kelahiran, dan kematian pada bulan berjalan.',
                        'Angka dihitung ulang setiap halaman dibuka dari data tersimpan.',
                    ],
                ],
                'PENGURUS' => [
                    'judul' => 'Membaca rekap wilayah binaan',
                    'butir' => [
                        'Pilih jenjang dan wilayah binaan Anda pada bagian atas untuk melihat rincian unit di bawahnya.',
                        'Turunkan jenjang hingga Dasawisma untuk memeriksa capaian masing-masing kelompok.',
                        'Baris Jumlah adalah total seluruh cakupan binaan, bukan hanya baris yang tampil.',
                        'Angka selalu dihitung ulang langsung dari data tersimpan setiap kali halaman dibuka.',
                    ],
                ],
                default => [
                    'judul' => 'Membaca rekap berjenjang',
                    'butir' => [
                        'Pilih jenjang, lalu pilih wilayah. Baris berisi unit tepat di bawah jenjang itu.',
                        'Pada jenjang Desa, setiap baris adalah Dusun. Turunkan jenjang sampai Dasawisma atau keluarga.',
                        'Baris Jumlah adalah total seluruh cakupan, bukan hanya baris yang tampil.',
                        'Angka dihitung ulang setiap halaman dibuka, jadi selalu sama dengan data tersimpan.',
                    ],
                ],
            },

            'filament.admin.pages.ekspor' => [
                'judul' => 'Mengunduh workbook resmi',
                'butir' => [
                    'Tabel di bawah menampilkan daftar kelompok Dasawisma dalam cakupan Anda beserta jumlah keluarga terdata.',
                    'Tekan tombol Unduh Workbook (.xlsx) di bagian atas halaman, lalu pilih kelompok Dasawisma dan tanggal acuan rekap.',
                    'Berkas berisi 31 sheet templat resmi TP PKK yang sudah terisi otomatis tanpa mengubah templat asli.',
                ],
            ],

            'filament.admin.pages.pengaturan' => [
                'judul' => 'Mengatur desa dan periode',
                'butir' => [
                    'Lengkapi identitas desa lebih dahulu lewat tombol Ubah Identitas di bagian atas halaman. Identitas dipakai di halaman resmi dan workbook.',
                    'Tekan Buat Periode untuk menentukan rentang tanggal pendataan.',
                    'Setelah laporan disahkan, tekan Kunci Periode agar data pada rentang itu tidak berubah tidak sengaja.',
                    'Gunakan Buka Kunci hanya bila ada revisi, dan unduh cadangan berkala sebelum perubahan besar.',
                ],
            ],

            'filament.admin.pages.tentang' => [
                'judul' => 'Mengenal aplikasi DASA',
                'butir' => [
                    'Halaman ini memuat keterangan aplikasi, tim pengembang, dan sekolah pelaksana Bakti Masyarakat.',
                    'Data warga tidak ditampilkan di sini. Buka menu Pendataan untuk kembali bekerja.',
                    'Panduan Wisma tetap tersedia di setiap halaman lain bila Anda memerlukan penjelasan.',
                ],
            ],

            default => null,
        };
    }

    /**
     * Langkah sorot interaktif per halaman dan peran.
     *
     * @return array<int, array<string, string>>
     */
    private static function langkahUntuk(string $rute, string $role): array
    {
        return match (true) {
            str_ends_with($rute, '.keluarga.create'), str_ends_with($rute, '.keluarga.edit') => [
                static::langkah(
                    '[data-hint-target="keluarga-form-kelengkapan"]',
                    'Kelengkapan',
                    'Pantau Kelengkapan Bagian A sampai H',
                    'Bar biru menghitung bagian yang sudah terisi. Bagian A, B, dan E wajib lengkap sebelum data dapat disimpan.',
                    'thinking'
                ),
                static::langkah(
                    '.fi-fo-wizard-header',
                    'Pilih Bagian',
                    'Pindah Antar Bagian Tanpa Kehilangan Isian',
                    'Tekan nama bagian di atas formulir untuk melompat. Isian yang sudah diketik tidak hilang.',
                    'peek'
                ),
                static::langkah(
                    '.fi-fo-wizard',
                    'Isi Kolom',
                    $role === 'KADER' ? 'Isi Sesuai Kartu Keluarga Kelompok Anda' : 'Isi Sesuai Kartu Keluarga Warga',
                    'Tulis nomor KK 16 digit tanpa spasi. Bagian F (pekarangan) dan H (peristiwa) boleh dikosongkan bila belum ada.',
                    'attention'
                ),
                static::langkah(
                    '.fi-form-actions, .fi-fo-wizard-footer',
                    'Simpan',
                    'Simpan dan Masuk ke Rekap Otomatis',
                    'Tekan Simpan Data setelah bagian wajib lengkap. Angka rekap langsung diperbarui dari data tersimpan.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.keluarga.index') => [
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Tambah',
                    'Mulai Catat Keluarga Baru',
                    $role === 'KADER'
                        ? 'Tekan Tambah keluarga untuk mendata rumah tangga baru di kelompok Anda, atau Lihat rekap untuk ringkasan.'
                        : 'Tekan Tambah keluarga untuk membuka formulir bertahap, atau buka Rekap dan Ekspor workbook dari sini.',
                    'peek'
                ),
                static::langkah(
                    '.fi-ta-header-toolbar, .fi-ta-search-field',
                    'Cari & Saring',
                    'Cari Nama KK atau Saring Kategori',
                    $role === 'KADER'
                        ? 'Ketik nama kepala keluarga atau nomor KK, lalu gunakan saringan Kategori anggota seperti Balita atau Lansia.'
                        : 'Ketik nama kepala keluarga atau nomor KK, lalu saring menurut Kelompok Dasawisma atau Kategori anggota.',
                    'thinking'
                ),
                static::langkah(
                    '.fi-ta-table',
                    'Buka Rincian',
                    'Ketuk Baris untuk Rincian Keluarga',
                    'Tekan satu baris untuk membaca rincian anggota, rumah, serta tombol Ubah atau Unduh Excel.',
                    'success'
                ),
            ],

            str_ends_with($rute, '.keluarga.view') => [
                static::langkah(
                    '.fi-in, .fi-in-entry',
                    'Rincian',
                    'Baca Identitas dan Jumlah Anggota',
                    'Bagian atas memuat identitas rumah tangga. Gulir ke bawah untuk melihat daftar anggota, kondisi rumah, dan peristiwa.',
                    'peek'
                ),
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    $role === 'KADER' ? 'Ubah / Unduh' : 'Ubah / Arsipkan',
                    $role === 'KADER' ? 'Perbaiki Data atau Unduh Excel' : 'Perbaiki, Arsipkan, atau Unduh Excel',
                    $role === 'KADER'
                        ? 'Tekan Ubah data keluarga untuk memperbaiki isian, atau Unduh Excel untuk salinan workbook keluarga ini.'
                        : 'Tekan Ubah data keluarga untuk memperbaiki data, Arsipkan bila keluarga pindah, atau Unduh Excel.',
                    'attention'
                ),
            ],

            str_ends_with($rute, '.peristiwa.index') => [
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Catat Baru',
                    'Catat Kehamilan, Kelahiran, Kematian, atau Pindah',
                    'Tekan Catat peristiwa untuk menambah satu catatan tanpa mengubah seluruh formulir keluarga.',
                    'hint'
                ),
                static::langkah(
                    '.fi-ta-header-toolbar, .fi-ta-search-field',
                    'Saring',
                    'Cari Keluarga atau Jenis Peristiwa',
                    'Gunakan pencarian dan saringan jenis peristiwa untuk memeriksa catatan kehamilan, kelahiran, atau kematian.',
                    'peek'
                ),
                static::langkah(
                    '.fi-ta-table',
                    'Riwayat',
                    'Riwayat Masuk Rekap Bulanan',
                    'Semua peristiwa di sini langsung terhitung pada rekap ibu hamil, kelahiran, dan kematian.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.peristiwa.create'), str_ends_with($rute, '.peristiwa.edit') => [
                static::langkah(
                    '.fi-fo-select, .fi-fo-field-wrp',
                    'Keluarga & Jenis',
                    'Pilih Keluarga dan Jenis Peristiwa',
                    'Pilih rumah tangga dan jenis peristiwa lebih dahulu. Kolom tambahan akan muncul menyesuaikan pilihan Anda.',
                    'thinking'
                ),
                static::langkah(
                    'form',
                    'Tanggal & Detail',
                    'Pastikan Tanggal Kejadian Tepat',
                    'Tanggal kejadian menentukan bulan masuknya peristiwa di rekap. Periode yang terkunci menolak tanggal di rentangnya.',
                    'attention'
                ),
                static::langkah(
                    '.fi-form-actions',
                    'Simpan',
                    'Simpan Catatan Peristiwa',
                    'Tekan tombol simpan di bawah formulir. Catatan langsung memperbarui angka ringkasan dan rekap.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.wilayah.index') => static::langkahWilayah($role),

            str_ends_with($rute, '.wilayah.create'), str_ends_with($rute, '.wilayah.edit') => [
                static::langkah(
                    '.fi-fo-select, .fi-fo-field-wrp',
                    'Jenjang',
                    'Pilih Jenjang Lebih Dahulu',
                    'Jenjang menentukan wilayah induk yang boleh dipilih. Dasawisma di bawah RT, RT di bawah RW, RW di bawah Dusun.',
                    'thinking'
                ),
                static::langkah(
                    'form',
                    'Nama Wilayah',
                    'Tulis Nama Tanpa Jenjang',
                    'Contoh yang benar: Melati atau RW 01. Jenjang sudah ditampilkan terpisah di bagan.',
                    'hint'
                ),
                static::langkah(
                    '.fi-form-actions, .fi-fo-wizard-footer',
                    'Simpan',
                    'Simpan Susunan Wilayah',
                    'Tekan Buat wilayah atau Simpan perubahan, lalu periksa hasilnya di Bagan Struktur.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.pengguna.index') => [
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Buat Akun',
                    'Buat Akun Pengurus PKK atau Kader',
                    'Tekan Buat pengguna, pilih perannya, lalu tentukan lingkup wilayah agar akses data tetap aman.',
                    'wave'
                ),
                static::langkah(
                    '.fi-ta-table',
                    'Daftar Akun',
                    'Satu Petugas Cukup Satu Akun',
                    'Kata sandi dapat diatur ulang dari halaman Ubah. Admin terakhir selalu dilindungi agar panel tidak terkunci.',
                    'success'
                ),
            ],

            str_ends_with($rute, '.pengguna.create'), str_ends_with($rute, '.pengguna.edit') => [
                static::langkah(
                    '.fi-fo-select, .fi-fo-field-wrp',
                    'Peran',
                    'Tentukan Peran dan Lingkupnya',
                    'Pilih peran lebih dahulu. Kolom wilayah muncul sesuai peran: satu wilayah untuk Pengurus PKK, satu kelompok untuk Kader.',
                    'thinking'
                ),
                static::langkah(
                    '.fi-form-actions, .fi-fo-wizard-footer',
                    'Simpan Akun',
                    'Berikan Akun kepada Petugas',
                    'Setelah tersimpan, berikan nama pengguna dan kata sandi kepada petugas. Minta mereka menggantinya bila perlu.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.rekap') => [
                static::langkah(
                    '.rekap-pemilih',
                    $role === 'KADER' ? 'Cakupan' : 'Pilih Jenjang',
                    $role === 'KADER' ? 'Cakupan Kelompok Dasawisma Anda' : 'Pilih Jenjang dan Wilayah Rekap',
                    $role === 'KADER'
                        ? 'Kelompok Dasawisma Anda tampil otomatis di sini sehingga angka rekap langsung fokus ke warga kelompok.'
                        : 'Tentukan jenjang (Desa, Dusun, RW, RT, atau Dasawisma) untuk melihat rincian unit tepat di bawahnya.',
                    'peek'
                ),
                static::langkah(
                    '.gulir-samping, .rekap-hp',
                    'Baca Total',
                    'Periksa Rincian dan Jumlah Cakupan',
                    'Baris terakhir adalah jumlah seluruh cakupan, bukan hanya baris yang terlihat. Angka dihitung ulang setiap halaman dibuka.',
                    'thinking'
                ),
            ],

            str_ends_with($rute, '.ekspor') => [
                static::langkah(
                    '.gulir-samping, .tabel-dasawisma',
                    'Daftar Kelompok',
                    'Periksa Kelompok yang Siap Diekspor',
                    'Tabel ini memperlihatkan kelompok Dasawisma dalam cakupan Anda beserta jumlah keluarga yang terdata.',
                    'peek'
                ),
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Unduh Excel',
                    'Pilih Kelompok & Tanggal Acuan di Sini',
                    'Tekan Unduh Workbook (.xlsx) untuk memilih kelompok Dasawisma dan tanggal acuan perhitungan balita, WUS, serta lansia.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.pengaturan') => [
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Aksi Pengaturan',
                    'Ubah Identitas, Buat Periode, atau Cadangkan',
                    'Gunakan tombol aksi di bagian atas halaman untuk memperbarui identitas desa, menambah periode baru, atau mengunduh cadangan database.',
                    'wave'
                ),
                static::langkah(
                    '#identitas',
                    'Identitas Desa',
                    'Lengkapi Identitas Desa dan TP PKK',
                    'Nama desa, kecamatan, dan ketua TP PKK otomatis tercetak pada kop workbook Excel resmi.',
                    'hint'
                ),
                static::langkah(
                    '#periode',
                    'Kunci Periode',
                    'Kunci Periode Setelah Laporan Disahkan',
                    'Kunci periode mencegah perubahan tidak sengaja pada data yang sudah dilaporkan. Kunci dapat dibuka kembali bila perlu revisi.',
                    'attention'
                ),
            ],

            default => [],
        };
    }

    /**
     * Langkah interaktif halaman Wilayah untuk Admin Desa dan Pengurus PKK.
     *
     * @return array<int, array<string, string>>
     */
    private static function langkahWilayah(string $role): array
    {
        $admin = $role === 'ADMIN';

        $langkah = [
            static::langkah(
                '[data-hint-target="wilayah-bagan-filter"]',
                'Cari & Saring',
                'Temukan Wilayah atau Cabang Kosong',
                'Ketik nama wilayah untuk menyaring bagan, atau nyalakan "Hanya yang belum lengkap" agar cabang bertanda kuning langsung terlihat.',
                'peek'
            ),
            static::langkah(
                '[data-hint-target="wilayah-jenjang"]',
                'Satu Jenjang',
                'Tampilkan Satu Jenjang Saja',
                'Pilih Dusun, RW, RT, atau Dasawisma untuk mempersempit bagan. Induk dari wilayah yang cocok tetap tampil sebagai jalan.',
                'thinking'
            ),
            static::langkah(
                '.pohon-wilayah, .pohon-kosong',
                $admin ? 'Tambah Bawahan' : 'Periksa Cabang',
                $admin ? 'Susun Cabang di Bawah Induknya' : 'Periksa Kelengkapan Wilayah Binaan',
                $admin
                    ? 'Tekan + Tambah bawahan pada baris induk. Kolom jenjang dan wilayah induk sudah terisi otomatis.'
                    : 'Buka tiap cabang untuk melihat jumlah RT dan Dasawisma yang sudah tercatat di wilayah binaan Ibu.',
                $admin ? 'attention' : 'celebrate'
            ),
        ];

        if ($admin) {
            $langkah[] = static::langkah(
                '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                'Buat Baru',
                'Tambah Wilayah Tingkat Atas',
                'Gunakan tombol Buat wilayah di bagian atas halaman bila perlu membuat Desa atau cabang baru di luar baris yang ada.',
                'celebrate'
            );
        }

        return $langkah;
    }

    /**
     * Sambutan pertama sesuai peran pengguna.
     *
     * @return array<string, mixed>
     */
    public static function onboardingUntuk(?string $peran): array
    {
        $role = static::peran($peran);
        $kunci = $role.'-'.(auth()->id() ?? 'tamu');

        if ($role === 'ADMIN') {
            return [
                'peran' => 'ADMIN',
                'kunci' => $kunci,
                'label_peran' => 'Admin Desa',
                'judul' => 'Selamat datang di DASA, Admin Desa',
                'ringkasan' => 'Wisma akan menemani Ibu menyiapkan desa: identitas, bagan wilayah, akun petugas, sampai rekap satu desa.',
                'sorotan' => [
                    'Menyelesaikan empat langkah persiapan desa di Dasbor',
                    'Menyusun wilayah Desa, Dusun, RW, RT, lalu Dasawisma',
                    'Membuat akun Pengurus PKK dan Kader, lalu mengunci periode laporan',
                ],
                'langkah_interaktif' => [
                    static::langkah(
                        '.fi-sidebar-nav',
                        'Navigasi',
                        'Kenali Menu Lengkap Admin Desa',
                        'Menu pendataan, laporan, wilayah, pengguna, dan pengaturan tersusun di bilah kiri ini.',
                        'wave'
                    ),
                    static::langkah(
                        '[data-hint-target="dasbor-persiapan"], .persiapan-desa',
                        'Persiapan Desa',
                        'Selesaikan Empat Langkah Persiapan',
                        'Pastikan identitas desa, bagan wilayah, akun petugas, dan periode pendataan sudah siap sebelum kader mendata.',
                        'thinking'
                    ),
                    static::langkah(
                        '.fi-wi-stats-overview',
                        'Kartu Angka',
                        'Pantau Ringkasan Satu Desa',
                        'Angka keluarga, balita, WUS, ibu hamil, dan lansia terhitung otomatis. Tekan kartu untuk membuka daftar yang sesuai.',
                        'peek'
                    ),
                    static::langkah(
                        '.wisma-hint-trigger',
                        'Panduan',
                        'Wisma Siap di Tombol Panduan',
                        'Kapan pun lupa langkah di halaman mana saja, tekan tombol Panduan agar Wisma menyorot bagian yang perlu diklik.',
                        'celebrate'
                    ),
                ],
            ];
        }

        if ($role === 'PENGURUS') {
            return [
                'peran' => 'PENGURUS',
                'kunci' => $kunci,
                'label_peran' => 'Pengurus PKK',
                'judul' => 'Selamat datang di DASA, Pengurus PKK',
                'ringkasan' => 'Seluruh data yang tampil otomatis dibatasi ke wilayah tanggung jawab Ibu, agar pendampingan kader tetap fokus dan aman.',
                'sorotan' => [
                    'Memantau keluarga, balita, ibu hamil, dan lansia di wilayah binaan',
                    'Memeriksa kelengkapan cabang RT dan Dasawisma pada menu Wilayah',
                    'Membaca rekap berjenjang dan mengunduh workbook resmi 31 sheet',
                ],
                'langkah_interaktif' => [
                    static::langkah(
                        '.fi-wi-stats-overview',
                        'Ringkasan',
                        'Ringkasan Otomatis Wilayah Binaan',
                        'Angka pada kartu ini khusus menghitung keluarga dalam cakupan binaan Ibu. Tekan kartu untuk menyaring daftar.',
                        'wave'
                    ),
                    static::langkah(
                        '.fi-sidebar-nav',
                        'Menu Binaan',
                        'Akses Cepat Keluarga, Wilayah, dan Rekap',
                        'Buka Keluarga untuk mendampingi isian kader, Wilayah untuk memeriksa cabang, dan Rekap atau Ekspor untuk laporan.',
                        'peek'
                    ),
                    static::langkah(
                        '.fi-wi-table',
                        'Terbaru',
                        'Pantau Pembaruan Terakhir Kader',
                        'Tabel keluarga terbaru memperlihatkan data yang baru saja diperbarui kader di wilayah binaan Ibu.',
                        'thinking'
                    ),
                    static::langkah(
                        '.wisma-hint-trigger',
                        'Panduan',
                        'Panggil Wisma Kapan Saja',
                        'Tekan Panduan di bagian atas halaman mana pun untuk melihat petunjuk langkah demi langkah.',
                        'celebrate'
                    ),
                ],
            ];
        }

        return [
            'peran' => 'KADER',
            'kunci' => $kunci,
            'label_peran' => 'Kader Dasawisma',
            'judul' => 'Selamat datang di DASA, Ibu Kader',
            'ringkasan' => 'Menu Ibu dibuat ringkas untuk pendataan rumah tangga harian di kelompok Dasawisma Ibu, dengan pengingat kelengkapan dari Wisma.',
            'sorotan' => [
                'Mencatat keluarga baru lewat formulir bertahap dengan indikator kelengkapan',
                'Melaporkan kehamilan, kelahiran, kematian, atau pindah dengan cepat',
                'Melihat rekap kelompok Dasawisma dan mengunduh Excel per keluarga',
            ],
            'langkah_interaktif' => [
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Tambah Data',
                    'Mulai Mendata Rumah Tangga Baru',
                    'Tekan Tambah keluarga setiap kali hendak mencatat rumah tangga baru di kelompok Dasawisma Ibu.',
                    'wave'
                ),
                static::langkah(
                    '.fi-wi-stats-overview',
                    'Kartu Angka',
                    'Angka Otomatis Khusus Kelompok Ibu',
                    'Kartu ini menghitung keluarga, balita, ibu hamil, dan lansia di kelompok Ibu dari data tersimpan.',
                    'thinking'
                ),
                static::langkah(
                    '.fi-sidebar-nav',
                    'Menu Ringkas',
                    'Keluarga, Peristiwa, dan Rekap Kelompok',
                    'Gunakan bilah kiri untuk berpindah antara daftar Keluarga Saya, catatan Peristiwa, dan Rekap kelompok.',
                    'peek'
                ),
                static::langkah(
                    '.wisma-hint-trigger',
                    'Panduan',
                    'Wisma Siap Membantu di Setiap Menu',
                    'Bila ragu tombol mana yang harus diklik, tekan Panduan. Wisma akan menyorot bagiannya satu per satu.',
                    'celebrate'
                ),
            ],
        ];
    }

    /* ---------------- Bagian dalam ---------------- */

    /**
     * @return array{judul: string, butir: array<int, string>, langkah_interaktif: array<int, array<string, string>>}
     */
    private static function dasbor(string $role): array
    {
        if ($role === 'ADMIN') {
            return [
                'judul' => 'Dasbor Admin Desa',
                'butir' => [
                    'Selesaikan empat langkah persiapan di bagian atas halaman ini.',
                    'Kartu angka menghitung seluruh desa. Tekan satu kartu untuk membuka daftar keluarga yang sesuai.',
                    'Grafik menunjukkan sebaran umur, komposisi anggota, dan fasilitas rumah.',
                    'Gunakan menu Keluarga untuk pendataan dan menu Rekap untuk laporan berjenjang.',
                ],
                'langkah_interaktif' => [
                    static::langkah(
                        '[data-hint-target="dasbor-persiapan"], .persiapan-desa',
                        'Persiapan',
                        'Lengkapi Empat Langkah Persiapan Desa',
                        'Tekan langkah yang belum selesai. Bila keempatnya sudah bertanda centang hijau, checklist boleh disembunyikan.',
                        'wave'
                    ),
                    static::langkah(
                        '.fi-wi-stats-overview',
                        'Kartu Angka',
                        'Tekan Kartu untuk Menyaring Warga',
                        'Angka pada kartu dihitung dari data tersimpan. Tekan satu kartu untuk membuka daftar keluarga yang membentuk angka itu.',
                        'thinking'
                    ),
                    static::langkah(
                        '.fi-wi-chart',
                        'Grafik',
                        'Baca Sebaran Umur dan Fasilitas',
                        'Grafik di bawah kartu angka memetakan komposisi warga dan kelengkapan fasilitas rumah tangga se-desa.',
                        'hint'
                    ),
                    static::langkah(
                        '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                        'Aksi Cepat',
                        'Tambah Keluarga atau Catat Peristiwa',
                        'Gunakan tombol aksi di bagian atas halaman untuk langsung membuka formulir keluarga baru atau mencatat peristiwa warga.',
                        'peek'
                    ),
                    static::langkah(
                        '.wisma-hint-trigger',
                        'Panduan',
                        'Wisma Siap di Setiap Halaman',
                        'Tekan Panduan bila lupa langkah. Wisma akan menyorot bagian layar yang perlu diperiksa.',
                        'celebrate'
                    ),
                ],
            ];
        }

        if ($role === 'PENGURUS') {
            return [
                'judul' => 'Dasbor Pengurus PKK',
                'butir' => [
                    'Angka pada kartu hanya menghitung wilayah tanggung jawab Anda.',
                    'Tekan satu kartu untuk membuka daftar keluarga yang sesuai, lalu saring bila perlu.',
                    'Buka menu Rekap untuk memeriksa angka per RW, RT, atau Dasawisma, dan menu Wilayah untuk mengecek cabang kosong.',
                ],
                'langkah_interaktif' => [
                    static::langkah(
                        '.fi-wi-stats-overview',
                        'Ringkasan',
                        'Ringkasan Wilayah Binaan',
                        'Semua angka di kartu ini hanya menghitung keluarga dalam wilayah tanggung jawab Ibu.',
                        'wave'
                    ),
                    static::langkah(
                        '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                        'Aksi Cepat',
                        'Tambah Keluarga atau Catat Peristiwa',
                        'Tombol aksi di bagian atas halaman membuka formulir keluarga atau peristiwa. Saringan dan daftar tetap dibatasi ke wilayah binaan.',
                        'peek'
                    ),
                    static::langkah(
                        '.fi-wi-table',
                        'Terbaru',
                        'Pantau Pembaruan Terakhir',
                        'Daftar ini memperlihatkan rumah tangga yang paling akhir diperbarui kader di wilayah binaan Ibu.',
                        'thinking'
                    ),
                    static::langkah(
                        '.wisma-hint-trigger',
                        'Panduan',
                        'Panggil Wisma Kapan Saja',
                        'Tekan Panduan di bagian atas halaman untuk petunjuk langkah demi langkah di halaman mana pun.',
                        'celebrate'
                    ),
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
            'langkah_interaktif' => [
                static::langkah(
                    '.fi-header-actions-ctn > .fi-ac, .fi-header-actions',
                    'Tambah Data',
                    'Mulai Mendata Rumah Tangga Baru',
                    'Tekan Tambah keluarga untuk membuka formulir bertahap dengan pengingat kelengkapan dari Wisma.',
                    'wave'
                ),
                static::langkah(
                    '.fi-wi-stats-overview',
                    'Kartu Angka',
                    'Angka Khusus Kelompok Ibu',
                    'Kartu ini menghitung keluarga, balita, ibu hamil, dan lansia di kelompok Ibu. Tekan kartu untuk melihat daftarnya.',
                    'thinking'
                ),
                static::langkah(
                    '.fi-wi-table',
                    'Terbaru',
                    'Lanjutkan Catatan Terbaru',
                    'Ketuk salah satu baris di Keluarga terbaru untuk membuka rincian atau melanjutkan pembaruan data.',
                    'peek'
                ),
                static::langkah(
                    '.wisma-hint-trigger',
                    'Panduan',
                    'Wisma Siap Membantu',
                    'Tekan Panduan bila ragu. Wisma akan menyorot tombol dan bagian layar yang perlu diperiksa.',
                    'celebrate'
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function langkah(
        string $selector,
        string $label,
        string $judul,
        string $instruksi,
        string $keadaan
    ): array {
        return [
            'selector' => $selector,
            'shortLabel' => $label,
            'title' => $judul,
            'instruction' => $instruksi,
            'wismaState' => $keadaan,
        ];
    }

    private static function peran(?string $peran): string
    {
        $role = strtoupper((string) ($peran ?: auth()->user()?->peran ?: 'KADER'));

        return in_array($role, ['ADMIN', 'PENGURUS', 'KADER'], true) ? $role : 'KADER';
    }
}
