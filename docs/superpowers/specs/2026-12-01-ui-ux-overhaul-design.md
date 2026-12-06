# Rombak UI/UX Pendataan Dasawisma

Tanggal: 1–2 Desember 2026
Cakupan: seluruh halaman aplikasi (masuk, beranda, keluarga, formulir terpadu, rekap, ekspor, peristiwa, wilayah, pengguna, pengaturan, halaman galat).

## 1. Tujuan

Rombak ini tidak mengubah tujuan aplikasi: **satu formulir terpadu menjadi seluruh sheet workbook resmi TP PKK dan rekap berjenjang**. Yang diubah adalah cara kader mencapai tujuan itu.

Sasaran yang dipakai untuk menilai setiap keputusan tampilan:

1. Kader PKK berusia lanjut dapat menyelesaikan pendataan tanpa pelatihan panjang.
2. Tidak ada isian yang hilang saat validasi gagal, koneksi putus, atau halaman tertutup.
3. Semua halaman tetap berjalan luring di komputer desa, tanpa CDN, font internet, atau langkah build wajib.
4. Keluaran Excel tetap 31 sheet dan mengikuti urutan berkas resmi.

## 2. Pengguna dan konteks pemakaian

| Pengguna | Kebutuhan utama | Implikasi tampilan |
|---|---|---|
| Kader Dasawisma | Mengisi data satu keluarga dari awal sampai akhir, sering di rumah warga | Formulir panjang, peta bagian, simpan otomatis, sasaran sentuh besar |
| Admin Desa | Memeriksa, memperbaiki, mengarsipkan, mengunduh workbook, mengelola akun | Daftar dan tabel yang mudah dipindai, aksi jelas per baris |
| Pengurus RT/RW/Dusun | Melihat rekap dan mengunduh laporan | Angka besar, filter wilayah, keterangan asal angka |
| Pengguna baru | Masuk pertama kali | Halaman masuk sederhana, satu kolom, tanpa menu |

Konteks perangkat: komputer desa lama (Windows, Chrome/Edge versi lama), layar 1280×720, ponsel Android layar 5–6 inci, pencetakan lembar rekap. Karena itu:

- dasar huruf 18px, tinggi baris 1,55;
- sasaran sentuh utama minimal 56px, minimum mutlak 44px;
- tidak ada animasi atau transisi;
- tidak ada ketergantungan pada JavaScript untuk membaca isi (JS hanya mempercepat);
- tidak ada font, ikon, atau CSS dari internet.

## 3. Prinsip desain

1. **Satu halaman, satu alur.** Formulir keluarga tidak dipecah menjadi tab atau langkah tersembunyi. Delapan bagian (A–H) tampil berurutan dan dapat digulir.
2. **Peta, bukan menu.** Peta bagian A–H menempel di atas layar luas sebagai penunjuk posisi dan keadaan tiap bagian. Peta tidak menyembunyikan isian.
3. **Keadaan selalu terlihat.** Setiap bagian punya keadaan: kosong, terisi, salah, atau dihitung otomatis. Keadaan ditandai huruf, warna, dan teks, bukan warna saja.
4. **Kesalahan dekat dengan isian.** Ringkasan kesalahan di atas formulir dapat difokuskan dan setiap pesannya menaut ke medan yang salah; pesan yang sama juga muncul di bawah medan.
5. **Data tidak boleh hilang.** Isian disimpan otomatis sebagai draf; setelah validasi gagal, isian lama dipulihkan; tombol simpan tidak menonaktifkan pengiriman di tengah peristiwa submit.
6. **Tenang secara visual, formal.** Satu warna merek (hijau PKK), latar kertas hangat, garis rambut tipis, dan sudut komponen 4–6px (bukan pil). Tidak ada biru sekunder, gradien, bayangan tebal, kotak berlapis, atau dekorasi yang tidak membawa informasi.
7. **Tidak ada kejutan.** Tautan, tombol, dan label memakai kata kerja yang sama dengan yang dicetak pada workbook (mis. "Hatinya PKK", "Industri Rumah Tangga").

## 4. Sistem visual

### 4.1 Warna

