# Masalah yang sering muncul

| Gejala | Penyebab | Solusi |
|---|---|---|
| `Failed to launch the browser process` / `chrome-headless-shell.exe ENOENT` | Windows: path folder proyek terlalu panjang (batas 260 karakter) | `remotion.config.js` otomatis memakai Edge. Pastikan file itu ada di folder proyek. Kalau tetap gagal, pindahkan proyek ke path pendek (mis. `C:\video-12-gaya`). |
| `ffmpeg` tidak ditemukan / `ENOENT ffmpeg` | npm memblokir script pemasangan ffmpeg-static | `node node_modules/ffmpeg-static/install.js` atau `npm rebuild ffmpeg-static` |
| `Can't resolve './words'` | import tanpa `.js` di file `.js` | Jangan ubah import di `src/`. Kalau menambah file `.js`, tulis lengkap `./nama.js`. |
| Transkrip lama sekali di awal | Mengunduh model whisper small (~470 MB) | Tunggu sekali saja. File disimpan di `whisper.cpp/` di proyek. |
| Mac: `installWhisperCpp` gagal | Belum ada alat compile | `xcode-select --install`, lalu ulangi `node scripts/transcribe.mjs` |
| make_words: PERHATIAN kata tidak ketemu | Nama gaya tidak jelas / dilewati di VO | Lihat transkrip yang dicetak. Rekam ulang bagian itu, atau isi detiknya manual di `src/words.js` (detik saat nama mulai diucapkan). |
| Kartu ganti gaya terlambat/kecepatan dari suara | Waktu whisper meleset | Koreksi angka `LIST` di `src/words.js` (+/- 0,1 s), render ulang preview. |
| Huruf berbeda dari contoh (Mac) | Font Segoe khusus Windows | Normal. Otomatis pakai Helvetica Neue / Chalkboard. Hasil paling mirip kalau render di Windows. |
| Pixel Art gelap di kotak kecil | Filter pixel terlalu kecil di preview | Sudah ditangani (`small`). Di render final 1080p tampil normal. |
| Render sangat lambat / laptop panas | 12 gaya memakai filter SVG berat | Tutup aplikasi lain. Tambahkan `--concurrency=2` di perintah npm (package.json) kalau laptop RAM 8 GB. |
| Suara pecah / true peak > -1 dBTP | Volume SFX terlalu besar untuk VO tertentu | Kecilkan angka volume (kolom ke-3) di `src/sfx.js`, mis. dikali 0,8. |
