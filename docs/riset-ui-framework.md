# Riset Framework UI/UX Modern untuk Pendataan Dasawisma

Tanggal: 2 Desember 2026
Cakupan: penelitian, belum ada perubahan kode aplikasi.

## Ringkasan

Rekomendasi utama: **jangan mengganti framework**. Aplikasi ini sudah punya fondasi yang lebih baik daripada kebanyakan proyek Laravel: Bootstrap 5.3 (prebuilt, tanpa build step), satu file tema sendiri yang rapi, font lokal, dan tanpa CDN. Yang membuat UI terasa "modern dan ramah" bukan merek framework, melainkan pola interaksi formulir. Karena itu langkah paling menguntungkan adalah:

1. upgrade Bootstrap 5.3.8 → 5.3.9 dan **buang** `bootstrap.bundle.min.js` yang ternyata tidak dipakai (23,8 KB gzip);
2. adopsi pola formulir pemerintah yang sudah teruji (GOV.UK Design System dan USWDS) ke komponen yang sudah ada;
3. modernkan CSS dengan fitur native (`@layer`, `dialog`, `:user-invalid`, container query) tanpa dependensi baru.

Kalau tetap ingin berganti framework, kandidat paling masuk akal adalah **GOV.UK Frontend 6.3.0** — bukan Tailwind/daisyUI, karena keduanya menuntut build step yang sengaja dihindari proyek ini.

**Soal shadcn/ui:** itu sistem distribusi komponen paling maju saat ini (CLI v4, Base UI sebagai default sejak Juli 2026, dukungan Radix dan React Aria), tetapi ia berbicara dalam bahasa React — termasuk di Laravel, yang jalurnya lewat React starter kit + Inertia. Memasangnya berarti mengganti lapisan view, bukan menambah stylesheet. Rinciannya di §4.7.


---

## 1. Kondisi teknis saat ini (terukur)

| Komponen | Berkas | Ukuran | Catatan |
|---|---|---|---|
| Bootstrap | `public/vendor/bootstrap/css/bootstrap.min.css` | 232.111 B (31,1 KB gzip) | versi 5.3.8, semua komponen |
| Bootstrap JS | `public/vendor/bootstrap/js/bootstrap.bundle.min.js` | 80.496 B (23,8 KB gzip) | **tidak dipakai**: 0 atribut `data-bs-*`, 0 `new bootstrap.*` |
| Tema sendiri | `public/css/tema-lansia.css` | 2.016 baris, 8,5 KB gzip | token warna/jarak, target 56px, cetak, reduced-motion |
| Font | `public/fonts/atkinson-*.woff2` | lokal | tanpa Google Fonts/CDN |
| View | 34 berkas Blade | — | 12 berkas berisi `<form>` |
| Build | `vite.config.js` ada, tetapi `@vite` hanya dipakai `welcome.blade.php` | — | produksi tidak butuh Node |

Total CSS yang benar-benar dikirim ke kader: sekitar **39,6 KB gzip** (Bootstrap + tema). Ini sudah ringan untuk jaringan desa. Jadi masalahnya bukan ukuran aset, melainkan:

- Bootstrap JS ikut diunduh padahal tidak ada satu pun komponen JS Bootstrap yang dipakai;
- 232 KB CSS Bootstrap sebagian besar tidak terpakai (hanya grid, reboot, tabel, tombol, form, alert, nav yang dipakai);
- aturan aksesibilitas masih tersebar di banyak selector, belum memakai cascade layer sehingga mudah bentrok saat menambah komponen.

---

## 2. Kriteria penilaian

Kriteria diambil dari batasan nyata aplikasi, bukan selera desain.

| Kriteria | Bobot | Alasannya |
|---|---|---|
| Tanpa build step, tanpa CDN | 25% | Server desa sering tanpa Node/npm dan tanpa internet stabil |
| Pola formulir & aksesibilitas | 25% | Pengguna kader lansia, formulir 8 bagian, error harus mudah ditemukan |
| Biaya migrasi | 20% | 34 view, 12 form, 31 sheet Excel tidak boleh berubah |
| Ukuran & kinerja | 10% | Perangkat kelas bawah, jaringan lambat |
| Lisensi & keberlanjutan 2026 | 10% | Aplikasi pemerintah, tidak boleh bergantung proyek mati |
| Ekosistem & dokumentasi | 10% | Perawatan jangka panjang oleh tim kecil |

