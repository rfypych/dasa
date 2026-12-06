# Panduan Pengguna Pendataan Dasawisma

Panduan ini dipakai sehari-hari oleh tiga peran. Semua pekerjaan dilakukan di
satu alamat: `https://alamat-desa/admin` (lokal: `http://127.0.0.1:8010/admin`).

Video singkat per peran, bernarasi bahasa Indonesia dan memakai data contoh.
Kursor pada video bergerak menunjuk tombol yang harus ditekan, dan bagian yang
sedang dibahas diberi sorotan:

| Peran | Video |
|---|---|
| Kader Dasawisma | [tutorial-kader-dasawisma.mp4](tutorial-kader-dasawisma.mp4) |
| Pengurus PKK | [tutorial-pengurus-pkk.mp4](tutorial-pengurus-pkk.mp4) |
| Admin Desa | [tutorial-admin-desa.mp4](tutorial-admin-desa.mp4) |

## Sebelum mulai

- Gunakan akun sendiri. Jangan berbagi kata sandi.
- Pilih menu lewat daftar di kiri. Pada ponsel, tekan tombol garis tiga.
- Tombol **Simpan** berada di kaki formulir. Jangan menutup peramban sebelum
  muncul pemberitahuan bahwa data tersimpan.
- Data yang sudah diarsipkan tidak tampil pada daftar utama, tetapi dapat
  dibuka lewat filter **Status data → Arsip**.
- Bila muncul pesan “data sudah diubah pengguna lain”, muat ulang halaman lalu
  ulangi perubahan. Ini mencegah data saling menimpa.

---

# 1. Admin Desa

Admin Desa adalah peran tertinggi. Admin dapat melihat dan mengisi seluruh desa,
mengelola akun, wilayah, periode, dan cadangan.

## 1.1 Masuk dan mengenali layar

1. Buka alamat aplikasi.
2. Isi **Nama pengguna** dan **Kata sandi**, lalu tekan **Masuk**.
3. Layar pertama adalah **Dasbor**: jumlah keluarga, balita, pasangan usia subur,
   ibu hamil, lanjut usia, grafik sebaran umur, dan tabel keluarga terbaru.

Menu Admin Desa:

| Grup | Menu | Kegunaan |
|---|---|---|
| Pendataan | Keluarga | Daftar, tambah, ubah, arsipkan keluarga |
| Pendataan | Peristiwa | Kehamilan, kelahiran, kematian |
| Laporan | Ekspor workbook | Membuat Excel 31 sheet |
| Laporan | Rekap | Rekap berjenjang seluruh desa |
| Pengaturan | Wilayah | Desa, dusun, RW, RT, Dasawisma |
| Pengaturan | Pengguna | Akun admin, pengurus, kader |
| Pengaturan | Pengaturan | Identitas desa, periode, cadangan |

## 1.2 Mengisi identitas desa

1. Buka **Pengaturan → Pengaturan**.
2. Tekan **Ubah identitas desa**.
3. Isi nama aplikasi, nama desa, kecamatan, kabupaten, provinsi, nama Ketua
   TP PKK, dan nama Kepala Desa.
4. Tekan **Simpan**. Identitas ini muncul pada halaman dan workbook.

## 1.3 Menyiapkan wilayah

Urutan wajib: **Desa → Dusun → RW → RT → Dasawisma**. Satu desa hanya boleh ada
satu dan sudah dibuat saat pemasangan.

Halaman **Pengaturan → Wilayah** punya dua tampilan:

- **Bagan Struktur** (bawaan): memperlihatkan susunan bercabang. Buka atau tutup
  satu cabang, atau tekan **Buka semua**. Setiap baris memuat jumlah turunan dan
  keluarga yang terdata. Tanda kuning seperti **Belum ada RW** menandai cabang
  yang masih kosong.
- **Daftar**: tabel untuk mencari nama wilayah, menyaring jenjang, atau mengubah
  satu baris.

Cara menambah wilayah:

1. Buka **Pengaturan → Wilayah**.
2. Pada **Bagan Struktur**, cari baris induk yang tepat, lalu tekan
   **+ Tambah bawahan**. Jenjang anak dan wilayah induk terisi otomatis.
3. Isi **Nama wilayah** (contoh: `Ngronggi`, `01`, `Pergiwati 1`).
4. Tekan **Buat**.

