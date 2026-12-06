# Rancangan Hierarki Wilayah, Peran, dan Rekap Berjenjang

Tanggal: 4 Desember 2026
Status: sudah diterapkan dan diuji pada aplikasi

## 1. Temuan dari struktur lama

Berkas `docs/struktur-lama/Data PKK Desa Grudo` adalah hasil kerja Admin Desa
sebelum aplikasi ini dipakai. Isinya memberi gambaran nyata tentang cara kerja
yang harus ditampung aplikasi.

| Temuan | Jumlah / keadaan |
|---|---|
| Dusun yang dibuat | 7: Armed, Brangol, Cupo, Grudo, Mojorejo, Ngronggi, Pojok |
| Dusun yang berisi berkas | 1: Ngronggi |
| Kelompok Dasawisma di Ngronggi | 3: Pergiwati 1, Pergiwati 2, Pergiwati 3 |
| Berkas formulir per Dasawisma | 6 berkas, satu berkas per jenis formulir |
| Lembar per keluarga | Satu sheet bernama kepala keluarga |
| Data yang benar-benar terisi | Hanya satu keluarga contoh (Saipudin/Eka Lestari) yang disalin ke 17 sheet |
| Dasawisma Pergiwati 2 dan 3 | Masih kosong; salah satu berkasnya justru berisi workbook 31 sheet yang belum dipecah |
| Rekap RT, RW, Dusun, Desa | Masih berupa templat kosong; angka belum diisi |
| Informasi RT/RW | Tidak tercatat di berkas, sehingga tidak dapat disimpulkan dari folder |

Kesimpulan penting: pemecahan satu workbook menjadi banyak folder **tidak
menjamin data konsisten**. Berkas yang sama dapat tertukar, satu keluarga dapat
tersalin ke semua sheet, dan rekap di tiap jenjang tetap harus dihitung ulang.
Karena itu aplikasi tidak meniru pemecahan berkas. Aplikasi memakai satu basis
data, lalu menghasilkan formulir, rekap, dan workbook dari data yang sama.

## 2. Hierarki yang menjadi acuan

| Tingkatan | Cakupan unit | Penanggung jawab | Peran dalam alur data |
|---|---|---|---|
| Rumah Tangga (KK) | Satu bangunan/keluarga | Kepala rumah tangga | Sumber data dasar warga, kesehatan, dan rumah |
| Dasawisma | 10–20 rumah bertetangga | Ketua/Kader Dasawisma | Ujung tombak pendataan dan penyuluhan |
| RT | Gabungan beberapa Dasawisma | Ketua RT dan kelompok PKK RT | Menghimpun rekap Dasawisma di lingkup RT |
| RW | Gabungan beberapa RT | Ketua RW dan kelompok PKK RW | Mengoordinasikan dan merekapitulasi antar-RT |
| Dusun/Lingkungan | Gabungan beberapa RW | Kepala Dusun dan kelompok PKK Dusun | Perpanjangan pemerintah desa di wilayah |
| Desa | Seluruh dusun | Kepala Desa (pembina) dan TP PKK Desa | Kebijakan, pembinaan Pokja I–IV, rekap akhir |

Data keluarga tetap berjangkar pada satu kelompok Dasawisma. Jenjang RT, RW,
Dusun, dan Desa tidak menyimpan data keluarga sendiri; jenjang itu membaca
himpunan Dasawisma di bawahnya. Dengan begitu satu keluarga hanya punya satu
tempat penyimpanan, sedangkan rekap di semua jenjang dihitung dari tempat itu.

## 3. Peran dan kewenangan

| Peran | Lingkup | Boleh melihat | Boleh mengubah |
|---|---|---|---|
| Admin Desa | Seluruh desa | Semua wilayah dan keluarga | Semua data, akun, wilayah, pengaturan |
| Pengurus PKK | Satu wilayah yang dipilih (RT/RW/Dusun) atau seluruh desa bila kosong | Wilayah itu dan turunannya | Data keluarga dan peristiwa di lingkupnya |
| Kader Dasawisma | Satu kelompok Dasawisma | Kelompoknya sendiri | Data keluarga dan peristiwa kelompoknya |