| Token | Nilai | Pemakaian |
|---|---|---|
| `--warna-utama` | `#1f5a43` | Tombol utama, penanda bagian terisi, tautan aktif |
| `--warna-utama-gelap` | `#133c2c` | Hover/tekan tombol utama |
| `--warna-utama-terang` | `#eef4f0` | Latar lembut, lencana berhasil, huruf bagian |
| `--warna-teks` | `#1e1c19` | Teks utama |
| `--warna-teks-redup` | `#625d54` | Keterangan, bantuan, satuan |
| `--warna-latar` | `#faf9f6` | Latar halaman (kertas hangat) |
| `--warna-permukaan` | `#ffffff` | Kartu, kepala halaman, bilah simpan |
| `--warna-garis` | `#d9d5cb` | Garis kartu dan medan |
| `--warna-garis-tipis` | `#e9e6de` | Garis pemisah di dalam kartu |
| `--warna-aksi` | `#1f5a43` | Tautan dan fokus |
| `--warna-bahaya` | `#a02b2b` | Kesalahan, aksi merusak |
| `--warna-peringatan` | `#7a4b12` | Peringatan, arsip |
| `--warna-berhasil` | `#1f5a43` | Status tersimpan/terdata |

Kontras teks utama terhadap putih 16,9:1; teks redup 6,2:1; putih di atas hijau 7,6:1. Semua pasangan yang dipakai untuk teks lulus WCAG AA.

Fokus memakai satu cincin hijau 3px dengan jarak 2px dari komponen. Di dalam wadah yang dapat bergulir (mis. tabel), cincin digambar ke dalam agar tidak terpotong wadah gulir.

### 4.2 Huruf

- Keluarga huruf: **Atkinson Hyperlegible** (400 dan 700), disimpan di `public/fonts/` dan dimuat dengan `@font-face`. Tidak ada permintaan ke internet.
- Cadangan: Segoe UI, Tahoma, Verdana, sans-serif.
- Dasar 18px; teks kecil 0,95–1rem; judul halaman 1,85rem; judul bagian 1,4rem.
- Angka rekap memakai `font-variant-numeric: tabular-nums` agar sejajar saat dibandingkan.
- Lebar baca teks panjang dibatasi 64ch.

### 4.3 Ukuran dan jarak

- Skala jarak: 0,25 / 0,5 / 0,75 / 1 / 1,5 / 2 / 3 rem.
- Radius: 10px untuk kartu dan blok anggota, 8px untuk medan dan tombol.
- Tinggi tombol dan medan: 56px; tombol kecil minimum 48px.
- Garis kartu dan tabel 1px; garis penanda halaman aktif 3px. Tidak ada bayangan kartu.

### 4.4 Ikon

Ikon digambar sebagai SVG Lucide dan dipetakan di `app/Support/Ikon.php`, lalu dirender melalui `<x-ikon nama="..." />`. Ikon dekoratif selalu `aria-hidden`; tombol yang hanya berisi ikon wajib punya `aria-label`. Tidak ada emoji sebagai ikon struktural.

## 5. Kerangka halaman

```
[ Lompat ke isi halaman ]
[ Pita instansi: Pemerintah Kabupaten X | Kecamatan Y · Desa Z ]
[ Kepala: lambang + nama aplikasi + program | nama pengguna + Keluar ]
[ Navigasi: Beranda | Pendataan | Laporan | Pengelolaan ]
[ Isi halaman ]
[ Kaki: identitas pemerintahan · keterangan aplikasi luring · hak cipta ]
```

- Pita instansi berwarna hijau tua setinggi ±30–32px: nama kabupaten di kiri, kecamatan dan desa di kanan, huruf 0,78rem tebal tanpa huruf kapital semua. Di bawah 576px kecamatan dilepas agar tidak terpotong; di bawah 400px ukuran huruf turun sedikit.
- Kepala berwarna putih dengan garis bawah 1px, lambang hijau kecil, nama aplikasi 1,08rem, dan subjudul program "Dasawisma TP PKK".
- Kaki memuat baris identitas resmi (Pemerintah Desa, Kecamatan, Kabupaten), keterangan bahwa data tersimpan luring, dan hak cipta pemerintah desa.
- Navigasi berupa satu baris tautan teks tanpa pil. Label kelompok dibacakan pembaca layar dan dipisahkan garis rambut. Halaman aktif ditandai teks hijau dan garis bawah 3px.
- Di bawah 1200px navigasi dibungkus menjadi dua sampai empat baris pendek sehingga setiap tujuan terlihat tanpa geseran: ±99px pada 768px, ±148px pada 375px, ±198px pada 320px. Identitas pengguna disembunyikan; tombol `Keluar` tetap terlihat.
- `Lompat ke isi halaman` adalah tautan pertama yang terlihat saat fokus papan ketik.
- Tombol `Kembali ke atas` muncul setelah menggulir 600px, kecuali di ponsel.

## 6. Formulir keluarga

### 6.1 Susunan

