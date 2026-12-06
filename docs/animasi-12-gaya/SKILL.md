---
name: animasi-12-gaya
description: Bikin video shortform vertikal (Reels/TikTok/Shorts, 1080x1920 60 fps) "satu adegan dalam 12 gaya animasi" - satu objek/adegan digambar dalam 12 gaya (pixel art, garis stik, kertas potong, wayang kulit, papan tulis, diorama kardus, komik, neon, cat air, plastisin, isometrik, film bisu) lengkap dengan judul, daftar bernomor, kartu HP, montase, mozaik, SFX, dan penutup CTA "Komen ...". Adegan siap pakai (Clawd mendarat di bulan, Clawd naik roket) atau adegan baru pilihan user (objek apa pun, otomatis tampil di 12 gaya). Pengguna cukup memberi voice over (rekaman sendiri atau TTS); waktu adegan dihitung otomatis dari VO. Teks, bahasa, dan adegan diatur di satu file. Pakai saat user minta "video 12 gaya animasi", "satu adegan banyak gaya", memakai skill animasi-12-gaya, atau memberi VO untuk video ini.
---

# Animasi 12 Gaya (template siap pakai)

Hasil default sama dengan `contoh/contoh_hasil_preview.mp4` (versi 0,5x, tanpa suara). Semua gambar dan gerak sudah
ada di `template/`. Per pengguna yang berbeda hanya **voice over** dan (opsional) **teks di `src/config.js`**.
Waktu tiap adegan dihitung otomatis dari VO.

Balas dalam bahasa yang dipakai user. Jelaskan istilah teknis singkat (render, LUFS, dll).
`<SKILL>` = folder skill ini (lihat "Base directory for this skill" saat skill dimuat).

