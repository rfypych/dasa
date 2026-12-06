# Kustomisasi lewat `src/config.js`

Semua teks ada di satu file. Gambar 12 gaya dan urutannya tetap; yang bisa diganti nama tampilan, cara ucap, dan teks.
Setelah mengubah config: samakan naskah VO, lalu jalankan `node scripts/transcribe.mjs` dan `node scripts/make_words.mjs`
lagi, lalu render preview.

| Field | Fungsi | Catatan |
|---|---|---|
| `bahasa` | Bahasa VO untuk whisper | `'id'`, `'en'`, `'ms'`, `'es'`, ... |
| `judul1` | Baris judul besar | Angka di awal (mis. "12") berdenyut saat penanda montase. Teks panjang otomatis mengecil. |
| `judul2`, `judulMerek`, `judul3` | Baris 2 (kata + merek serif koral + bintang) dan baris 3 | Kosongkan `judul2`/`judul3` (`''`) kalau tidak perlu |
| `gaya[i].nama` | Nama di daftar layar | Urutan = urutan gambar, jangan ditukar |
| `gaya[i].ucap` | Awal kata yang terdengar di VO | Huruf kecil, boleh beberapa variasi ejaan |
| `ctaBaris1`, `ctaBaris2` | Pertanyaan di penutup | `*kata*` = serif miring koral |
| `ctaAjak`, `ctaKata`, `ctaTutup` | "Komen" / kata kunci besar / kalimat terakhir | Kata kunci panjang otomatis mengecil |
| `penanda.*` | Kata pemicu waktu di VO | montase, mozaik, merek, cta, ajak, kata |

## Contoh config bahasa Inggris
```js
bahasa: 'en',
judul1: '12 Animation Styles', judul2: 'made with', judulMerek: 'Claude', judul3: '(To Go Viral)',
gaya: [
  {nama: 'Pixel Art', ucap: ['pixel']}, {nama: 'Stick Figure', ucap: ['stick']},
  {nama: 'Paper Cut-out', ucap: ['paper']}, {nama: 'Shadow Puppet', ucap: ['shadow']},
  {nama: 'Chalkboard', ucap: ['chalk', 'black']}, {nama: 'Cardboard Diorama', ucap: ['cardboard', 'card']},
  {nama: 'Comic', ucap: ['comic']}, {nama: 'Neon', ucap: ['neon']},
  {nama: 'Watercolor', ucap: ['water']}, {nama: 'Claymation', ucap: ['clay']},
  {nama: 'Isometric', ucap: ['isomet', 'iso']}, {nama: 'Silent Film', ucap: ['silent']},
],
ctaBaris1: 'Want the *prompts*', ctaBaris2: 'for every style?',
ctaAjak: 'Comment', ctaKata: 'PROMPT', ctaTutup: "and I'll send them",
penanda: {montase: ['12', 'twelve'], mozaik: ['all', 'every'], merek: ['claude', 'cloud', 'clod'],
  cta: ['want', 'wanna'], ajak: ['comment', 'type'], kata: ['prompt', 'prom']},
```

## Lainnya (lanjutan)
| Yang diubah | File |
|---|---|
| Warna koral | `src/Main.jsx` konstanta `CORAL` |
| Adegan (objek yang digambar) | `adegan` di `src/config.js` ('bulan' / 'roket') atau adegan baru: `references/adegan-baru.md` |
| Volume SFX | kolom ke-3 di `src/sfx.js` |

Lembar aset 12 gaya: `npm run aset` -> `out/aset_12_gaya.png`. Studio interaktif: `npm run studio`.