Aturan UX dari katalog `ui-ux-pro-max` yang relevan: target sentuh minimal 44×44 px, jarak antar target minimal 8 px, teks isi minimal 16 px. Aplikasi ini sudah melewatinya (18 px, target 56 px), jadi keunggulan framework baru di area itu kecil.

---

## 3. Kandidat per Desember 2026

Semua versi dan status dicek dari dokumentasi resmi pada 2 Desember 2026.

| Framework | Versi | Lisensi | Butuh build? | Ukuran | Nilai untuk aplikasi ini |
|---|---|---|---|---|---|
| **Bootstrap** | 5.3.9 (11 Nov 2026) | MIT | Tidak (file prebuilt) | 31 KB gzip CSS | **Sudah dipakai.** Grid + form + tabel matang, dokumentasi luas |
| Bootstrap | 6.0.0-alpha.2 | MIT | Tidak | — | Punya dialog, datepicker, OTP, chip native; masih alpha, jangan untuk produksi |
| **GOV.UK Frontend** | 6.3.0 (Jun 2026) | MIT (kode) | Tidak (dist siap pakai) | sedang | **Pola formulir pemerintah terbaik**: error summary, hint, summary list |
| **USWDS** | 3.14.0 | public domain | Ya untuk kustomisasi | besar (47 komponen) | Pola "memorable date", validasi, step indicator; identitas AS |
| Tailwind CSS | 4.3 | MIT | **Ya** (Play CDN khusus dev) | — | Utility-first, butuh pipeline; tidak cocok dengan batasan |
| daisyUI | 5.8.3 | MIT | Ya (plugin Tailwind) | 50 KB (CDN penuh) | Komponen siap pakai, tetapi CDN-nya menjalankan Tailwind di browser |
| Pico CSS | 2.1.1 | MIT | Tidak | ~10 KB gzip | **Diarsipkan**: v2.1.1 adalah rilis terakhir |
| Beer CSS | 5.0.3 | MIT | Tidak | 14,5 KB brotli | Material 3 tanpa build; butuh JS + ikon Material |
| Web Awesome | 3.15.0 | inti gratis, ada paket Pro | Tidak (`dist-cdn`) | sedang–besar | Web component aksesibel; shadow DOM menyulitkan tema global |
| Open Props | 1.7.23 | MIT | Tidak | 4,0 KB brotli | Hanya token CSS, bukan komponen |
| **shadcn/ui** | CLI v4, Base UI 1.6 (default sejak Jul 2026) | MIT | **Ya** (React + Tailwind v4 + bundler) | tergantung build | Sistem distribusi komponen terbaik saat ini; tetapi React-only |
| BlatUI (port shadcn untuk Blade) | 1.x (Des 2026) | MIT | Ya (Tailwind v4) + Alpine | kecil–sedang | shadcn asli untuk Blade+Alpine; proyek muda |

---

## 4. Analisis

### 4.1 Tailwind 4 dan daisyUI 5: paling modern, paling tidak cocok

Tailwind memang standar industri utility-first sekarang, dan daisyUI memberi komponen di atasnya. Masalahnya satu: keduanya lahir untuk pipeline build. Dokumentasi Tailwind menyatakan Play CDN "designed for development purposes only, and is not intended for production". CDN daisyUI pun memuat `@tailwindcss/browser` yang mengompilasi CSS di peramban pengguna — beban CPU di HP kader dan hasil yang tidak deterministik.

Katalog `ui-ux-pro-max` untuk stack Laravel juga merekomendasikan Tailwind via Vite. Rekomendasi itu benar untuk proyek baru, tetapi bertabrakan langsung dengan keputusan proyek ini: tanpa build step. Mengadopsinya berarti menambah Node, pipeline, dan langkah deploy di server desa — biaya operasional yang jauh lebih besar daripada manfaat visualnya.

**Putusan: tidak.**

### 4.2 Pico CSS: sudah tutup

Pico adalah pilihan klasik untuk "HTML semantik tanpa kelas", dan dulu masuk daftar pendek. Namun situs resminya kini menyatakan: *"Pico CSS is no longer maintained. v2.1.1 is the final release."* Repositori diarsipkan. Untuk aplikasi pemerintah yang harus hidup 5–10 tahun, ini gugur otomatis.

