# 12 Prompt Gaya Animasi (objek bebas)

Satu prompt = satu animasi. Tempel ke **Claude** (claude.ai, aplikasi Claude, atau Claude Code). Hasilnya satu file
HTML berisi animasi vertikal 9:16 yang langsung jalan di browser. Rekam layar (atau render) untuk dijadikan video.

## Cara pakai
1. Pilih gaya (1-12) dan salin seluruh blok prompt-nya.
2. Ganti 3 isian di baris paling atas prompt:
   - `[OBJEK]`: kendaraan/benda yang dinaiki Clawd. Contoh: `roket`, `UFO`, `helikopter`, `pendarat bulan`, `mobil bulan`, `balon udara`, `kapal selam luar angkasa`.
   - `[AKSI]`: momen utamanya. Contoh: `lepas landas`, `mendarat`, `melaju lalu mengerem`.
   - `[TEKS]`: kata efek di layar (lihat tabel di bawah, atau buat sendiri).
3. Kirim. Kalau ada yang kurang pas, balas misalnya: *"objeknya terlalu kecil"*, *"Clawd di jendela kurang kelihatan"*, *"geraknya lebih pelan"*.

| Objek | Aksi | Teks pixel | Teks efek sebelum / saat | Teks neon / papan / film |
|---|---|---|---|---|
| Roket | lepas landas | LIFTOFF! | 3.. 2.. 1.. / BRRUM! | Meluncur / Peluncuran / ~ Ke Angkasa ~ |
| UFO | mendarat lalu menyorotkan sinar | LANDED! | WUUUNG! / ZAP! | Mendarat / Pendaratan / ~ Tamu dari Langit ~ |
| Helikopter | lepas landas vertikal | TAKEOFF! | WOP WOP! / WHOOSH! | Terbang / Lepas Landas / ~ Ke Udara ~ |
| Pendarat bulan | mendarat | LANDED! | WUSSS! / BLAM! | Mendarat / Pendaratan / ~ Ke Bulan ~ |
| Mobil bulan | melaju lalu mengerem | ARRIVED! | VROOM! / SKRRT! | Melaju / Penjelajahan / ~ Jelajah Bulan ~ |

## Desain objek (sudah tertulis di setiap prompt)
Mengikuti roket di video: siluet sederhana dan langsung terbaca, badan terang dengan **bayangan di satu sisi**
(kanan), **aksen kuning-emas** (sirip/hidung/pita), **jendela bulat berbingkai tebal** berisi Clawd, beberapa paku
keling kecil, tinggi objek sekitar setengah layar. **Clawd** = maskot balok oranye `#F4805C` bermata dua oval gelap
dan lengan kecil. Setelah momen utama matanya jadi `^ ^` dan lengan kanannya melambai.

---

## 1. Pixel Art
```
Objek: [OBJEK] | Aksi: [AKSI] | Teks: [TEKS]

Buat satu file HTML mandiri (tanpa library; boleh Google Fonts) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: malam di permukaan bulan. Langit penuh bintang (±45), planet biru-hijau di kanan atas (x 418, y 175, r 42), tanah abu-abu berkawah dengan horizon melengkung landai di y 790 dan 5 kawah lonjong. Di tengah (x 270) ada [OBJEK] setinggi ±500 px yang dinaiki Clawd. Clawd adalah maskot balok oranye #F4805C dengan dua mata oval gelap dan lengan kecil, terlihat jelas di jendela bulat berbingkai tebal. Desain objek: siluet sederhana, badan putih/krem dengan bayangan di sisi kanan, aksen kuning-emas, paku keling kecil, tanpa detail rumit.
GERAK (detik dalam loop): 0-1.0 ancang-ancang ([AKSI] dimulai, api/semburan/baling-baling aktif, getar kecil). Detik 1.0 adalah MOMEN UTAMA ([AKSI] terjadi) dengan kepulan debu menyebar ke kiri-kanan di tanah. 1.0-3.0: lanjutkan gerak dengan tenang; mata Clawd berubah jadi ^ ^ dan lengan kanannya melambai.

GAYA PIXEL ART (NES 8-bit):
- Semua gambar jatuh tepat di grid piksel 10x10 (pakai <rect> 10 px atau filter SVG pixelate). Tidak ada anti-alias atau garis miring halus.
- Palet terbatas: langit #0C0C2C dan #1C1C4C, bintang #FCFCFC dan #FCE0A8 berkedip (kotak 6/12 px), planet #0078F8 + #00B800, tanah #9C9C9C dan #7C7C7C, kawah #545454, objek putih #FCFCFC, bayangan #A4A4A4, aksen #F8B800 dan #AC7C00, api #F83800 + #FCE0A8, Clawd #F87858 / #A81000, kaca jendela #3CBCFC di atas #0038A8.
- Gerak patah-patah 12 fps (waktu dibulatkan ke 1/12 detik).
- HUD font pixel (Google Fonts "Silkscreen" bold 22 px): kiri atas "1UP 001200", kanan atas "BULAN 1-1" warna #FCE0A8. Setelah momen utama tampilkan "[TEKS]" kuning #F8B800 di tengah atas (y 330) berkedip 4x per detik.
- Debu = kotak-kotak abu terang #D8D8D8.
```