| Bagian | Isi | Sumber data |
|---|---|---|
| A | Keluarga dan wilayah | `keluarga` |
| B | Data setiap anggota | `anggota[]` |
| C | Kegiatan warga | `anggota[].kegiatan[]` |
| D | Ringkasan keluarga | dihitung otomatis |
| E | Keadaan rumah | `keluarga` |
| F | Hatinya PKK | `hatinya[]` |
| G | Industri rumah tangga | `industri[]` |
| H | Peristiwa ibu, bayi, balita | `peristiwa[]` |

Setiap bagian adalah blok datar dengan judul, penjelasan singkat, lalu isian; bagian dipisahkan garis rambut 1px, bukan kartu bertumpuk. Blok setiap anggota keluarga memakai kotak putih bertepi tipis agar batas antaranggotanya jelas. Bagian yang boleh kosong (F, G, H) menyatakan hal itu pada keterangannya dan menampilkan kalimat "boleh dikosongkan" selama belum ada baris.

### 6.2 Peta bagian dan kemajuan

- Peta berisi delapan penanda: huruf + nama pendek (Keluarga, Anggota, Kegiatan, Ringkasan, Rumah, Hatinya, Usaha, Peristiwa).
- Keadaan penanda: `kosong` (teks redup), `terisi` (hijau), `salah` (merah), `otomatis` (abu-abu, untuk bagian D).
- Kemajuan menghitung bagian yang dapat diisi (7, karena D otomatis) dan menampilkan "Sudah terisi N dari 7 bagian" beserta bilah tipis.
- Pilihan bawaan (mis. "Tidak" pada kegiatan) dicatat saat halaman dimuat agar tidak dihitung sebagai isian baru.
- Peta menempel di atas layar lebar. Lompatan ke bagian memakai `scroll-padding-top: 9rem` pada akar halaman, ditambah kelas `ada-peta` dari JavaScript sebagai cadangan peramban lama.
- Di bawah 1200px peta tidak menempel (agar tidak menutupi isian saat papan ketik terbuka) dan hanya menampilkan huruf A–H dalam satu baris setinggi ±64px; kedelapan tujuan selalu muat tanpa terpotong, dan nama lengkap tetap dibacakan dari `aria-label`. Nama bagian muncul kembali pada layar 1200px ke atas.

### 6.3 Bilah simpan

- Menempel di bawah layar; berisi tombol simpan, tombol batal, dan status draf.
- Tombol simpan memakai atribut `form` sehingga tetap bekerja walau berada di luar `<form>`.
- Saat dikirim, teks berubah menjadi "Menyimpan, mohon tunggu…" dan `aria-busy="true"`; tombol tidak dinonaktifkan di tengah peristiwa submit.
- Status draf memakai `aria-live="polite"`: diam, tersimpan (dengan jam), atau gagal.
- Di ponsel bilah menjadi dua kolom (Simpan + Batal) dengan status satu baris kecil, tingginya ±95px.

### 6.4 Draf dan pemulihan

- Draf disimpan ke server setiap 30 detik dan saat halaman ditinggalkan, memakai `DrafFormulir`.
- Draf yang lebih baru dari data tersimpan dimuat kembali; halaman menampilkan pemberitahuan bahwa isian berasal dari draf.
- Setelah validasi gagal, `old()` dipakai lebih dulu, lalu draf, lalu data model.
- Draf dihapus setelah penyimpanan berhasil.

### 6.5 Kesalahan validasi

- Formulir memakai `novalidate`; validasi dilakukan server agar semua pesan berbahasa Indonesia.
- Ringkasan kesalahan (`role="alert"`, `tabindex="-1"`) langsung difokuskan setelah halaman dimuat.
- Setiap pesan menaut ke `#medan-...` atau `#bagian-...`; tautan tanpa sasaran dilepas oleh JavaScript.
- Medan yang salah mendapat `aria-invalid="true"`, `aria-describedby` ke pesan, dan garis merah 2px.
- Pesan tingkat kelompok (mis. "Belum ada anggota keluarga yang diisi") diarahkan ke Bagian B.

## 7. Halaman lain