**Putusan: tidak.**

### 4.3 GOV.UK Frontend dan USWDS: acuan pola, bukan pengganti langsung

Dua design system pemerintah ini paling relevan dengan isi aplikasi: formulir panjang, pengguna awam, konsekuensi hukum jika data salah.

Yang bisa diambil tanpa migrasi:

- **Error summary** di atas formulir, setiap butir menaut ke isi yang salah. Aplikasi sudah punya `resources/views/components/ringkasan-kesalahan.blade.php`; pola GOV.UK menambahkan fokus otomatis ke ringkasan saat gagal simpan.
- **Hint text** satu kalimat pendek di atas isian, bukan placeholder. GOV.UK melarang placeholder sebagai pengganti label karena hilang saat mengetik dan kontrasnya sering gagal WCAG.
- **Label sebagai heading** saat satu halaman hanya berisi satu pertanyaan; untuk halaman 8 bagian, gunakan daftar bagian yang bisa dilompati (aplikasi sudah punya peta bagian).
- **Summary list** untuk halaman ringkasan keluarga (sudah ada), dengan tautan "Ubah" per baris.
- **`autocomplete`** pada isian identitas (nama, alamat, tanggal lahir, telepon). Ini bukan hiasan: WCAG 2.2 kriteria 1.3.5 mewajibkannya untuk input purpose yang relevan.
- **Hindari `maxlength`** yang memotong tanpa umpan balik; batasi lewat validasi setelah normalisasi.

USWDS menambahkan pola **memorable date** (tiga isian: bulan, tanggal, tahun) yang lebih ramah lansia daripada datepicker. Aplikasi saat ini memakai input tanggal native — perlu diuji dengan pengguna, karena datepicker native di Android bisa membingungkan.

Kenapa tidak dipakai sebagai framework penuh:

- GOV.UK: identitas visual sangat khas layanan Inggris; font GDS Transport tidak bebas dipakai di luar domain gov.uk; tidak ada sistem grid utilitas.
- USWDS: 47 komponen, butuh build untuk kustomisasi settings, dan identitasnya Amerika.

**Putusan: jadikan acuan pola, bukan dependensi.**

### 4.4 Beer CSS dan Web Awesome: modern, tetapi salah bentuk

**Beer CSS 5.0.3** menarik: Material 3, MIT, mengklaim "no build steps", hanya 14,5 KB brotli. Tetapi komponen interaktifnya bergantung pada JS module dan ikon Material; estetika Material 3 (sudut membulat besar, elevation, riak sentuh) kurang cocok dengan kesan resmi pemerintahan desa. Untuk formulir padat, Material juga cenderung memakai ruang lebih banyak.

**Web Awesome 3.15.0** adalah penerus Shoelace, aksesibilitasnya serius, dan menyediakan `dist-cdn` untuk self-host tanpa build. Namun semua komponennya custom element dengan shadow DOM: CSS global `tema-lansia.css` tidak menembus shadow DOM, `old()`/error bag Laravel harus dioper lewat atribut, dan setiap halaman mendapat lapisan JS tambahan. Untuk 12 formulir server-rendered, ini menambah kerumitan tanpa manfaat yang sebanding.

**Putusan: tidak untuk sekarang. Beer CSS layak diprototipekan hanya jika suatu saat ingin tampilan Material.**

### 4.5 Bootstrap 6: pantau, jangan pakai

Bootstrap 6.0.0-alpha.2 sudah membawa dialog, drawer, datepicker, OTP input, chip, dan combobox — persis komponen yang sekarang ditulis manual. Tetapi statusnya alpha dan API-nya masih berubah. Aplikasi pemerintah bukan tempat untuk alpha. Rencana yang wajar: tetap di 5.3.x, evaluasi 6.0 saat beta/stable (perkiraan 2027), dan jangan menulis kode yang mengunci diri ke API internal 5.3.

### 4.6 Open Props: pelengkap, bukan pengganti

Open Props 1.7.23 (MIT, 4 KB brotli) berisi token: warna OKLCH, skala jarak, shadow, easing, font stack. Aplikasi sudah punya token sendiri di `:root` (`--warna-utama`, `--jarak-4`, dan seterusnya). Menambah Open Props berarti dua sistem token yang harus dijaga sinkron. Manfaatnya kecil.