Dari tampilan **Daftar**, tekan **Buat wilayah**, lalu pilih **Jenjang wilayah**
dan **Wilayah induk** secara manual.

Aturan:

- Dusun berada di bawah Desa.
- RW berada di bawah Dusun.
- RT berada di bawah RW.
- Dasawisma berada di bawah RT.
- Satu Dasawisma idealnya menaungi 10–20 rumah.
- Wilayah yang masih memiliki turunan atau keluarga tidak dapat dihapus.
- Jenjang tidak dapat diubah bila sudah memiliki turunan.
- Hanya Admin Desa yang dapat menambah, mengubah, atau menghapus wilayah.
  Pengurus PKK dapat membuka **Bagan Struktur** untuk memantau cabang di wilayah
  tugasnya, tetapi tidak melihat tombol perubahan. Kader tidak membuka halaman
  ini.

## 1.4 Membuat akun Pengurus dan Kader

1. Buka **Pengaturan → Pengguna**.
2. Tekan **Tambah pengguna**.
3. Isi nama lengkap dan nama pengguna (huruf, angka, titik, garis bawah).
4. Isi kata sandi minimal 8 karakter, memuat huruf dan angka.
5. Pilih peran:
   - **Pengurus PKK**: pilih **Wilayah tanggung jawab** (RT/RW/Dusun).
     Kosongkan hanya bila mengurus seluruh desa.
   - **Kader Dasawisma**: pilih **Kelompok Dasawisma**.
6. Tekan **Buat**.

Catatan:

- Nama pengguna tidak dapat diubah setelah akun dibuat.
- Admin dapat mengatur ulang kata sandi pengguna lain.
- Admin tidak dapat menghapus akunnya sendiri.
- Hanya Admin Desa yang dapat membuka menu Pengguna.

## 1.5 Menambah keluarga

1. Buka **Pendataan → Keluarga**.
2. Tekan **Tambah keluarga**.
3. Isi formulir lima langkah:

**Langkah 1 — Keluarga (Bagian A)**

- Kelompok Dasawisma.
- Nomor Kartu Keluarga (16 angka, boleh kosong bila belum ada).
- Nama kepala keluarga.
- Jumlah KK dalam rumah (biasanya 1).
- Alamat rumah.

**Langkah 2 — Anggota (Bagian B dan C)**

- Tekan **Tambah anggota keluarga** untuk setiap orang.
- Isi nama, NIK (boleh kosong untuk anak), jenis kelamin, tanggal lahir,
  status perkawinan, status dalam keluarga, agama, pendidikan, pekerjaan.
- Isi kegiatan PKK yang diikuti (arisan, posyandu, BKB, PAUD, koperasi, dll.).

**Langkah 3 — Rumah**

- Makanan pokok, jamban, sumber air, tempat sampah, saluran limbah,
  kriteria rumah, UP2K, dan usaha kesehatan lingkungan.

**Langkah 4 — Pekarangan**

- Isi Hatinya PKK (tanaman pekarangan) dan industri rumah tangga bila ada.
- Kosongkan baris yang tidak dipakai.

**Langkah 5 — Peristiwa**

- Catat kehamilan, kelahiran, atau kematian bila ada.
- Bila tidak ada, lanjut ke **Simpan**.

Tekan **Simpan** di akhir. Bila Nomor KK atau NIK sudah dipakai, aplikasi
menolak dan menampilkan pesan; periksa kembali isian.

## 1.6 Mengubah, mengarsipkan, dan mengunduh satu keluarga

1. Buka **Pendataan → Keluarga**, lalu tekan satu baris.
2. Di halaman rincian:
   - **Ubah data keluarga** untuk memperbaiki isian.
   - **Arsipkan** bila keluarga pindah/meninggal; data tidak hilang.
   - **Kembalikan dari arsip** bila diperlukan.
   - **Unduh Excel** untuk workbook 31 sheet keluarga tersebut.

Untuk mengarsipkan beberapa sekaligus: di daftar keluarga, centang beberapa
baris, lalu tekan **Arsipkan yang dipilih**.

## 1.7 Mencatat peristiwa

1. Buka **Pendataan → Peristiwa**.
2. Tekan **Tambah peristiwa**.
3. Pilih keluarga, jenis peristiwa, dan tanggal.
4. Isi bagian kelahiran atau kematian bila jenisnya sesuai.
5. Tekan **Buat**.