## 2. Garis Stik
```
Objek: [OBJEK] | Aksi: [AKSI] | Teks sapaan: [TEKS, mis. "halo!"]

Buat satu file HTML mandiri (tanpa library; boleh Google Fonts) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: malam di permukaan bulan. Langit berbintang, planet di kanan atas (x 418, y 175, r 42), horizon tanah melengkung di y 790 dengan 5 kawah. Di tengah (x 270) ada [OBJEK] setinggi ±500 px yang dinaiki Clawd (maskot balok kecil bermata dua oval, lengan kecil) di jendela bulat berbingkai tebal. Desain objek: siluet sederhana, panel badan, sirip/kaki/baling-baling yang jelas, paku keling kecil.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api/semburan aktif). Detik 1.0 MOMEN UTAMA dengan kepulan debu. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA GARIS STIK (coretan pulpen di buku tulis):
- Latar kertas krem #F7F2E5, garis buku biru muda #C9D6EE tiap 36 px, garis margin merah muda #EEA0A0 di x 62.
- SEMUA objek hanya garis (fill none), warna tinta #24211D, tebal 3.2-3.6, ujung bulat. Tidak ada warna isi sama sekali.
- Efek "boil" seperti digambar tangan: filter feTurbulence (baseFrequency 0.035, 2 oktaf) + feDisplacementMap scale 5, dan seed berganti 8x per detik sehingga garis bergetar halus.
- Bintang = tanda "+" kecil, planet = lingkaran dengan coretan benua, kawah = lengkungan, api = garis zig-zag, debu = lingkaran-lingkaran kecil.
- Setelah momen utama muncul coretan gelembung dari jendela Clawd berisi "[TEKS]" tulisan tangan (Google Fonts "Caveat" 30 px).
```