Admin Desa adalah peran tertinggi. Admin boleh mengisi data di mana saja,
termasuk menggantikan tugas kader atau pengurus yang belum sempat mengisi.
Pengurus yang diberi lingkup RT/RW/Dusun dapat membantu pengisian di wilayahnya,
tetapi tidak dapat membuka wilayah lain. Kader tidak dapat membuka halaman
pengguna, wilayah, ekspor, dan pengaturan.

## 4. Alur kerja yang dituju

1. Admin Desa membuat pohon wilayah: Desa → Dusun → RW → RT → Dasawisma.
2. Admin Desa membuat akun kader untuk setiap Dasawisma dan akun pengurus untuk
   RT/RW/Dusun yang bertugas merekap.
3. Kader mengisi satu formulir keluarga; data anggota, kegiatan, kondisi rumah,
   Hatinya PKK, industri, dan peristiwa masuk ke satu basis data.
4. Pengurus RT/RW/Dusun membuka halaman Rekap, memilih jenjangnya, dan melihat
   angka seluruh Dasawisma di bawahnya tanpa menghitung ulang.
5. Admin Desa membuka Rekap tingkat Desa untuk melihat angka seluruh dusun.
6. Siapa pun yang berwenang dapat mengunduh workbook 31 sheet per Dasawisma;
   sheet rekap RT sampai Desa di dalam workbook itu terisi otomatis.

## 5. Perubahan yang diterapkan

1. Tambah kolom `users.wilayah_id` sebagai lingkup pengurus. `dasawisma_id`
   tetap dipakai untuk kader.
2. Tambah `User::idDasawismaTerlihat()` sebagai satu sumber aturan cakupan.
   Semua query keluarga, peristiwa, widget, ekspor, dan rekap memakai aturan
   yang sama.
3. Halaman Rekap diubah dari satu tabel per Dasawisma menjadi rekap berjenjang:
   pilih jenjang dan wilayah, lalu tampilkan baris per unit di bawahnya
   (Dusun → RW, RW → RT, RT → Dasawisma, Dasawisma → keluarga) beserta baris
   jumlah. Rekap ibu hamil dan kematian ditampilkan untuk lingkup yang sama.
4. Form pengguna menampilkan pilihan wilayah untuk peran Pengurus PKK.
5. Seeder wilayah memakai nama desa dan dusun yang nyata, dengan tiga kelompok
   Dasawisma Pergiwati di Dusun Ngronggi.

## 6. Mengapa bukan impor berkas lama

Berkas lama belum layak diimpor otomatis:

- Satu keluarga contoh disalin ke 17 sheet, sehingga impor langsung akan
  menghasilkan 17 keluarga kembar.
- Dua Dasawisma berisi workbook utuh yang belum dipecah, bukan enam berkas
  formulir.
- Rekap RT sampai Desa masih kosong, jadi tidak ada angka yang dapat dipindahkan.
- RT dan RW tidak tercatat, sehingga Dasawisma tidak dapat ditempatkan pada
  jenjang yang benar tanpa konfirmasi Admin Desa.

Yang disarankan: Admin Desa membuat pohon wilayah dan memasukkan keluarga
contoh secara manual lewat formulir. Bila kelak ada berkas yang sudah terisi
lengkap dan konsisten, impor dapat dibuat sebagai pekerjaan terpisah dengan
pemeriksaan duplikat dan pratinjau sebelum menyimpan.

## 7. Batas rancangan

- Tidak ada perubahan pada template 31 sheet, definisi umur `RekapService`, atau
  semantik peristiwa kehamilan.
- Tidak ada impor otomatis dari folder lama pada tahap ini.
- Rekap tetap dihitung saat diminta, bukan disimpan sebagai angka hasil ketikan.