Peristiwa yang tanggalnya berada dalam **periode terkunci** tidak dapat
ditambah, diubah, atau dihapus. Buka kunci lebih dulu di Pengaturan.

## 1.8 Membaca rekap berjenjang

1. Buka **Laporan → Rekap**.
2. Pilih **Jenjang** (Desa, Dusun, RW, RT, Dasawisma).
3. Pilih **Wilayah**.
4. Tabel menampilkan unit tepat di bawah wilayah itu, lalu baris
   **Jumlah seluruh cakupan**.
5. Di bawah tabel ada rekap ibu hamil, kelahiran, dan kematian.

Angka dihitung ulang dari data setiap kali halaman dibuka. Tidak ada angka
rekap yang diketik manual. Bila angka terasa salah, perbaiki data keluarga atau
peristiwa; seluruh jenjang ikut terkoreksi.

## 1.9 Ekspor workbook 31 sheet

1. Buka **Laporan → Ekspor workbook**.
2. Pilih **Kelompok Dasawisma**.
3. Pilih **Tanggal acuan** (dipakai untuk umur dan tahun rekap).
4. Tekan **Unduh workbook**.
5. Berkas `.xlsx` terunduh. Buka dengan Excel/LibreOffice.

Isi workbook mengikuti templat resmi: formulir keluarga, data warga, kegiatan,
Hatinya PKK, industri, catatan keluarga, rekap Dasawisma/RT/RW/Dusun/Desa, dan
rekap ibu hamil. Sheet “cara pengisian” disalin apa adanya.

## 1.10 Periode dan kunci data

1. Buka **Pengaturan → Pengaturan**.
2. Tekan **Tambah periode**.
3. Isi nama, tanggal mulai, dan tanggal selesai.
4. Setelah pendataan selesai, tekan **Kunci** pada periode tersebut.
5. Bila perlu diperbaiki, tekan **Buka kunci**.

Selama periode yang sedang berjalan terkunci, perubahan keluarga dan peristiwa
ditolak. Tujuannya agar angka laporan tidak berubah setelah disahkan.

## 1.11 Cadangan

- Server membuat cadangan otomatis setiap malam.
- Admin dapat mengunduh cadangan terbaru lewat **Pengaturan → Unduh cadangan
  terbaru**.
- Simpan salinan di komputer/NAS lain, bukan hanya di server.
- Berkas cadangan memuat NIK dan data kesehatan; jangan dibagikan bebas.

---

# 2. Pengurus PKK

Pengurus PKK mengisi dan merekap wilayah yang ditugaskan: RT, RW, atau Dusun.
Pengurus hanya melihat keluarga dan Dasawisma di dalam wilayahnya.

## 2.1 Masuk dan memeriksa lingkup

1. Masuk dengan akun Pengurus PKK.
2. Dasbor dan daftar keluarga otomatis dibatasi ke wilayah tugas.
3. Menu **Pengguna** tidak tersedia; itu kewenangan Admin Desa.
4. Buka **Pengaturan → Wilayah** untuk memantau susunan wilayah tugas. Halaman
   ini hanya-baca: pilih **Bagan Struktur** untuk melihat cabang, lalu buka
   cabang yang perlu diperiksa. Tanda kuning seperti **Belum ada RW** atau
   **Belum ada Dasawisma** menunjukkan bagian yang belum lengkap. Tombol
   perubahan hanya muncul untuk Admin Desa.

## 2.2 Menambah dan mengubah keluarga

Langkahnya sama dengan Admin Desa (lihat 1.5), dengan dua perbedaan:

- **Kelompok Dasawisma** hanya berisi pilihan di wilayah tugas.
- Keluarga di luar wilayah tidak dapat dibuka, meskipun alamat halaman diketik
  langsung.

Bila perlu memindahkan keluarga ke Dasawisma lain, pastikan Dasawisma tujuan
masih di wilayah tugas. Bila tidak, minta Admin Desa yang memindahkan.

## 2.3 Rekap wilayah

1. Buka **Laporan → Rekap**.
2. Jenjang yang tersedia dimulai dari jenjang wilayah tugas.
   Contoh: Pengurus RW dapat memilih RW, RT, dan Dasawisma.
3. Pilih wilayah, lalu baca tabel dan baris jumlah.

Gunakan rekap ini untuk rapat PKK tingkat RT/RW/Dusun. Angkanya sama dengan
rekap Admin Desa karena dihitung dari basis data yang sama.

