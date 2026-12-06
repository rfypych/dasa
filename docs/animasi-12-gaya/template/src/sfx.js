import {LIST, W} from './words.js';

// [detik, nama file di public/sfx (tanpa .wav), volume]
// Semua bunyi jatuh di momen gambar (lihat Main.jsx); waktu dari src/words.js.
const S = [];
const MONT = (W.mozaik - W.montase) / 12;
// montase 12 gaya (kartu ganti cepat)
for (let k = 0; k < 12; k++) S.push([W.montase + k * MONT, `tick${(k % 3) + 1}`, 0.32]);
// mozaik: ubin muncul bergiliran (bunyi tiap 3 ubin)
for (let k = 0; k < 12; k += 3) S.push([W.mozaik + k * 0.06, `pop${((k / 3) % 3) + 1}`, 0.28]);
// kilau nama merek di judul
S.push([W.merek - 0.02, 'sparkle', 0.4]);
// zoom mozaik -> gaya pertama
S.push([LIST[0] - 0.22, 'whoosh3', 0.42]);
// geser kartu tiap nama gaya
for (let i = 1; i < LIST.length; i++) S.push([LIST[i] - 0.09, `whoosh${(i % 3) + 1}`, 0.38]);
// penutup
S.push([W.cta - 0.26, 'whooshLow', 0.55]);
S.push([W.kata - 0.02, 'popBig', 0.5]);
S.push([W.kata + 0.06, 'ding', 0.32]);
S.push([W.tutup - 0.02, 'pop2', 0.22]);

export const SFX = S.filter(([s]) => s >= 0);