**Putusan: tidak dipasang; pakai sebagai referensi penamaan/skala bila perlu.**

### 4.7 shadcn/ui: yang paling maju, dan justru paling jauh dari bentuk aplikasi ini

Pertanyaan yang wajar: kalau mencari yang paling baru, kenapa bukan shadcn? Jawaban singkat: **kualitasnya bukan masalah — bentuknya yang tidak cocok.** shadcn adalah sistem distribusi komponen terbaik yang ada sekarang, tetapi ia berbicara dalam bahasa React.

#### Apa shadcn itu sebenarnya (Desember 2026)

Dokumentasi resminya membuka dengan kalimat: *"This is not a component library. It is how you build your component library."* Yang dijual bukan paket NPM, melainkan lima prinsip: kode terbuka yang boleh diubah, antarmuka komponen yang seragam, distribusi lewat registry + CLI, default yang enak dipakai, dan siap dibaca agen AI.

Perkembangan terakhir yang membuatnya terlihat "paling baru":

- **CLI v4** (6 Mar 2026): `--preset` yang mengemas warna, font, radius, dan ikon jadi satu kode; `shadcn/skills` untuk agen; dry run; template monorepo.
- **Base UI jadi default** (2 Jul 2026). Pengganti Radix dari tim yang sama, versi 1.6.0, 6 juta unduhan mingguan. Radix tidak dihapus — `npx shadcn init -b radix` tetap jalan. Ini keputusan yang matang, bukan tren.
- **React Aria sebagai basis ketiga** (17 Jul 2026), untuk yang butuh aksesibilitas paling ketat.
- **`cn` sebagai paket** (3 Sep 2026): satu dependensi menggantikan `clsx` + `tailwind-merge`.
- **`shadcn eject`** (31 Mei 2026): CSS bersama bisa di-inline dan dependensi `shadcn` dibuang.
- **Typeset**: satu berkas CSS untuk tipografi HTML/markdown.

Jadi secara rekayasa, ini memang yang paling depan. Masalahnya ada di tiga hal yang tidak bisa ditawar oleh dokumentasinya sendiri.

#### Penghalang 1: bahasa komponennya React, termasuk di Laravel

Halaman instalasi Laravel di dokumentasi resmi tidak menawarkan jalur Blade sama sekali:

> "The shadcn CLI does not scaffold a new Laravel app. Start by creating a Laravel app with the **React starter kit**, then choose how you want to configure shadcn/ui."

Komponennya mendarat di `resources/js/components/ui/switch.tsx`, lalu diimpor sebagai `@/components/ui/switch`. Halaman Forms-nya bahkan berjudul *"Build forms with React and shadcn/ui"* dan hanya menawarkan React Hook Form, TanStack Form, atau Formisch.

Artinya "pakai shadcn" di aplikasi ini bukan pekerjaan UI, melainkan **mengganti lapisan view**: 34 berkas Blade dan 12 formulir menjadi Inertia + React. Formulir keluarga — 8 bagian, blok anggota yang bisa ditambah/hapus, simpan lengket, draf otomatis — harus ditulis ulang sebagai state React, lalu disambungkan ke validasi Laravel lewat props. Itu proyek tersendiri, bukan upgrade tampilan.

#### Penghalang 2: Tailwind v4 dan bundler

Instalasi manualnya: `npm install shadcn class-variance-authority cn lucide-react tw-animate-css`, lalu `@import "tailwindcss";` di CSS global, `components.json`, alias impor, dan bundler. Tailwind Play CDN sudah dinyatakan "designed for development purposes only, and is not intended for production" — jadi tidak ada jalan pintas tanpa build.

Konsekuensi deploy di server desa: butuh Node saat membangun, atau hasil build di-commit dan dibangun ulang setiap ada perubahan markup. Ini persis keputusan arsitektur yang selama ini dihindari, dan alasannya masih berlaku.

#### Penghalang 3: defaultnya bertabrakan dengan spesifikasi lansia

Ini yang paling menentukan, dan mudah diperiksa di kode sumber komponennya:

| Aspek | shadcn (default) | Spesifikasi aplikasi ini |
|---|---|---|
| Tinggi kontrol | `h-9` = **36 px** (`input.tsx`) | **≥ 56 px** |
| Ukuran teks kontrol | `text-base md:text-sm` = 16 px → **14 px** di desktop | **18 px** dasar |
| Warna teks sekunder | `muted-foreground` `oklch(0.556 …)` | kontras tinggi, teruji |
| Sudut | `rounded-md` 6 px | 4–6 px (kebetulan sama) |

Untuk memenuhi kebutuhan kader lansia, hampir semua default harus ditimpa. Padahal "Beautiful Defaults" adalah nilai jual utamanya. Yang tersisa hanyalah sistem distribusi kode — dan itu bisa ditiru tanpa memasang React.

#### Catatan jujur: shadcn bukan dependensi

Kode shadcn disalin ke proyek, bukan dipasang. Tidak ada pembaruan otomatis, tidak ada LTS, dan setiap upgrade berarti diff manual per komponen. Lapisan headless (`@base-ui/react`) memang tetap diperbarui, jadi ini bukan penghalang mutlak — tetapi untuk aplikasi pemerintah yang harus hidup 5–10 tahun dengan tim kecil, ini menambah beban perawatan yang tidak sebanding.

#### Kalau yang diinginkan adalah rupa shadcn di Blade

Ada port komunitas yang serius. Yang paling lengkap per 2 Desember 2026 adalah **BlatUI** (`anousss007/blatui`, MIT): 155 komponen, 614 varian, 64 blok, 70 contoh chart, klaim WCAG AA, dengan CLI `php artisan blatui:add button` dan registry yang mengikuti skema shadcn. Komponennya benar-benar berisi kelas shadcn — `resources/views/components/ui/button.blade.php` memakai `text-sm`, `rounded-md`, `focus-visible:ring-[3px]`.

Tetapi:

- perlu **Tailwind v4 dikompilasi** (klaim "no build-step lock-in" berarti tidak mengunci ke bundler JS; CSS tetap harus dibangun) dan **Alpine.js** untuk komponen interaktif, yang sekarang belum ada di aplikasi;
- defaultnya masih 36 px/14 px, jadi tetap harus ditimpa;
- usianya baru (repo aktif 2026, ★370 per 2 Des 2026), berbeda dengan Bootstrap yang sudah ada sejak 2011 dan punya dokumentasi serta jawaban untuk hampir semua masalah. Alternatif lain: Luvi (★453), april-ui (★367), bladecn (★24), flexiwind (★32).

**Putusan: tidak diganti sekarang.** shadcn tetap jawaban yang benar bila suatu saat aplikasi ini ditulis ulang sebagai SPA React. Untuk bentuk sekarang, ia berarti mengganti arsitektur demi default yang toh harus dibongkar.

#### Yang layak ditiru tanpa memasangnya

1. **`aria-invalid` sebagai sumber kebenaran gaya.** shadcn menata galat lewat `aria-invalid:border-destructive`, bukan kelas merah terpisah. Komponen `x-isian` bisa melakukan hal yang sama sehingga status ARIA dan tampilan tidak pernah berbeda.
2. **Komposisi Field.** Satu blok berisi label, deskripsi, kontrol, dan pesan galat — bukan empat div yang tersebar.
3. **Token semantik berpasangan** (`background`/`foreground`). Aplikasi sudah punya pola ini (`--warna-utama`/`--warna-utama-terang`); yang perlu dijaga adalah disiplin agar komponen baru tidak menambah warna lepas.
4. **Ukuran kontrol sebagai varian** (`sm`/`default`/`lg`), bukan angka yang ditulis ulang di tiap halaman.
5. **Filosofi eject**: kode milik sendiri, tanpa vendor lock. Itu sudah prinsip proyek ini sejak awal.

Kalau tetap ingin membuktikan, uji paling murah: **satu halaman saja** (masuk), BlatUI + Tailwind CLI standalone, CSS hasil build di-commit sehingga server tetap tanpa Node, timebox 2 hari. Kriteria lulus: target ≥ 56 px, teks 18 px, lolos keyboard-only, kontras ≥ 7:1, tambahan CSS ≤ 45 KB gzip, tanpa pergeseran tata letak. Gagal salah satu → kembalikan.

---

## 5. Rekomendasi

### Lingkar 1 — kebersihan, tanpa risiko (½ hari)