## 2.4 Ekspor workbook

Pengurus dapat mengekspor workbook untuk kelompok Dasawisma di wilayah tugas.
Langkahnya sama dengan Admin Desa (lihat 1.9).

## 2.5 Mengarsipkan keluarga

Pengurus dapat mengarsipkan keluarga di wilayahnya, satu per satu atau beberapa
sekaligus. Arsip bukan hapus; data tetap tersimpan dan dapat dikembalikan.

---

# 3. Kader Dasawisma

Kader mengisi satu kelompok Dasawisma. Kader tidak dapat membuka kelompok lain,
tidak dapat mengelola akun, dan tidak dapat mengubah wilayah.

## 3.1 Masuk

1. Masuk dengan akun Kader.
2. Menu yang tersedia: **Dasbor**, **Keluarga**, **Peristiwa**, **Rekap**.
3. Dasbor hanya menghitung keluarga di kelompok sendiri.

## 3.2 Mendata keluarga

1. Buka **Pendataan → Keluarga**.
2. Tekan **Tambah keluarga**.
3. Kelompok Dasawisma sudah terbatas pada kelompok sendiri.
4. Isi lima langkah seperti panduan Admin Desa (lihat 1.5).
5. Tekan **Simpan**.

Tips pengisian:

- Isi nama sesuai Kartu Keluarga.
- NIK boleh kosong untuk anak yang belum punya; jangan mengarang.
- Tanggal lahir harus benar karena umur menentukan balita, WUS, PUS, dan lansia.
- Catat kegiatan yang benar-benar diikuti, bukan yang seharusnya diikuti.
- Bila satu rumah dihuni beberapa KK, isi **Jumlah KK dalam rumah**.

## 3.3 Memperbaiki data

1. Buka daftar keluarga, tekan nama kepala keluarga.
2. Tekan **Ubah data keluarga**.
3. Perbaiki isian, lalu **Simpan**.

Bila muncul pesan bahwa data sudah diubah pengguna lain, muat ulang halaman.
Jangan memaksa menyimpan data lama.

## 3.4 Mencatat peristiwa

1. Buka **Pendataan → Peristiwa**.
2. Tekan **Tambah peristiwa**.
3. Pilih keluarga sendiri, jenis, tanggal, dan isian tambahan.
4. Tekan **Buat**.

Catat peristiwa segera setelah terjadi agar rekap ibu hamil dan kelahiran akurat.

## 3.5 Melihat rekap kelompok

1. Buka **Laporan → Rekap**.
2. Halaman langsung menampilkan **Dasawisma** sendiri.
3. Baris berisi keluarga; baris jumlah berisi total kelompok.
4. Bagian bawah menampilkan rekap ibu hamil, kelahiran, dan kematian.

## 3.6 Mengunduh Excel

Buka rincian keluarga, lalu tekan **Unduh Excel** untuk memperoleh workbook
31 sheet keluarga tersebut. Berguna untuk mencetak atau memeriksa isian.

---

# 4. Tanya jawab singkat

**Nomor KK ditolak.**
Nomor KK sudah dipakai keluarga lain. Cari keluarga tersebut lewat pencarian,
atau periksa kembali 16 angkanya.

**NIK ditolak.**
NIK sudah tercatat pada anggota lain. Satu orang hanya boleh muncul sekali.

**Keluarga tidak muncul di daftar.**
Periksa filter **Status data** (mungkin sedang melihat Arsip) dan filter
Dasawisma. Kader hanya melihat kelompok sendiri.

**Rekap kosong.**
Pastikan wilayah sudah lengkap, keluarga berstatus **Terdata**, dan tanggal
lahir anggota terisi.

**Tidak bisa menambah peristiwa.**
Tanggal tersebut berada di periode terkunci. Hubungi Admin Desa.

**Tidak bisa menghapus wilayah.**
Wilayah masih memiliki turunan, keluarga, atau akun kader. Pindahkan isinya
lebih dulu.

**Lupa kata sandi.**
Minta Admin Desa mengatur ulang lewat menu **Pengguna**. Tidak ada pemulihan
mandiri lewat email.

**Data salah setelah disimpan.**
Perbaiki lewat **Ubah data keluarga**. Bila periode sudah dikunci, minta Admin
Desa membuka kunci sementara.
