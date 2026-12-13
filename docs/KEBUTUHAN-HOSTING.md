# Kebutuhan Hosting Pendataan Dasawisma

Dokumen ini untuk admin sekolah atau pengelola hosting. Isinya kebutuhan
minimum agar aplikasi dapat dipasang, dipakai, dan diperbarui. Langkah
pemasangan lengkap ada di `docs/PANDUAN-PRODUKSI.md`; dokumen ini hanya
merangkum apa yang harus disediakan.

## 1. Ringkasan

Aplikasi Laravel 13 dengan panel Filament 5 untuk pendataan Dasawisma satu
desa. Satu pemasangan melayani satu desa dengan satu basis data MySQL.

- Tidak memerlukan Node.js di server. CSS, JavaScript, dan font panel sudah
  tersedia sebagai berkas biasa di `public/`.
- Tidak memerlukan Redis, WebSocket, atau layanan antrean. Sesi, cache, dan
  antrean memakai basis data.
- Tidak memerlukan `mysqldump`. Cadangan harian ditulis aplikasi sendiri.

## 2. Kebutuhan minimum

| Komponen | Kebutuhan | Catatan |
|---|---|---|
| PHP | 8.4.1 atau lebih baru | Paket Symfony 8.2 yang terkunci menuntut 8.4.1 |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `intl`, `gd` atau `imagick`, `zip`, `fileinfo`, `openssl`, `curl` | `intl` dan `zip` sering belum aktif di paket murah |
| Basis data | MySQL 8.0+ atau MariaDB 10.6+, `utf8mb4` | Akun khusus aplikasi, bukan `root` |
| Web server | Apache atau Nginx | Document root harus menunjuk ke folder `public/` |
| HTTPS | Sertifikat berlaku | Cookie sesi memakai `Secure` |
| Penjadwal | Cron tiap menit | Menjalankan `php artisan schedule:run` |
| Ruang disk | Aplikasi + `vendor` sekitar 100–200 MB, cadangan 14 hari | Cadangan SQL berukuran puluhan KB sampai beberapa MB |
| PHP CLI | Diperlukan untuk migrasi dan pembaruan | Bila tidak ada, lihat bagian 7 |

Yang **tidak** diperlukan: Node.js, akses SSH untuk pengembang, Redis, SMTP
(opsional untuk surel), dan biner `mysqldump`.

## 3. Pilihan paket

| Pilihan | Cocok bila | Catatan |
|---|---|---|
| Shared hosting cPanel | Anggaran kecil, satu desa | Cukup bila PHP 8.4.1, MySQL, cron, dan PHP CLI (atau Git Version Control) tersedia |
| VPS kecil (2 vCPU, 2 GB RAM) | Ingin kendali penuh dan pembaruan otomatis | Perlu admin yang memasang Nginx, PHP, dan MySQL |
| Laravel Cloud / Forge | Ada anggaran bulanan | Paling sedikit pekerjaan server, tetapi berbiaya |

Aplikasi tidak butuh RAM besar. Beban terberat adalah ekspor workbook
(sekitar 1,5 detik per kelompok pada data contoh); batas `max_execution_time`
60 detik sudah memadai.

## 4. Document root dan izin

- Document root: `.../dasawisma/public`, bukan folder aplikasi.
- Yang boleh ditulis web server hanya `storage/` dan `bootstrap/cache/`.
- Jangan menyajikan `storage/`, `database/`, atau `.env` dari web.
- Folder `public/` hanya berisi berkas yang memang untuk publik.

## 5. Basis data

- Buat satu basis data dan satu akun khusus untuk aplikasi.
- Jangan memakai akun `root`.
- Simpan sandi di `.env`, bukan di repositori.
- Satu desa satu basis data. Desa lain memakai basis data terpisah.

## 6. Penjadwal dan cadangan

Cron tiap menit:

```cron
* * * * * cd /jalur/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

Tanpa cron, cadangan otomatis tidak pernah dibuat. Jadwalnya pukul 23.30 waktu
server dan menyimpan 14 hari terakhir di `storage/app/cadangan`. Cadangan hanya
melindungi dari kesalahan aplikasi, bukan kerusakan disk, jadi salin berkasnya
ke luar server secara berkala.

## 7. Bila tidak ada PHP CLI

Composer dan `php artisan` tidak dapat dijalankan tanpa CLI. Dua jalan keluar:

1. **Minta akses CLI minimal** (cron yang dapat menjalankan `php`, atau fitur
   Terminal di cPanel). Ini yang paling aman untuk pembaruan.
2. **Pakai paket rilis** yang sudah memuat `vendor` dan aset panel, lalu minta
   admin menjalankan migrasi sekali lewat cron atau Terminal.

Tanpa salah satu di atas, pembaruan aplikasi menjadi rapuh dan tidak
disarankan. Impor SQL manual ke phpMyAdmin hanya untuk pemulihan darurat,
bukan cara pembaruan rutin.

## 8. Pembaruan

Pembaruan memakai paket rilis bernomor versi (zip) dan checksum SHA-256.
Langkahnya:

1. Cadangkan basis data dari menu **Cadangan & pulihkan**, lalu salin berkas
   cadangan ke luar server.
2. Catat versi yang sedang berjalan.
3. Ganti berkas aplikasi tanpa menimpa `.env` dan `storage/`.
4. Jalankan `php artisan migrate --force`, lalu
   `php artisan config:cache`, `route:cache`, `view:cache`.
5. Periksa `/up`, masuk sebagai Admin Desa, buka Rekap dan Ekspor.

Bila gagal: kembalikan berkas versi sebelumnya dan pulihkan cadangan yang
dibuat pada langkah 1. Jangan menjalankan `migrate:fresh` di server desa.

## 9. Privasi dan keamanan data

- Basis data memuat NIK, nomor KK, tanggal lahir, dan data kesehatan warga.
- Jangan menaruh salinan basis data atau cadangan di folder publik, lampiran
  surel, atau drive berbagi terbuka.
- Batasi akses panel dan phpMyAdmin.
- Simpan cadangan terenkripsi dan hapus yang sudah tidak diperlukan.
- `APP_DEBUG=false` dan `APP_ENV=production` wajib di server.

## 10. Yang kami minta dari sekolah

- Versi PHP dan daftar ekstensi yang aktif.
- Ketersediaan PHP CLI, cron, Git Version Control, dan SSH.
- Nama domain dan status sertifikat HTTPS.
- Siapa yang menjalankan pemasangan dan pembaruan.
- Kontak admin untuk laporan gangguan.

## 11. Daftar periksa serah terima

- [ ] Domain aktif dan HTTPS berlaku.
- [ ] PHP 8.4.1+ dengan seluruh ekstensi pada bagian 2.
- [ ] Basis data dan akun khusus dibuat.
- [ ] Document root menunjuk ke `public/`.
- [ ] `storage/` dan `bootstrap/cache/` dapat ditulis.
- [ ] Cron `schedule:run` aktif dan cadangan diuji.
- [ ] `/up` menjawab 200.
- [ ] Admin Desa dibuat lewat `php artisan dasawisma:pasang`.
- [ ] Salinan cadangan tersimpan di luar server.
- [ ] Versi aplikasi dicatat pada serah terima.

## 12. Versi

Versi ditandai dengan tag Git, misalnya `v1.0.0`. Nomor versi dipakai pada nama
paket rilis dan dicatat saat serah terima, sehingga laporan gangguan dapat
menyebut versi yang benar-benar berjalan.