- **Beranda**: satu panel angka ringkas (kelompok, keluarga, ibu hamil, balita), langkah berikutnya berupa tautan besar, tabel peristiwa terakhir.
- **Daftar keluarga**: pencarian nama/KK + filter kelompok, tabel dengan lencana status dan tautan Lihat/Ubah. Di bawah 992px tabel berubah menjadi daftar kartu bertumpuk (nama dan status di atas, lalu nomor KK, kelompok, jumlah anggota, dan tombol setinggi 48px) sehingga tidak ada kolom yang perlu digeser.
- **Rincian keluarga**: ringkasan angka, tabel anggota, Hatinya, industri, dan peristiwa; aksi Ubah, unduh workbook keluarga, catat peristiwa, arsipkan.
- **Rekap**: filter wilayah dan tanggal, panel angka, tabel ringkasan lengkap, rincian per wilayah bawahan.
- **Ekspor**: pilih kelompok dan tanggal; penjelasan isi workbook di sebelahnya.
- **Peristiwa**: pencarian keluarga dan tabel keluarga dengan tombol Catat Peristiwa.
- **Wilayah**: kartu per jenjang (Desa, Dusun, RW, RT, Dasawisma) dengan ubah nama dan hapus.
- **Pengguna**: daftar akun, peran, wilayah; formulir tambah dan ubah di dalam `<details>`.
- **Pengaturan**: identitas desa dan nama pengurus; satu kartu per kelompok pengaturan.
- **Masuk**: satu kartu tengah, dua medan, dua kotak centang, satu tombol.
- **Halaman galat** (403, 404, 419, 500, 503): memakai tata letak tanpa basis data dan tanpa sesi, dengan jalan kembali ke beranda.

## 8. Keadaan khusus

| Keadaan | Tampilan |
|---|---|
| Kosong | Teks redup tanpa kotak dekoratif, satu ikon kecil, satu kalimat penjelas, satu aksi |
| Memuat | Teks "Menyimpan, mohon tunggu…" pada tombol; tidak ada pemutar berputar |
| Berhasil | Pesan hijau di atas isi, `role="status"` |
| Gagal | Pesan merah di atas isi, `role="alert"` |
| Draf | Pemberitahuan kuning dengan tombol periksa |
| Diarsipkan | Lencana peringatan pada daftar dan rincian |
| Cetak | Kepala, navigasi, peta, bilah simpan, dan paginasi disembunyikan; garis menjadi hitam |

## 9. Aksesibilitas

Diperiksa dengan Lighthouse pada halaman formulir sebelum penyegaran visual: **Accessibility 100**, Best Practices 100. Setelah penyegaran, pasangan warna, cincin fokus, dan ukuran sasaran diperiksa ulang secara manual; semua tetap memenuhi ambang yang sama.

- Satu `h1` per halaman, urutan judul tanpa lompatan.
- Semua medan punya `<label for>`; kelompok radio/centang memakai `<fieldset>` + `<legend>`.
- Fokus terlihat di semua elemen interaktif, termasuk tautan lewati.
- Kesalahan tidak disampaikan lewat warna saja: ada ikon, teks, dan tautan.
- `aria-current="page"` pada navigasi; `aria-busy` pada tombol simpan; `aria-live` pada status draf.
- Animasi dimatikan juga saat `prefers-reduced-motion`; gulir halus Bootstrap dimatikan.
- Tabel memakai `<caption>` (boleh tersembunyi secara visual) dan `scope` pada header.

## 10. Batasan luring dan tanpa build

- Bootstrap CSS/JS disajikan dari `public/vendor/bootstrap/`.
- Font disajikan dari `public/fonts/`.
- Tidak ada `@vite`, tidak ada Tailwind saat runtime. `resources/css/app.css` dan `resources/js/app.js` tidak dipakai oleh tata letak.
- Halaman galat tidak memakai basis data, sesi, atau aset yang memerlukan aplikasi hidup.
- `config/view.php` memakai `storage/framework/tampilan` secara bawaan agar berkas cache lama yang terkunci tidak menghalangi; nilai itu masih dapat ditimpa lewat `VIEW_COMPILED_PATH` bila perlu.

## 11. Peta berkas

| Berkas | Peran |
|---|---|
| `public/css/tema-lansia.css` | Seluruh sistem visual, tata letak, cetak, dan aturan layar kecil |
| `resources/views/layouts/app.blade.php` | Kepala, navigasi, pesan, kaki, skrip dasar |
| `resources/views/layouts/galat.blade.php` | Tata letak halaman galat tanpa basis data |
| `resources/views/keluarga/formulir.blade.php` | Formulir A–H, peta, bilah simpan, draf, baris dinamis |
| `resources/views/keluarga/_blok_anggota.blade.php` | Blok satu anggota |
| `resources/views/keluarga/_blok_kegiatan.blade.php` | Blok kegiatan satu anggota |
| `resources/views/keluarga/_baris_usaha.blade.php` | Baris Hatinya/industri |
| `resources/views/keluarga/_baris_peristiwa.blade.php` | Baris peristiwa dan kelompok isiannya |
| `resources/views/components/` | Isian, pilganda, ya-tidak, tanggal, ringkasan kesalahan, kartu angka, keadaan kosong, lencana, ikon |
| `app/Support/Ikon.php` | Peta ikon Lucide |
| `app/Support/Medan.php` | Nama medan → kunci kesalahan → id |
| `lang/id/` | Pesan validasi, atribut, auth, paginasi |
| `tests/Feature/TampilanTest.php` | Semua halaman dapat dirender untuk kader dan admin, termasuk halaman galat |
| `tests/Feature/EksporWorkbookTest.php` | Workbook tetap 31 sheet dan dapat diunduh |

