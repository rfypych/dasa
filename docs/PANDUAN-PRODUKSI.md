# Panduan Produksi Pendataan Dasawisma

Panduan ini untuk pengelola server desa. Ikuti berurutan pada pemasangan baru.
Contoh memakai Linux; perintah PHP di Windows sama, hanya jalur yang berbeda.

## 1. Kebutuhan server

- PHP 8.4.1 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`,
  `fileinfo`, `zip`, `gd` atau `imagick`.
- Composer 2.
- MySQL 8.0+ atau MariaDB 10.6+.
- Web server Nginx/Apache dengan HTTPS.
- Penjadwal cron.
- Ruang disk untuk basis data dan cadangan harian.

Aplikasi tidak memerlukan Node.js di server. CSS dan JavaScript panel sudah
tersedia di `public/css/filament` dan `public/js/filament`.

## 2. Unggah dan pasang

Letakkan aplikasi di luar folder publik, misalnya `/var/www/dasawisma`, lalu
arahkan document root ke `/var/www/dasawisma/public`.

```bash
cd /var/www/dasawisma

composer install --no-dev --optimize-autoloader

cp .env.production.example .env
php artisan key:generate
```

Sunting `.env`:

- `APP_URL` = alamat resmi, misalnya `https://dasawisma.desagrudo.id`.
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` = akun MySQL khusus aplikasi.
- `APP_TIMEZONE=Asia/Jakarta`.
- `SESSION_SECURE_COOKIE=true` bila memakai HTTPS.
- `TRUSTED_PROXIES` bila di belakang Nginx/Cloudflare.
- `APP_FORCE_HTTPS=true` bila seluruh akses memang HTTPS.

Buat basis data dan akun MySQL:

```sql
CREATE DATABASE dasawisma CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dasawisma'@'127.0.0.1' IDENTIFIED BY 'sandi-kuat-di-sini';
GRANT ALL PRIVILEGES ON dasawisma.* TO 'dasawisma'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Jalankan migrasi dan buat Admin Desa pertama:

```bash
php artisan migrate --force
php artisan dasawisma:pasang --name="Nama Admin" --username=admin
```

Perintah terakhir menanyakan kata sandi (minimal 8 karakter, memuat huruf dan
angka). Jangan menjalankan `DemoSeeder` di server desa.

## 3. Izin folder

Web server harus dapat menulis hanya ke folder yang diperlukan:

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

Sisa berkas aplikasi cukup dibaca. Jangan memberi izin tulis pada `public/`.

## 4. Optimasi dan penjadwal

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Tambahkan cron agar penjadwal berjalan tiap menit:

```cron
* * * * * cd /var/www/dasawisma && php artisan schedule:run >> /dev/null 2>&1
```

Di Windows, buat tugas Task Scheduler yang menjalankan
`php artisan schedule:work` saat komputer dinyalakan. Tanpa cron atau tugas
tersebut, cadangan otomatis tidak pernah dibuat.

Penjadwal membuat cadangan harian pukul 23.30 ke `storage/app/cadangan`
(berkas `dasa-cadangan-*.sql`) dan menghapus cadangan lebih tua dari 14 hari.
Berkas ditulis langsung dari koneksi aplikasi, jadi tidak perlu biner
`mysqldump`. Uji sekali:

```bash
php artisan dasawisma:cadangan
```

Untuk menyimpan cadangan di disk atau folder lain, isi
`DASAWISMA_FOLDER_CADANGAN` di `.env`, lalu jalankan `php artisan config:cache`.

## 5. HTTPS dan reverse proxy

- Pasang sertifikat TLS. Aplikasi menolak sesi aman bila `SESSION_SECURE_COOKIE`
  aktif tetapi koneksi bukan HTTPS.
- Bila Nginx yang menangani TLS, teruskan header `X-Forwarded-Proto` dan isi
  `TRUSTED_PROXIES` dengan IP proxy.
- Aktifkan `APP_FORCE_HTTPS=true` agar tautan dan pengalihan memakai HTTPS.
- Jangan buka `storage/`, `.env`, atau `database/` dari web. Document root harus
  menunjuk ke `public/` saja.

## 6. Akun dan kewenangan

| Peran | Cakupan |
|---|---|
| Admin Desa | Seluruh desa, termasuk akun, wilayah, periode, dan cadangan |
| Pengurus PKK | Wilayah yang ditugaskan (RT/RW/Dusun) beserta turunannya |
| Kader Dasawisma | Satu kelompok Dasawisma |

Aturan pembuatan akun:

- Satu orang satu akun; jangan memakai akun bersama.
- Kata sandi minimal 8 karakter dan memuat huruf serta angka.
- Kader wajib dipasangkan ke satu Dasawisma.
- Pengurus boleh dibiarkan tanpa wilayah hanya bila memang mengurus seluruh desa.
- Bila kader pindah kelompok, ubah penugasannya; jangan membuat akun baru.

## 7. Cadangan dan pemulihan

Cadangan harian:

```bash
php artisan dasawisma:cadangan --keep=14
```

Salin hasilnya ke tempat lain (NAS, Google Drive, atau komputer desa) karena
cadangan di server yang sama tidak melindungi dari kerusakan disk. Berkas cadangan
berisi NIK dan data kesehatan; simpan terenkripsi dan batasi aksesnya.

Berkas `dasa-cadangan-*.sql` memakai format yang sama dengan tombol
**Unduh cadangan** di menu Cadangan & pulihkan, jadi dapat dipulihkan lewat
aplikasi. Cadangan hanya memuat tabel data: akun pengguna, riwayat perubahan,
dan draf formulir tidak ikut. Berkas hanya sah untuk skema yang sama, jadi buat
cadangan baru setelah aplikasi diperbarui.

Pemulihan:

1. Masuk sebagai Admin Desa, buka **Cadangan & pulihkan**, tekan
   **Pulihkan dari cadangan**, lalu pilih berkas `.sql`.
2. Bila aplikasi tidak dapat dibuka, impor berkas yang sama lewat phpMyAdmin ke
   basis data yang sudah dimigrasi.

Jangan mengimpor cadangan dari aplikasi atau versi skema lain. Bila memulihkan
ke server baru, jalankan `php artisan migrate --force` lebih dulu, lalu buat
akun Admin Desa dengan `php artisan dasawisma:pasang` karena akun tidak ikut
tercadang.

Uji pemulihan minimal sekali sebelum go-live, di basis data percobaan.

## 8. Pembaruan aplikasi

1. Buat cadangan dan salin ke luar server.
2. Catat versi yang sedang berjalan.
3. Ganti berkas aplikasi, lalu:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. Periksa `/up`, masuk sebagai Admin Desa, buka Rekap dan Ekspor.
5. Bila ada masalah, kembalikan berkas dan basis data dari cadangan.

## 9. Daftar periksa go-live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `APP_KEY` sudah dibuat dan disimpan aman.
- [ ] `APP_URL` dan `APP_TIMEZONE` benar.
- [ ] MySQL memakai akun khusus, bukan `root`, dengan sandi kuat.
- [ ] HTTPS aktif; cookie sesi `Secure`.
- [ ] `storage/` dan `bootstrap/cache/` dapat ditulis, selain itu tidak.
- [ ] `DemoSeeder` tidak dijalankan; tidak ada akun `admin123`.
- [ ] Admin Desa pertama dibuat lewat `dasawisma:pasang`.
- [ ] Cron `schedule:run` aktif dan cadangan diuji.
- [ ] Salinan cadangan tersimpan di luar server.
- [ ] Identitas desa, wilayah, dan akun kader/pengurus sudah diisi.
- [ ] Rekap tiap peran diperiksa pada ponsel dan komputer.
- [ ] Ekspor workbook 31 sheet diuji dan angkanya cocok dengan rekap.
- [ ] Prosedur pemulihan sudah dicoba.

## 10. Pemecahan masalah

| Gejala | Periksa |
|---|---|
| Halaman 500 setelah pasang | `storage/logs/laravel.log`, izin folder, `APP_KEY` |
| Gaya panel tidak muncul | Document root harus ke `public/`; berkas `public/css/filament` ada |
| Login berhasil lalu terlempar | `APP_URL`, HTTPS, `SESSION_DOMAIN`, `TRUSTED_PROXIES` |
| Cadangan gagal | Folder cadangan dapat ditulis, penjadwal aktif, `storage/logs/laravel.log` |
| Rekap kosong | Wilayah belum lengkap atau belum ada keluarga berstatus Terdata |
| Ekspor lama/timeout | Naikkan `max_execution_time` PHP; ekspor dibatasi per kelompok |
| Tanggal bergeser sehari | `APP_TIMEZONE=Asia/Jakarta`, lalu `config:cache` |

## 11. Batasan yang perlu diketahui

- Satu desa per basis data. Untuk desa lain, pasang basis data terpisah.
- Ekspor workbook berjangkar pada satu kelompok Dasawisma, sesuai bentuk
  templat resmi.
- Rekap selalu dihitung ulang; tidak ada angka rekap yang diketik manual.
- Data yang dihapus dari antarmuka tidak dapat dipulihkan tanpa cadangan.
