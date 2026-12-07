<?php

namespace App\Support;

/**
 * Pusat panduan DASA.
 *
 * Satu berkas memegang tiga hal:
 *   1. Panduan singkat per halaman (butir teks) — untuk dibaca di kartu Panduan.
 *   2. Langkah sorot interaktif — dipakai maskot Wisma untuk menunjuk bagian
 *      layar yang dimaksud.
 *   3. Sambutan pertama per peran — hanya muncul sekali untuk setiap pengguna.
 *
 * Butir teks sengaja menyebut label tombol yang benar-benar terlihat di layar,
 * supaya pembaca dapat mencocokkan kalimat dengan tampilan. Bila label berubah,
 * ubah teksnya di sini.
 */
class Panduan
{
    /**
     * Halaman yang punya panduan, beserta butir teksnya.
     *
     * @return array<string, array{judul: string, butir: array<int, string>}>
     */
    private static function halaman(): array
    {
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
                    'Halaman ini menampilkan Bagan Struktur, yaitu susunan wilayah dari Desa sampai Dasawisma dalam satu pohon.',
                    'Bagan dibaca dari atas: Desa, Dusun, RW, RT, lalu Dasawisma. Tanda panah membuka atau menutup satu cabang.',
                    'Ketik nama wilayah pada kotak cari, pilih satu jenjang pada saringan, atau nyalakan Hanya yang belum lengkap untuk melihat cabang kosong.',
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
        ];
    }

    /**
     * Panduan untuk satu rute.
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

        $halaman = static::halaman()[$rute] ?? null;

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
     * Langkah sorot untuk tombol Panduan dan sambutan pertama.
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
                    'Isi Sesuai Kartu Keluarga Warga',
                    'Tulis nomor KK 16 digit tanpa spasi. Bagian F (pekarangan) dan H (peristiwa) boleh dikosongkan bila belum ada.',
                    'attention'
                ),
                static::langkah(
                    '.fi-form-actions, .fi-fo-wizard-footer',
                    'Simpan',
                    'Simpan dan Masuk ke Rekap Otomatis',
                    'Tekan Simpan Data setelah bagian wajib lengkap. Angka rekap dihitung ulang dari data yang tersimpan.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.keluarga.index') => [
                static::langkah(
                    '.fi-header-actions-ctn, .fi-header-actions',
                    'Tambah',
                    'Mulai Catat Keluarga Baru',
                    'Tekan Tambah keluarga untuk membuka formulir bertahap dengan pengingat kelengkapan dari Wisma.',
                    'peek'
                ),
                static::langkah(
                    '.fi-ta-header-toolbar, .fi-ta-search-field',
                    'Cari & Saring',
                    'Cari Nama KK atau Saring Kategori',
                    'Ketik nama kepala keluarga atau nomor KK, lalu pakai saringan untuk Balita, Ibu Hamil, atau Lansia.',
                    'thinking'
                ),
                static::langkah(
                    '.fi-ta-table',
                    'Ubah Data',
                    'Perbarui Data Rumah Tangga',
                    'Tekan satu baris untuk membaca rincian, lalu tekan Ubah bila ada data yang perlu diperbaiki.',
                    'success'
                ),
            ],

            str_ends_with($rute, '.keluarga.view') => [
                static::langkah(
                    '.fi-in, .fi-in-entry',
                    'Rincian',
                    'Baca Identitas dan Jumlah Anggota',
                    'Bagian atas memuat identitas rumah tangga. Gulir ke bawah untuk melihat anggota, rumah, dan peristiwa.',
                    'peek'
                ),
                static::langkah(
                    '.fi-header-actions-ctn, .fi-header-actions',
                    'Ubah / Arsipkan',
                    'Perbaiki atau Arsipkan Keluarga',
                    'Tekan Ubah untuk memperbaiki data. Keluarga yang diarsipkan tidak dihapus dan masih dapat dikembalikan.',
                    'attention'
                ),
            ],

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
                    '.fi-header-actions-ctn, .fi-header-actions',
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

            str_ends_with($rute, '.peristiwa.index') => [
                static::langkah(
                    '.fi-header-actions-ctn, .fi-header-actions',
                    'Catat Baru',
                    'Catat Kehamilan, Kelahiran, Kematian, atau Pindah',
                    'Tekan Catat peristiwa untuk menambah satu catatan tanpa mengubah seluruh formulir keluarga.',
                    'hint'
                ),
                static::langkah(
                    '.fi-ta-table',
                    'Riwayat',
                    'Riwayat Masuk Rekap Bulanan',
                    'Semua peristiwa di sini langsung terhitung pada rekap ibu hamil, kelahiran, dan kematian.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.rekap') => [
                static::langkah(
                    'form, .fi-fo-field-wrp',
                    'Pilih Jenjang',
                    'Pilih Jenjang dan Unit Rekap',
                    'Tentukan jenjang (Desa, Dusun, RW, RT, atau Dasawisma) untuk melihat rincian unit tepat di bawahnya.',
                    'peek'
                ),
                static::langkah(
                    '.rekap-bungkus, main table, .fi-ta-table',
                    'Baca Total',
                    'Periksa Jumlah Seluruh Cakupan',
                    'Baris Jumlah adalah total seluruh cakupan, bukan hanya baris yang tampil. Angka dihitung ulang setiap halaman dibuka.',
                    'thinking'
                ),
            ],

            str_ends_with($rute, '.ekspor') => [
                static::langkah(
                    'form',
                    'Pilih Kelompok',
                    'Tentukan Kelompok dan Tanggal Acuan',
                    'Pilih kelompok Dasawisma dan tanggal acuan perhitungan balita, WUS, dan lansia.',
                    'peek'
                ),
                static::langkah(
                    '.fi-form-actions, form button[type="submit"], .fi-btn',
                    'Unduh Excel',
                    'Workbook Resmi 31 Sheet Siap Cetak',
                    'Tekan Unduh Workbook (.xlsx). Templat resmi tidak diubah; hanya isinya yang diisi otomatis.',
                    'celebrate'
                ),
            ],

            str_ends_with($rute, '.pengaturan') => [
                static::langkah(
                    '#identitas, form',
                    'Identitas Desa',
                    'Lengkapi Identitas Desa dan Pengurus TP PKK',
                    'Nama desa, kecamatan, dan ketua TP PKK otomatis tercetak pada kop workbook Excel resmi.',
                    'hint'
                ),
                static::langkah(
                    '#periode, .fi-form-actions',
                    'Kunci Periode',
                    'Kunci Periode Setelah Laporan Disahkan',
                    'Kunci periode mencegah perubahan tidak sengaja pada data yang sudah dilaporkan. Kunci dapat dibuka bila perlu revisi.',
                    'attention'
                ),
            ],

            default => [],
        };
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
                        'Buka Keluarga untuk mendampingi isian kader, Wilayah untuk memeriksa cabang, dan Rekap untuk laporan.',
                        'peek'
                    ),
                    static::langkah(
                        '.wisma-hint-trigger',
                        'Panduan',
                        'Panggil Wisma Kapan Saja',
                        'Tekan Panduan di kanan atas pada halaman mana pun untuk melihat petunjuk langkah demi langkah.',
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
            'ringkasan' => 'Menu Ibu dibuat ringkas untuk pendataan rumah tangga harian, dengan pengingat kelengkapan dari Wisma.',
            'sorotan' => [
                'Mencatat keluarga baru lewat formulir bertahap dengan indikator kelengkapan',
                'Melaporkan kehamilan, kelahiran, kematian, atau pindah dengan cepat',
                'Melihat rekap kelompok dan mengunduh workbook resmi PKK 31 sheet',
            ],
            'langkah_interaktif' => [
                static::langkah(
                    '.fi-header-actions-ctn, .fi-header-actions',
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
                        '.fi-header-actions-ctn, .fi-header-actions',
                        'Aksi Cepat',
                        'Tambah Keluarga atau Catat Peristiwa',
                        'Gunakan tombol di kanan atas untuk langsung membuka formulir keluarga baru atau mencatat peristiwa warga.',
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
                    'Buka menu Rekap untuk memeriksa angka per RW, RT, atau Dasawisma.',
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
                        '.fi-header-actions-ctn, .fi-header-actions',
                        'Aksi Cepat',
                        'Buka Daftar Keluarga Binaan',
                        'Tombol di kanan atas membuka daftar keluarga. Saringan dan pencarian tetap dibatasi ke wilayah binaan.',
                        'peek'
                    ),
                    static::langkah(
                        '.fi-wi-table',
                        'Terbaru',
                        'Pantau Pembaruan Terakhir',
                        'Daftar ini memperlihatkan rumah tangga yang paling akhir diperbarui di wilayah binaan Ibu.',
                        'thinking'
                    ),
                    static::langkah(
                        '.wisma-hint-trigger',
                        'Panduan',
                        'Panggil Wisma Kapan Saja',
                        'Tekan Panduan di kanan atas untuk petunjuk langkah demi langkah di halaman mana pun.',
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
                    '.fi-header-actions-ctn, .fi-header-actions',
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