## 12. Verifikasi

- `./php/php.exe artisan test` — 16 uji lulus, 79 asersi.
- Lighthouse halaman formulir (sebelum penyegaran visual) — Accessibility 100, Best Practices 100; satu-satunya temuan SEO adalah meta description (sudah ditambahkan).
- Pemeriksaan manual di peramban setelah penyegaran: 1920×900, 1280×900, 768×1024, 390×844, 375×812, dan 320×720.
  - Sebelas halaman (beranda, daftar keluarga, formulir, rincian, rekap, ekspor, peristiwa, pengguna, wilayah, pengaturan, masuk) diukur pada 320, 360, 375, 768, 1024, 1280, dan 1920px — 77 pemeriksaan: `scrollWidth` tidak pernah melebihi lebar layar.
  - Pita instansi setinggi 30–32px dan tidak pernah terpotong: 576px ke atas memuat kecamatan dan desa, di bawahnya hanya desa. Halaman galat memakai pita netral "Pendataan Dasawisma / TP PKK" karena tidak boleh menyentuh basis data.
  - Navigasi dibungkus di bawah 1200px: 3 baris/148px pada 375px, 4 baris/198px pada 320px, 2 baris/99px pada 768px; tidak ada tujuan yang terpotong atau tersembunyi.
  - Peta bagian menampilkan huruf A–H saja di bawah 1200px (64px, satu baris, tanpa geseran); nama bagian kembali pada 1200px ke atas tanpa terpotong. `aria-label` tiap tautan tetap menyebut huruf dan nama bagian.
  - Daftar keluarga berubah menjadi kartu bertumpuk di bawah 992px; tombol Lihat/Ubah setinggi 48px dan tidak ada geseran horizontal pada tabel.
  - Kepala halaman di 320px tetap satu baris: nama aplikasi dan identitas desa dipotong dengan elipsis, tombol Keluar tetap utuh.
  - Lompatan dari ringkasan kesalahan mendarat di bawah peta; fokus berpindah ke ringkasan setelah validasi gagal. `scroll-padding-bottom: 7rem` menjaga medan yang difokuskan tetap di atas bilah simpan.
  - Menambah/menghapus baris anggota, kegiatan, Hatinya, industri, dan peristiwa bekerja; keterangan "belum ada" muncul kembali saat daftar kosong.
  - Kotak centang pada halaman masuk dan pengaturan sejajar dengan labelnya (margin bawaan Bootstrap direset eksplisit).
  - Bilah simpan ponsel setinggi 95px dan tidak menutupi medan terakhir yang difokuskan; status draf dibawa kalimat, bukan titik berwarna.
  - Kontras terukur: teks redup 6,21:1 pada latar, hijau 8,07:1 pada putih, peringatan 6,63:1, bahaya 6,46:1.
  - `detect.js` (unslop-anything) pada `resources/views` dan `public/css`: 34 berkas, 0 temuan.
- Pemeriksaan luring: tidak ada permintaan ke domain luar pada halaman mana pun.

## 13. Keputusan yang sengaja tidak diambil

- **Tidak memakai Tailwind/Vite saat runtime.** Menambah langkah build akan menyulitkan pemasangan di komputer desa.
- **Tidak memakai CDN font atau ikon.** Aplikasi harus tetap utuh tanpa internet.
- **Tidak memecah formulir menjadi beberapa halaman.** Kader harus dapat melihat seluruh isian dan berpindah bagian tanpa kehilangan konteks.
- **Tidak menyembunyikan bagian di balik menu.** Satu-satunya hal yang dapat dibuka-tutup adalah rincian akun di halaman pengguna dan kelompok isian peristiwa yang tidak relevan.
- **Tidak menghapus data contoh.** Seeder tetap dipakai untuk pelatihan dan uji.