## Syarat
- Windows 10/11 atau macOS. **Node.js LTS** v18+ (cek `node --version`; kalau belum ada: https://nodejs.org).
- Ruang disk sekitar 1,5 GB. Internet hanya saat pemasangan pertama.
- Python, ffmpeg, dan Chrome tidak perlu dipasang sendiri (ffmpeg lewat npm; di Windows render memakai Edge bawaan).

## Struktur naskah (wajib)
`[pembuka] -> [12 nama gaya, berurutan, jeda singkat di antaranya] -> [penutup/CTA]`

Contoh bawaan (bahasa Indonesia, cocok dengan `src/config.js` default):
> Satu adegan, dua belas gaya animasi, semuanya dibikin pakai Claude. Pixel art. Garis stik. Kertas potong.
> Wayang kulit. Papan tulis. Diorama kardus. Komik. Neon. Cat air. Plastisin. Isometrik. Film bisu.
> Mau prompt semua gayanya? Komen MAU, nanti aku kirim.

Contoh bahasa Inggris (ubah `src/config.js`, lihat `references/kustomisasi.md`):
> One scene, twelve animation styles, all made with Claude. Pixel art. Stick figure. Paper cut-out. Shadow puppet.
> Chalkboard. Cardboard diorama. Comic. Neon. Watercolor. Claymation. Isometric. Silent film.
> Want the prompts for every style? Comment PROMPT and I'll send them.

Kata boleh beda selama struktur sama. Yang penting: 12 nama gaya diucapkan jelas, berurutan, dan cocok dengan
`ucap` di config. Penanda waktu (angka "12", kata "semua", nama merek, awal penutup, kata ajakan, kata kunci)
dikenali dari `CONFIG.penanda`. Kalau tidak ketemu, waktunya diperkirakan otomatis.

## Alur kerja (jalankan berurutan)

### 1. Siapkan proyek
Tanyakan user mau menaruh proyek di mana (saran: folder baru `video-12-gaya` di Documents).
- Windows: `powershell -ExecutionPolicy Bypass -File "<SKILL>\scripts\setup.ps1" "<folder proyek>"`
- macOS/Linux: `bash "<SKILL>/scripts/setup.sh" "<folder proyek>"`

Setup menyalin template, memasang Remotion + ffmpeg (2-5 menit), dan di Windows menyalin font Segoe dari
`C:\Windows\Fonts` milik user sendiri (font tidak dibagikan di skill). Semua perintah berikut dijalankan **dari folder proyek**.

### 2. Adegan + teks
Tanya user adegan apa yang mau digambar di 12 gaya:
- **`bulan`** (default): Clawd mendarat di bulan. Paling rapi, sama dengan contoh.
- **`roket`**: Clawd meluncur naik roket.
- **Adegan baru** pilihan user (mis. UFO mendarat, robot melompat, mobil bulan ngerem). Ikuti
  `references/adegan-baru.md`: buat satu file di `src/scene/adegan/`, cek lembar aset 12 gaya sampai objeknya
  terbaca di semua kotak, dan tunjukkan lembar aset ke user sebelum lanjut.

Set `adegan` di `src/config.js`. Kalau user mau teks lain (judul, nama merek, CTA, bahasa, nama gaya), ubah juga di
`src/config.js` (lihat `references/kustomisasi.md`) dan samakan naskah VO. Cek cepat tampilan:
`npm run aset` -> `out/aset_12_gaya.png`.

### 3. Voice over
Tanya user mau pakai yang mana:
- **Rekam sendiri** (HP/laptop, ruangan sepi), lalu kirim file .m4a/.mp3/.wav.
- **TTS** (mis. ElevenLabs) memakai akun dan suara milik user. Untuk TTS, tulis kata kunci CTA huruf kecil supaya
  tidak dieja per huruf. Di layar tetap tampil sesuai `ctaKata`. Kalau ada konektor TTS di sesi ini, tanya dulu
  sebelum generate (memakai kredit user) dan jangan memanggil ulang untuk "retry".

### 4. Rapikan VO
`node scripts/vo_prep.mjs "<file VO>"`
-> `public/voice_final.wav`: jeda > 0,34 s dipendekkan jadi 0,28 s (kata tidak dipotong), loudness -14 LUFS,
true peak sekitar -1,5 dBTP. Laporkan angka yang dicetak.

### 5. Transkrip + waktu otomatis
```
node scripts/transcribe.mjs
node scripts/make_words.mjs
```
- `transcribe.mjs` memakai bahasa `CONFIG.bahasa`. Pertama kali mengunduh whisper.cpp + model "small" (~470 MB):
  minta izin user dulu dan sebutkan ukurannya. Salah eja whisper (mis. "Claude" jadi "cloud") itu normal.
- `make_words.mjs` menulis `src/words.js` dan mencetak tabel waktu 12 gaya. Kalau ada **PERHATIAN** atau
  **(DITEBAK)**, tunjukkan ke user, lalu pilih: tambahkan ejaan yang terdengar ke `ucap`/`penanda` di config dan
  jalankan ulang, koreksi detiknya di `src/words.js`, atau rekam ulang bagian itu.

### 6. Preview (0,5x)
`npm run preview` -> `out/preview_0.5x.mp4` (5-10 menit), lalu `node scripts/check_video.mjs out/preview_0.5x.mp4`
dan lihat contact sheet `out/preview_0.5x_cek.jpg`. Kirim videonya ke user dan minta mereka **mendengarkan SFX**,
karena Claude tidak bisa mendengar. Bunyinya: tik montase, kilau di nama merek, whoosh tiap ganti gaya, whoosh
rendah ke penutup, dan pop + ding di kata kunci CTA.

### 7. Render final (setelah user setuju)
`npm run final` -> `out/final_1080p60.mp4` (15-30 menit tergantung komputer), lalu
`node scripts/check_video.mjs out/final_1080p60.mp4`. Target: 1080x1920, 60 fps, sekitar -14 LUFS, true peak
<= -1 dBTP. Frame terakhir: layar gelap, dua baris kartu berjalan, kata kunci CTA besar. Tips: kirim file lewat
Drive/AirDrop, bukan aplikasi chat yang mengompres video.

## Isi video (otomatis mengikuti VO)
| Bagian VO | Adegan |
|---|---|
| Pembuka sampai penanda montase | Judul 3 baris, nomor 1-12 di kiri, kartu HP di kanan (adegan terpilih, gaya kertas potong) |
| Penanda montase ("12") | Kartu berganti 12 gaya super cepat + angka di judul berdenyut |
| Penanda mozaik ("semua...") | Mozaik 3x4; nama merek di judul berkilau saat diucapkan; zoom ke gaya 1 |
| 12 nama gaya | Tiap nama muncul di daftar (koral), kartu bergeser ke gaya itu, Clawd mendarat lagi |
| Penutup | Latar gelap, dua baris kartu berjalan, `ctaBaris1/2`, lalu `ctaAjak` + **"ctaKata"** + `ctaTutup` |

## Aturan supaya hasil tetap sama
- Jangan ubah `src/Main.jsx`, `src/scene/styles.jsx`, `src/scene/core.jsx`, `src/sfx.js`. Semua waktu relatif ke `src/words.js`.
- Per video yang berubah hanya `public/voice_final.wav`, `src/words.js` (dibuat script), `src/config.js`, dan untuk
  adegan baru satu file di `src/scene/adegan/` + daftarnya di `index.js`.
- Penutup video bersih, tanpa logo platform atau handle, kecuali user memintanya sendiri.

## Prompt untuk user
- `PROMPT-PAKAI.txt`: prompt siap tempel untuk memakai skill ini (default, roket, adegan bebas, ganti teks/bahasa, revisi).
- `PROMPT-12-GAYA.md`: 12 prompt mandiri, satu per gaya, dengan objek bebas (`[OBJEK]`, `[AKSI]`, `[TEKS]`). Hasilnya
  animasi HTML 9:16 di claude.ai tanpa skill. Kalau user minta "prompt tiap gaya" atau "prompt-nya", arahkan ke file
  ini atau tempelkan prompt gaya yang diminta dengan isian yang sudah diganti sesuai objek mereka.
- Untuk adegan baru di skill, pakai deskripsi gaya di `PROMPT-12-GAYA.md` sebagai acuan tampilan tiap gaya.

## Masalah
`references/troubleshooting.md` (browser gagal jalan, ffmpeg hilang, unduhan whisper, font di Mac, render lambat).
