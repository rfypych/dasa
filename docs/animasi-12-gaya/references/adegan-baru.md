# Membuat adegan baru (objek apa pun di 12 gaya)

Ke-12 gaya (pixel, garis stik, kertas potong, wayang, papan tulis, diorama kardus, komik, neon, cat air, plastisin,
isometrik, film bisu) tidak menggambar objek sendiri. Mereka memanggil **satu adegan** lalu memberinya palet,
filter, dan latar khas masing-masing. Jadi cukup buat satu file adegan, dan objek itu otomatis tampil di 12 gaya.

Adegan siap pakai: `bulan` (Clawd mendarat dengan pendarat bulan) dan `roket` (Clawd meluncur naik roket).
Pilih di `src/config.js` -> `adegan: 'roket'`.

## Langkah
1. Tanya user: objek apa, gerak apa, dan apa **momen utamanya** (mendarat, lepas landas, melompat, mengerem, menyala...).
   Latar bersama selalu langit berbintang + planet + tanah berkawah. Pilih objek yang masuk akal di latar itu
   (kendaraan, robot, hewan astronot, UFO, roket, satelit, maskot...). Kalau user mau latar lain, jelaskan itu di luar
   cakupan template.
2. Salin `src/scene/adegan/roket.jsx` jadi `src/scene/adegan/<nama>.jsx`, ganti nama ekspornya, lalu daftarkan di
   `src/scene/adegan/index.js` dan set `CONFIG.adegan = '<nama>'`.
3. Gambar objek di `Subject` dan gerakkan di `motion` (kontrak di bawah).
4. Cek: `npm run aset` (keadaan setelah momen utama). Untuk keadaan sebelumnya, ubah `tFix` SheetLanded ke 0.55 atau
   render `SheetDescent`: `npx remotion still src/index.jsx SheetDescent out/aset_sebelum.png`. Perbaiki sampai objek
   terbaca jelas di **semua** 12 kotak. Paling sering bermasalah: garis stik/papan/neon (mode garis), wayang
   (siluet), dan pixel (detail kecil hilang).
5. Render preview seperti biasa.

## Kontrak `motion(t, {G, TOUCH, rand})`
`t` = detik lokal kartu (mulai sekitar 0,45 saat kartu muncul). `TOUCH = 1.0` = detik momen utama. Kembalikan:
| Field | Arti |
|---|---|
| `x`, `y` | posisi titik asal objek di kartu 540x960. Tanah di `G = 790`. Tengah kartu x = 270 |
| `tilt` | derajat miring; `sq` = pegas (+ gepeng, - memanjang), 0 kalau tidak dipakai |
| `flame` | 0..1+ panjang api/semburan (0 = tidak ada) |
| `dust` | umur kepulan debu di tanah dalam detik, `-1` = belum ada. `dustX` opsional (x kepulan) |
| `landed` | `true` setelah momen utama (memicu teks "LANDED!", "BLAM!", dll) |
| `happy`, `wave`, `waveAng`, `hop` | ekspresi Clawd mini (mata senang, lambaian 0..1, sudut lambaian -1..1, lompat px) |

Aturan gerak: objek sudah terlihat di kartu sejak t = 0,45, momen utama di t = 1,0, dan setelah itu tetap ada aksi
kecil (lambaian, goyang) sampai sekitar t = 2,8, karena kartu penutup memutar t 0,2–2,8 berulang.

## Kontrak `Subject({m, k, uid, noFlame})`
Gambar SVG di **koordinat objek**: (0,0) = titik bawah objek di tanah, y ke atas negatif. Tinggi ideal 230–380
(diskalakan x1,45 di kartu). Lebar maksimal sekitar ±120.

`k` = palet dari gaya yang sedang menggambar. Wajib dihormati supaya 12 gaya tetap berbeda:
- **Mode garis** `k.line === true` (garis stik, papan tulis, neon): `fill="none"` dan `stroke={k.ink}` dengan
  `strokeWidth={k.sw}`. Jangan pakai warna isi.
- **Mode isi**: pakai warna slot berikut sesuai bagian objek: `k.foil`/`k.foilDk`/`k.foilHi` (warna utama + gelap +
  terang), `k.cabin`/`k.cabinDk` (badan terang + bayangan), `k.leg`, `k.pad`, `k.nozzle`, `k.hatch` (detail gelap),
  `k.dome`/`k.domeOp`/`k.domeBg`/`k.domeBgOp` (kaca), `k.flame1`/`k.flame2` (api), `k.clawd`/`k.clawdDk`/`k.eye`
  (maskot). Kalau `k.sw > 0` beri garis tepi `k.ink` (komik, kardus, film bisu).
- Jangan menulis warna sendiri (`#hex`), kecuali kilau putih tipis. Wayang mengubah semua slot jadi siluet, dan
  bentuk tetap terbaca karena kaca/mata berwarna terang (`k.dome`, `k.eye`).
- Pakai `uid` di setiap `id` (clipPath, gradient), mis. ``id={`win${uid}`}``, karena banyak kartu tampil bersamaan.
- `noFlame` = jangan gambar api (dipakai lapisan pensil cat air).
- Maskot: `import {MiniClawd} from '../miniClawd.jsx'` (badan di sekitar y -210..-180, geser dengan `<g transform>`).

## Data lain di objek adegan
```js
export const nama = {
  nama: 'Judul adegan (tampil di lembar aset)',
  motion, Subject,
  Ukir,            // opsional: lubang ukiran terang untuk gaya wayang ({lite}) di koordinat objek
  isoAsli: false,  // true hanya untuk adegan bawaan 'bulan' (punya versi 3D); adegan baru = false
  titik: {batang1: [x,y], batang2: [x,y], tali: [x,y], label: [x,y], sapa: [x,y]},
  //  batang1/2 = ujung tongkat wayang | tali = gantungan diorama (puncak objek) | label = panah papan tulis
  //  | sapa = gelembung "halo!" garis stik. Semua di koordinat objek.
  teks: {pixel, sapa, papan, label, narasi, komikPre, komik, neon, film},
  //  pixel "LANDED!" | sapa "halo!" | papan = judul papan tulis | label = nama di panah | narasi = kotak komik
  //  | komikPre = efek suara sebelum momen | komik = efek suara saat momen | neon = tulisan neon | film = judul film bisu
};
```
Teks khas sebaiknya sesuai bahasa video (`CONFIG.bahasa`).