## 8. Bukti penerapan

| Bagian | Berkas | Keadaan |
|---|---|---|
| Kolom lingkup pengurus | `database/migrations/2026_12_04_000001_lingkup_wilayah_pengguna.php` | `users.wilayah_id` nullable, terindeks |
| Aturan cakupan tunggal | `app/Models/User.php` | `idDasawismaTerlihat()` dan `bolehMelihatDasawisma()` |
| Rekap berjenjang | `app/Filament/Pages/RekapDasawisma.php` | Pilih jenjang dan wilayah; baris unit di bawahnya + jumlah cakupan |
| Tampilan rekap | `resources/views/filament/pages/rekap-dasawisma.blade.php` | Tabel lebar dan kartu ponsel, dua bagian (warga dan bumil) |
| Rekap per keluarga | `app/Services/RekapService.php` | `statistikBumilKeluarga()` dipakai ulang oleh rekap bumil semua jenjang |
| Form pengguna | `app/Filament/Resources/Penggunas/Schemas/PenggunaForm.php` | Pilihan wilayah untuk PENGURUS, pilihan Dasawisma untuk KADER |
| Seeder wilayah | `database/seeders/DatabaseSeeder.php` | 7 dusun, Dusun Ngronggi dengan Pergiwati 1–3; tanpa akun bawaan |
| Akun contoh | `database/seeders/DemoSeeder.php` | `admin/admin123`, `pengurus/pengurus123` (Dusun Ngronggi), `kader/kader123` (Pergiwati 1); hanya untuk latihan |
| Akun produksi | `app/Console/Commands/PasangDasawisma.php` | `php artisan dasawisma:pasang` membuat Admin Desa pertama dengan kata sandi pilihan operator |
| Batasan integritas | `database/migrations/2026_12_05_000001_constraint_integritas.php` | Nomor KK, NIK, dan nama wilayah unik; migrasi berhenti bila ada duplikat |
| Transaksi formulir | `app/Support/FormKeluarga.php` | Keluarga dan seluruh tabel anak ditulis dalam satu transaksi |
| Kunci properti rekap | `app/Filament/Pages/RekapDasawisma.php` | Lingkup kader/pengurus diperiksa ulang saat data dibaca |
| Cadangan | `app/Console/Commands/CadangkanDasawisma.php` | `dasawisma:cadangan` untuk MySQL/SQLite, dijadwalkan harian |

Hasil pemeriksaan:

- `php artisan test`: 41 tes lulus, 230 asersi.
- Halaman Rekap dibuka pada lebar 320, 360, 390, dan 1440 px tanpa overflow.
- Rekap Desa menampilkan seluruh dusun; Rekap Dusun menampilkan RW; Rekap RT
  menampilkan tiga Dasawisma; Rekap Dasawisma menampilkan keluarga dan total.
- Pengurus Dusun Ngronggi hanya melihat keluarga dan rekap di wilayahnya, dapat
  membuka halaman Keluarga, tetapi ditolak (403) pada halaman Pengguna.
- Kader yang mengubah properti `wilayahId` lewat peramban tetap dikembalikan ke
  Dasawisma sendiri (diuji pada `PanelDasawismaTest`).
- Kader hanya melihat Dasawisma Pergiwati 1, ditolak (403) pada halaman Pengguna.
- Admin Desa dapat membuka Pengguna, Wilayah, Keluarga, Rekap, dan Ekspor.
- Workbook 31 sheet: seluruh nilai sel identik sebelum dan sesudah optimasi;
  pemuatan keluarga untuk rekap kini satu kali, turun dari 181 menjadi 42 query
  pada data contoh.
- Tiga video tutorial per peran dibuat dari tangkapan layar dan narasi:
  `docs/tutorial-kader-dasawisma.mp4` (3 menit 45 detik),
  `docs/tutorial-pengurus-pkk.mp4` (3 menit 25 detik), dan
  `docs/tutorial-admin-desa.mp4` (4 menit 41 detik).