## 3. Kertas Potong
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: malam di permukaan bulan. Bintang, planet di kanan atas (x 418, y 175, r 42), tanah berkawah dengan horizon di y 790. Di tengah (x 270) ada [OBJEK] setinggi ±500 px yang dinaiki Clawd (maskot balok oranye #E9805D bermata dua oval gelap, lengan kecil) di jendela bulat berbingkai tebal. Desain objek: badan krem #EFE8DA dengan bayangan kanan #C9C0AD, aksen mustard #E8B13C / #B9812A, detail abu #7C7A80, kaca #A8E0E8 di atas #24365F.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api #F06A35 + inti #FFD36E). Detik 1.0 MOMEN UTAMA dengan kepulan kertas krem #EFE6D2. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA KERTAS POTONG (craft paper cut-out):
- Latar biru tua #22335F. Semua bentuk warna rata (tanpa gradasi) seperti potongan kertas berlapis, masing-masing dengan bayangan jatuh (dx 3, dy 6, blur 3.5, #0A0F22 opacity 0.45).
- Bukit belakang ungu abu #6D6A86 dan tanah depan #CFC8B8 dengan TEPI SOBEKAN tidak rata. Kawah #A79F8E. Bintang = bintang 5 sudut kertas krem #F4E7C5 yang sedikit diputar.
- Tekstur serat kertas di atas segalanya: feTurbulence fractalNoise (freq 0.9) dicampur multiply opacity 0.35.
- Gerak ala stop-motion 12 fps; objek berputar acak ±0.8° tiap langkah.
```

## 4. Wayang Kulit
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: pertunjukan wayang kulit tentang [OBJEK] yang dinaiki Clawd (maskot balok bermata dua oval, lengan kecil, di jendela bulat). Desain objek: siluet sederhana dan langsung terbaca (sirip/kaki/baling-baling jelas), setinggi ±500 px, di tengah (x 270), tanah di y 790.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, semburan api sebagai siluet). Detik 1.0 MOMEN UTAMA dengan kepulan bayangan. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA WAYANG KULIT:
- Layar kelir: gradasi radial #FFE3AD (tengah) -> #EF9C45 -> #6E260A (tepi). Cahaya blencong berkedip halus (opacity 0.9-1.0, 15x per detik).
- SEMUA objek berupa siluet gelap #1E0F08 dengan tepi sedikit buram (blur 1.4), seperti bayangan di layar.
- Ukiran tatahan: lubang-lubang kecil dan garis lengkung berwarna cahaya #F7C47C di badan objek, seperti kulit yang dipahat. Kaca jendela dan mata Clawd juga berupa lubang terang, jadi Clawd tampil sebagai siluet di dalam lingkaran terang.
- Tongkat gapit: satu batang tebal dari bawah objek ke bawah layar dan satu batang tipis melengkung dari sisi objek, keduanya siluet.
- Langit: bintang 4 sudut siluet, planet siluet dengan cincin lubang terang. Tanah siluet dengan kawah berlubang terang.
- Hiasan tumpal (segitiga) siluet di sepanjang tepi atas, dan batang pisang (gedebog) coklat #3B2414 di dasar layar.
```

## 5. Papan Tulis
```
Objek: [OBJEK] | Aksi: [AKSI] | Judul papan: [TEKS, mis. "Peluncuran"]

Buat satu file HTML mandiri (tanpa library; boleh Google Fonts) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: gambar kapur di papan tulis tentang [OBJEK] yang dinaiki Clawd (maskot balok bermata dua oval, lengan kecil, di jendela bulat). Desain objek: siluet sederhana setinggi ±500 px di tengah (x 270), horizon tanah di y 790 dengan 5 kawah, planet di kanan atas, bintang.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api dari garis kapur). Detik 1.0 MOMEN UTAMA dengan coretan debu. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA PAPAN TULIS:
- Papan hijau tua #263B30 dengan bekas hapusan samar (elips putih buram besar, opacity 0.07). Bingkai kayu #7A5130 di bawah dengan dua batang kapur (putih dan pink).
- SEMUA gambar hanya garis kapur #F1EFE6, tebal 4, tanpa isi. Tekstur kapur kasar: mask dari feTurbulence (freq 0.9) supaya garis berbintik, plus feDisplacementMap kecil (scale 3).
- Bintang = titik kapur, planet = lingkaran dengan garis lintang, kawah = elips.
- Kiri atas: judul tulisan tangan "[TEKS]" (Google Fonts "Caveat" bold 44 px) bergaris bawah.
- Label "Clawd" dengan panah kapur menunjuk ke jendela, ikut bergerak bersama objek.
```

## 6. Diorama Kardus
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: diorama buatan tangan di dalam kotak kardus. [OBJEK] dari kardus dinaiki Clawd (maskot balok oranye #E07B55 bermata dua oval, lengan kecil, di jendela dari gelas plastik bening #D6EEF6), setinggi ±500 px di tengah (x 270), tanah di y 790.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api dari kertas tisu oranye #F47A2C / #FFD06A). Detik 1.0 MOMEN UTAMA dengan kepulan kapas #EFE7DC. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA DIORAMA KARDUS:
- Interior kotak dalam perspektif: dinding atas #8A6234, kiri #A77C48, kanan #94693A, lantai #B78D58, dinding belakang kardus bergelombang (garis vertikal #C59A63 / #B88C55) dengan panel langit malam dicat #283463 berbintik bintang krem.
- Bintang kertas kuning #F2D45C dan planet (bola dicat biru-hijau) DIGANTUNG tali putih dari atas, berayun pelan.
- Objek dari kardus: warna #D9A75A / #A9773A / #DCC7A2, garis potongan coklat #6B4D2C tebal 2.5, satu potong selotip krem transparan miring, dan tali putih dari atap ke puncak objek.
- Tanah = kertas abu remuk #A9A59A dengan tepi putus-putus. Semua elemen berbayangan jatuh (dx 4, dy 7, blur 4).
- Cahaya lampu hangat dari atas (gradasi radial), gerak stop-motion 12 fps.
```

## 7. Komik
```
Objek: [OBJEK] | Aksi: [AKSI] | Efek sebelum: [TEKS1, mis. "3.. 2.. 1.."] | Efek saat momen: [TEKS2, mis. "BRRUM!"] | Narasi: [TEKS3, mis. "SEMENTARA ITU..."]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: satu panel komik. [OBJEK] dinaiki Clawd (maskot balok oranye #FF7A4D bermata dua oval, lengan kecil, di jendela bulat #9FE6FF), setinggi ±500 px di tengah (x 270), tanah di y 790.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api #FF4B1F + #FFE14D). Detik 1.0 MOMEN UTAMA dengan kepulan putih bergaris hitam. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA KOMIK:
- Bingkai panel hitam 8 px dengan tepi putih. Langit biru #22378A dengan pola titik halftone #3A55B8 (diagonal 45°). Tanah krem dengan halftone #B9B19C.
- Semua bentuk bergaris tepi hitam tebal 5 px, warna rata cerah: kuning #FFC21A / #E08A00, putih #F2F2F2, abu #B9C0CC.
- Kotak narasi kuning #FFE14D bergaris hitam di kiri atas berisi "[TEKS3]" (font sans black italic).
- Sebelum momen: garis kecepatan putih dan tulisan "[TEKS1]" putih bergaris hitam, miring -10°.
- Saat momen: ledakan bintang bergerigi kuning dengan tulisan "[TEKS2]" merah #E8261C bergaris hitam, muncul dengan efek pegas.
```

## 8. Neon
```
Objek: [OBJEK] | Aksi: [AKSI] | Tulisan neon: [TEKS, mis. "Meluncur"]

Buat satu file HTML mandiri (tanpa library; boleh Google Fonts) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: [OBJEK] dinaiki Clawd (maskot balok bermata dua oval, lengan kecil, di jendela bulat), setinggi ±500 px di tengah (x 270), horizon di y 790.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api neon oranye #FF9A3C). Detik 1.0 MOMEN UTAMA dengan lingkaran-lingkaran neon menyebar. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA NEON (synthwave):
- Latar hitam ungu #07030F dengan pendar ungu #5B0F6E di atas horizon.
- Lantai grid synthwave pink #FF3FD2: garis-garis menyebar dari horizon ke bawah, dan garis horizontal bergerak mendekat tanpa henti.
- Objek HANYA garis neon cyan #43F5FF (tanpa isi). Clawd bergaris neon pink #FF3FD2. Semua neon bercahaya: gabungkan blur 7, blur 7, blur 2.5, dan garis asli (feMerge).
- Planet = cincin neon pink bergaris horizontal, bintang = titik cyan/pink kecil.
- Papan neon tulisan tangan "[TEKS]" pink di atas (Google Fonts "Caveat" bold 58 px, hanya garis), kadang berkedip mati sesaat.
- Saat awal loop, objek menyala tersendat seperti lampu neon dinyalakan.
```

## 9. Cat Air
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: lukisan cat air. [OBJEK] dinaiki Clawd (maskot balok oranye #EE8A64 bermata dua oval, lengan kecil, di jendela bulat #BFE3EF), setinggi ±500 px di tengah (x 270), tanah di y 790.
GERAK: halus (tidak patah). 0-1.0 ancang-ancang ([AKSI] dimulai, api #F2875A + #F9D27A). Detik 1.0 MOMEN UTAMA dengan kepulan pucat. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA CAT AIR:
- Kertas cat air krem #F8F2E4 dengan tekstur serat (feTurbulence freq 0.6 dicampur multiply opacity 0.4).
- Semua bidang warna = sapuan cat transparan dengan TEPI TIDAK RATA: filter feTurbulence (freq 0.022, 3 oktaf) + feDisplacementMap scale 16 + blur 1.6.
- Langit = sapuan gradasi biru #3F5F9C -> #8FB3D9 -> hampir hilang di bawah. Planet #5F9FD6 + #8CBF7A. Tanah ungu abu #B8B0C8 dengan kawah #8A80A3.
- Objek: krem #F3EEE6, bayangan lilac #CDC6DA, aksen #E9B860, detail #8D88A0. Di atasnya garis pensil tipis #5A4F4F (tebal 1.4, opacity 0.55) yang sedikit meleset (geser 2,-1 px) dari cat.
- Bintang = titik cat putih (gouache) kecil.
```

## 10. Plastisin
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: animasi stop-motion clay. [OBJEK] dari plastisin dinaiki Clawd (maskot balok plastisin oranye #F07A4F bermata dua oval, lengan kecil, di jendela bulat #B5ECFF), setinggi ±500 px di tengah (x 270), tanah di y 790.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api clay #FF6A2A + #FFD04A). Detik 1.0 MOMEN UTAMA dengan gumpalan debu clay #D6D2CC. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA PLASTISIN:
- Latar biru tua #253463 dengan vignette gelap di tepi.
- Semua bentuk terlihat seperti plastisin: sudut membulat (filter goo: blur alpha 3.2 lalu threshold), permukaan bertekstur sidik jari/benjolan (feTurbulence freq 0.045, 3 oktaf -> feDiffuseLighting dari kiri atas, dikalikan ke warna).
- Warna: objek #EBE7DF / bayangan #BDB8B0, aksen #F2B134 / #C8861E, detail #8E8F99. Bintang = bola clay kuning #FFF1B8. Planet = bola clay biru dengan benua hijau. Tanah clay abu #A7A3A0, kawah dengan bibir menonjol.
- Gerak stop-motion 12 fps, dan tiap langkah seluruh objek bergeser acak ±1.5 px ("boil" khas clay).
```

## 11. Isometrik
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML mandiri (tanpa library) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: ilustrasi isometrik. Pulau bulan melayang berbentuk balok isometrik di tengah bawah, puncak belah ketupat berpusat di (270, 700) selebar ±590 px. [OBJEK] dinaiki Clawd di atas pulau, digambar sebagai balok/bentuk isometrik 3 nada (atas terang, kiri sedang, kanan gelap). Clawd sendiri berupa balok isometrik oranye (#FF9B78 / #F4805C / #C8694C) dengan dua mata oval, di dalam kubah kaca bulat.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api kerucut #FF8A4C + #FFE08A dari bawah). Detik 1.0 MOMEN UTAMA dengan kepulan elips putih di permukaan pulau. 1.0-3.0 tenang; mata Clawd jadi ^ ^. Bayangan elips di pulau mengecil saat objek naik dan membesar saat turun.

GAYA ISOMETRIK (flat 3D modern):
- Latar gradasi pastel #D9D4FF (atas) -> #FFE1EE (bawah). Bintang = kilau 4 sudut ungu #9D8CFF tipis. Planet bulat #6C8CFF dengan bagian bawah #5470E6.
- Pulau: atas #DEDBEA, sisi kiri #B6B0CC, sisi kanan #9A93B6, tebal 80. Kawah elips #BDB7D2. Satu batu balok kecil di sisi kanan.
- Objek: aksen kuning #FFD864 / #F2B636 / #CF8D1C, badan putih #FFFFFF / #E8EAF3 / #C9CDDD, detail #8A86A3. Tanpa garis tepi, hanya bidang warna rata dengan sudut 30°.
```

## 12. Film Bisu
```
Objek: [OBJEK] | Aksi: [AKSI] | Judul film: [TEKS, mis. "~ Ke Angkasa ~"]

Buat satu file HTML mandiri (tanpa library; boleh Google Fonts) berisi animasi SVG vertikal 9:16, viewBox 0 0 540 960, di tengah layar hitam, loop 3 detik dengan requestAnimationFrame.

ADEGAN: cuplikan film bisu tahun 1900-an. Malam di permukaan bulan dengan bintang, planet di kanan atas (x 418, y 175, r 42), tanah berkawah di y 790. [OBJEK] dinaiki Clawd (maskot balok bermata dua oval, lengan kecil, di jendela bulat), setinggi ±500 px di tengah (x 270), bergaris tepi hitam tipis 2.5.
GERAK: 0-1.0 ancang-ancang ([AKSI] dimulai, api putih terang). Detik 1.0 MOMEN UTAMA dengan kepulan. 1.0-3.0 tenang; mata Clawd jadi ^ ^ dan lengannya melambai.

GAYA FILM BISU:
- Seluruh adegan hitam-putih (saturate 0, kontras dinaikkan) lalu diwarnai sepia hangat (lapisan #D8B98A mode multiply).
- Butiran film yang berubah tiap frame (feTurbulence dengan seed baru 24x per detik, opacity ±0.16).
- Goresan vertikal putih tipis acak dan bintik debu hitam yang muncul-hilang, kecerahan berkedip acak (lapisan putih opacity 0.06-0.16).
- Gambar bergoyang naik-turun ±1.5 px (gate weave). Vignette gelap kuat dan bingkai hitam bersudut membulat seperti proyektor.
- Gerak patah 16 fps. Judul "[TEKS]" serif miring krem #EFE3C8 di atas (Google Fonts "Instrument Serif" italic 46 px).
```

---

## Bonus: 12 gaya sekaligus (lembar 4x3)
```
Objek: [OBJEK] | Aksi: [AKSI]

Buat satu file HTML yang menampilkan 12 kartu 9:16 (grid 4 kolom x 3 baris, latar #F3EFE9, tiap kartu bersudut membulat dan berbayangan, label nama gaya di bawahnya). Isinya adegan yang SAMA (malam di permukaan bulan, [OBJEK] yang dinaiki Clawd si maskot balok oranye bermata dua oval di jendela bulat; desain objek simpel dengan badan terang, bayangan kanan, aksen emas) dengan gerak yang sama (loop 3 detik, momen utama "[AKSI]" di detik 1.0 dengan kepulan debu, lalu Clawd melambai). Tiap kartu dalam gaya berbeda:
1 Pixel Art (grid 10 px, palet NES, 12 fps) · 2 Garis Stik (garis tinta bergetar di kertas buku) · 3 Kertas Potong (lapisan kertas bersobek + bayangan) · 4 Wayang Kulit (siluet di layar kelir oranye, tongkat gapit) · 5 Papan Tulis (garis kapur di papan hijau) · 6 Diorama Kardus (kotak kardus, bintang digantung tali) · 7 Komik (garis tebal, halftone, efek suara) · 8 Neon (garis cyan bercahaya, grid synthwave pink) · 9 Cat Air (sapuan cat bertepi tidak rata + garis pensil) · 10 Plastisin (bentuk clay membulat bertekstur, 12 fps) · 11 Isometrik (pulau melayang 3 nada pastel) · 12 Film Bisu (sepia, butiran, goresan, 16 fps).
Satu fungsi gerak dipakai bersama; tiap gaya hanya beda cara menggambar.
```