1. Ganti `public/vendor/bootstrap/` ke 5.3.9 (patch rilis: perbaikan kontras, reduced-motion, modal-xxl).
2. Hapus `<script src=".../bootstrap.bundle.min.js">` di `resources/views/layouts/app.blade.php:162` dan `resources/views/layouts/galat.blade.php:69`. Sudah dipastikan tidak ada `data-bs-*` maupun `new bootstrap.*` di seluruh view.
3. Hapus juga `public/vendor/bootstrap/js/` dari repo agar tidak ada yang menambahkannya kembali tanpa sadar.
4. Ukur ulang: CSS terkirim tetap ~40 KB gzip, JS halaman turun ~24 KB gzip.

### Lingkar 2 — pola formulir (2–3 hari)

5. Perbaiki `autocomplete` (WCAG 1.3.5). Semua nilai yang ada sekarang hanya untuk akun/kata sandi (login dan ganti kata sandi); `_blok_anggota.blade.php:22` justru memakai `autocomplete="off"` untuk nama anggota. Yang benar: nama → `name`, alamat → `street-address`, telepon → `tel`, tanggal lahir → `bday-day`/`bday-month`/`bday-year`. `autocomplete="off"` hanya untuk kolom pencarian.
6. Saat validasi gagal, pindahkan fokus ke ringkasan kesalahan dan beri `tabindex="-1"`; setiap butir ringkasan menaut ke `id` isian.
7. Hanya tersisa 2 placeholder (kolom cari dan contoh nama). Pastikan keduanya bukan satu-satunya petunjuk; hint permanen lebih baik untuk lansia.
8. Tidak ada `maxlength` di seluruh view — pertahankan begitu. Bila nanti perlu batas NIK/KK, pakai penghitung karakter dan pesan, bukan pemotongan senyap.
9. Uji input tanggal native vs tiga isian terpisah dengan 3–5 kader; pilih yang lebih sedikit salah isi.

### Lingkar 3 — CSS modern tanpa dependensi (2–4 hari)

10. Bungkus urutan gaya dengan cascade layer. Muat Bootstrap dari dalam `tema-lansia.css` (bukan lewat `<link>` terpisah), lalu hapus `<link>`-nya di layout:
    ```css
    @layer bootstrap, tema;
    @import url("../vendor/bootstrap/css/bootstrap.min.css") layer(bootstrap);
    ```
    Perlu uji regresi karena mengubah cara Bootstrap di-override. Konsekuensinya satu permintaan CSS tambahan (import berantai); untuk jaringan lokal ini masih wajar karena berkasnya di-cache.
11. Ganti dialog konfirmasi berbasis JS dengan `<dialog>` native; sediakan fallback untuk WebView Android lama.
12. Gunakan `:user-invalid` untuk gaya kesalahan setelah pengguna menyentuh isian (bukan `:invalid` yang menyala sejak halaman dibuka).
13. Untuk tabel rekap yang lebar, pakai container query agar kolom menyesuaikan lebar panel, bukan viewport.
14. Batasi `color-mix()`/OKLCH di balik `@supports`, karena perangkat kader bisa saja WebView 2021.

### Lingkar 4 — opsional, hanya jika ingin wajah baru (2–3 minggu)

15. Prototipe GOV.UK Frontend 6.3.0 pada **satu** halaman (masuk) dengan font Atkinson dan warna hijau PKK, di belakang flag. Ukur: waktu isi formulir, jumlah salah isi, dan jumlah tekan tombol. Migrasi 34 view hanya jika hasilnya jelas lebih baik.

### Kalau maksudnya "tampilan lebih modern"

Perubahan visual yang paling terasa, tanpa framework baru:

- **Lebar isian mengikuti panjang data.** Nama dan alamat lebar penuh; NIK, KK, tanggal, dan kode pos memakai lebar tetap (pola GOV.UK). Formulir langsung terlihat lebih tertata dan lebih cepat dipindai.
- **Angka tabular di tabel rekap** (`font-variant-numeric: tabular-nums`) agar kolom angka lurus.
- **Kurangi garis, tambah jarak.** Saat ini banyak blok memakai border; menggantinya dengan latar permukaan dan jarak 24–32 px membuat halaman lebih tenang.
- **Header tabel lengket** saat daftar keluarga panjang, dengan zebra sangat halus.
- **Skala tipe tetap** (18/20/24/30 px) dan hanya satu aksen hijau; konsistensi ini yang membuat UI terasa "dirancang", bukan "dipasang".

