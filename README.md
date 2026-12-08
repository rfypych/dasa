# Pendataan Dasawisma

Aplikasi pendataan keluarga dan warga untuk TP PKK desa. Satu basis data menjadi
sumber tunggal untuk formulir, rekap berjenjang, dan workbook resmi 31 sheet.

- Antarmuka: `/admin` (Filament), bahasa Indonesia, aset luring tanpa CDN.
- Peran: Admin Desa, Pengurus PKK (RT/RW/Dusun), Kader Dasawisma.
- Rekap: Desa → Dusun → RW → RT → Dasawisma → keluarga, dihitung ulang dari data.
- Wilayah: tampilan **Bagan Struktur** bercabang untuk menyusun dan memantau
  cabang, serta **Daftar** untuk pencarian cepat.
- Ekspor: workbook Excel 31 sheet sesuai templat resmi.

## Mulai cepat (lokal)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan serve --host=127.0.0.1 --port=8010
```

Buka `http://127.0.0.1:8010/admin`. Akun demo:

| Peran | Nama pengguna | Kata sandi |
|---|---|---|
| Admin Desa | `admin` | `admin123` |
| Pengurus PKK | `pengurus` | `pengurus123` |
| Kader | `kader` | `kader123` |

Akun demo hanya untuk latihan. Jangan dipakai di server desa.

## Produksi

Ikuti [Panduan Produksi](docs/PANDUAN-PRODUKSI.md). Ringkasnya:

```bash
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
php artisan key:generate
php artisan migrate --force
php artisan dasawisma:pasang
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jalankan penjadwal (`php artisan schedule:run` tiap menit) agar cadangan harian
dibuat. Cadangan juga dapat dibuat manual dengan `php artisan dasawisma:cadangan`.
Berkasnya dapat diunduh dan dipulihkan dari menu **Cadangan & pulihkan**.

## Video tutorial per peran

Setiap video memakai data contoh dan mengikuti urutan pekerjaan harian. Satu
video mengikuti satu kasus dari awal sampai selesai, termasuk pemberitahuan
tersimpan dan hasil yang muncul. Kursor bergerak menunjuk setiap tombol, bagian
yang dimaksud disorot, dan narasi menjelaskan alasannya. Tonton sesuai peran
Anda; tidak perlu menonton ketiganya.

| Peran | Video | Durasi |
|---|---|---|
| Kader Dasawisma | [Tutorial Kader](docs/tutorial-kader-dasawisma.mp4) | 2 menit 18 detik |
| Pengurus PKK | [Tutorial Pengurus PKK](docs/tutorial-pengurus-pkk.mp4) | 2 menit 9 detik |
| Admin Desa | [Tutorial Admin Desa](docs/tutorial-admin-desa.mp4) | 2 menit 40 detik |

## Panduan pengguna

- [Panduan Admin Desa, Pengurus PKK, dan Kader](docs/PANDUAN-PENGGUNA.md)
- [Lembar uji video oleh pengguna awam](docs/uji-video-per-peran.md)
- [Rancangan hierarki wilayah dan rekap berjenjang](docs/superpowers/specs/2026-12-04-hierarki-wilayah-dan-rekap-berjenjang-design.md)
- [Cakupan formulir dan workbook](docs/Cakupan-Formulir-Workbook.md)

## Pengujian

```bash
php artisan test
```

Uji memakai SQLite di memori. Aplikasi produksi memakai MySQL 8 / MariaDB 10.6+.