---

## 6. Yang tidak disarankan

| Kandidat | Alasan |
|---|---|
| Tailwind 4 + daisyUI 5 | Butuh build step; CDN-nya khusus pengembangan |
| Pico CSS | Proyek diarsipkan, tidak ada rilis baru |
| Web Awesome | Shadow DOM memutus tema global dan menyulitkan validasi Laravel |
| Bootstrap 6 alpha | Belum stabil untuk aplikasi pemerintah |
| Material 3 (Beer CSS) | Estetika kurang cocok untuk formulir administratif padat |
| Open Props | Duplikasi sistem token yang sudah ada |
| shadcn/ui | React + Tailwind v4 + bundler; di Laravel jalurnya Inertia + React, bukan Blade |
| Port shadcn untuk Blade (BlatUI dkk.) | Tetap butuh build Tailwind + Alpine; default 36 px/14 px melanggar spesifikasi lansia |


---

## 7. Risiko dan catatan

- **Perangkat lama.** Fitur native seperti `<dialog>`, `:user-invalid`, dan container query punya baseline 2023–2024. Wajib ada fallback dan uji di WebView Android yang dipakai kader.
- **Font.** Bila memakai GOV.UK Frontend, jangan bawa GDS Transport; tetap Atkinson Hyperlegible yang sudah lokal.
- **Jangan menyentuh kontrak data.** 31 sheet, nama kolom, dan perhitungan balita/WUS/lansia tidak boleh berubah oleh pekerjaan UI.
- **Bootstrap 6.** Pantau rilis; jangan menulis komponen yang bergantung pada kelas internal yang akan berubah.
- **Tanpa build tetap dipertahankan.** Ini keputusan arsitektur yang benar untuk konteks deploy desa; semua kandidat di atas sudah disaring dengan kriteria itu.

---

## 8. Sumber

Diakses 2 Desember 2026.

- Bootstrap rilis dan versi: https://github.com/twbs/bootstrap/releases
- Tailwind Play CDN (khusus pengembangan): https://tailwindcss.com/docs/installation/play-cdn
- daisyUI pengantar dan CDN: https://daisyui.com/docs/intro/ , https://daisyui.com/docs/cdn/
- Pico CSS penghentian: https://picocss.com/docs/maintenance
- GOV.UK Design System, Text input: https://design-system.service.gov.uk/components/text-input/
- USWDS komponen (v3.14.0): https://designsystem.digital.gov/components/overview/
- Web Awesome instalasi (v3.15.0): https://webawesome.com/docs/
- Beer CSS (v5.0.3): https://github.com/beercss/beercss
- Open Props (v1.7.23): https://open-props.style/
- shadcn/ui: introduction https://ui.shadcn.com/docs , instalasi Laravel https://ui.shadcn.com/docs/installation/laravel , instalasi manual https://ui.shadcn.com/docs/installation/manual , forms https://ui.shadcn.com/docs/forms , `llms.txt` https://ui.shadcn.com/llms.txt
- shadcn changelog: Base UI default https://ui.shadcn.com/docs/changelog/2026-07-base-ui-default , CLI v4 https://ui.shadcn.com/docs/changelog/2026-03-cli-v4 , React Aria https://ui.shadcn.com/docs/changelog/2026-07-react-aria , `cn` https://ui.shadcn.com/docs/changelog/2026-09-cn , `eject` https://ui.shadcn.com/docs/changelog/2026-05-shadcn-eject
- Ukuran default komponen shadcn: `apps/v4/registry/new-york-v4/ui/input.tsx` dan `button.tsx` di https://github.com/shadcn-ui/ui
- BlatUI (port shadcn untuk Blade): https://github.com/anousss007/blatui , registry contoh https://blatui.remix-it.com/r/button.json
- Port lain: https://github.com/luvi-ui/laravel-luvi , https://github.com/yungifez/april-ui , https://github.com/unoforge/flexiwind , https://github.com/TharinduWijayarathna/bladecn

- Katalog lokal `ui-ux-pro-max`: aturan UX (target 44 px, jarak 8 px, teks 16 px) dan stack Laravel
