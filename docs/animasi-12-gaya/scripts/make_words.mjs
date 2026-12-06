// Bikin src/words.js OTOMATIS dari transkrip whisper (public/captions.json) + jeda suara (public/voice_final.wav).
// Kata yang dicari diambil dari src/config.js (CONFIG.gaya[].ucap dan CONFIG.penanda), jadi bisa bahasa apa saja.
// Pemakaian (dari folder proyek): node scripts/make_words.mjs
// Struktur VO yang diharapkan: [pembuka] -> [12 nama gaya berurutan] -> [penutup/CTA].
import fs from 'node:fs';
import path from 'node:path';
import {pathToFileURL} from 'node:url';
import {readWav, silences} from './wav.mjs';

const {CONFIG} = await import(pathToFileURL(path.resolve('src/config.js')).href);
const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]/g, '');
const caps = JSON.parse(fs.readFileSync('public/captions.json', 'utf8'));
const toks = caps.map((c) => ({w: norm(c.text), s: c.startMs / 1000, e: c.endMs / 1000})).filter((x) => x.w);
const {mono, sr} = readWav('public/voice_final.wav');
const DUR = mono.length / sr;
const END = toks.length ? Math.min(DUR, toks[toks.length - 1].e) : DUR;

// awal tiap bagian bicara (akhir hening) -> lebih tepat dari timestamp whisper
const ons = [0, ...silences(mono, sr, -42, 0.1).map(([, b]) => b)];
const snap = (t) => {
	let best = t, bd = 0.26;
	for (const o of ons) if (Math.abs(o - t) < bd && o - t < 0.2) (best = o), (bd = Math.abs(o - t));
	return +best.toFixed(2);
};
// cocok: awalan sama, atau beda ejaan kecil (jarak edit)
const lev = (a, b) => {
	const d = Array.from({length: a.length + 1}, (_, i) => [i, ...Array(b.length).fill(0)]);
	for (let j = 1; j <= b.length; j++) d[0][j] = j;
	for (let i = 1; i <= a.length; i++) for (let j = 1; j <= b.length; j++) d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
	return d[a.length][b.length];
};
const match = (w, alts) =>
	alts.some((x) => {
		const a = norm(x);
		if (!a) return false;
		if (w.startsWith(a)) return true;
		if (a.length >= 4 && a.startsWith(w) && w.length >= 3) return true;
		return a.length >= 4 && lev(w.slice(0, a.length + 1), a) <= (a.length >= 7 ? 2 : 1);
	});
const findIdx = (alts, from, to = toks.length) => {
	for (let i = Math.max(0, from); i < Math.min(to, toks.length); i++) if (match(toks[i].w, alts)) return i;
	return -1;
};

const miss = [];
// ---- 12 nama gaya (berurutan) ----
const LIST = Array(12).fill(null);
const listIdx = Array(12).fill(-1);
let ptr = 0;
CONFIG.gaya.slice(0, 12).forEach((g, i) => {
	const j = findIdx(g.ucap, ptr, ptr + 16);
	if (j >= 0) {
		listIdx[i] = j;
		LIST[i] = snap(toks[j].s);
		ptr = j + 1;
	} else miss.push(`gaya ${i + 1} (${g.nama})`);
});
const firstFound = listIdx.findIndex((x) => x >= 0);
if (firstFound < 0) {
	console.error('GAGAL: tidak ada satu pun nama gaya yang ketemu di transkrip. Cek bahasa di src/config.js dan isi VO.');
	process.exit(1);
}
// isi yang tidak ketemu dengan interpolasi / ekstrapolasi
for (let i = 0; i < 12; i++) {
	if (LIST[i] != null) continue;
	let a = i - 1; while (a >= 0 && LIST[a] == null) a--;
	let b = i + 1; while (b < 12 && LIST[b] == null) b++;
	if (a >= 0 && b < 12) LIST[i] = +(LIST[a] + ((LIST[b] - LIST[a]) * (i - a)) / (b - a)).toFixed(2);
	else if (a >= 0) LIST[i] = +(LIST[a] + 0.85 * (i - a)).toFixed(2);
	else LIST[i] = +(LIST[b] - 0.85 * (b - i)).toFixed(2);
}
const lastIdx = Math.max(...listIdx);

// ---- pembuka: penanda di antara awal VO dan gaya pertama ----
const P = CONFIG.penanda;
const hookEndIdx = listIdx[firstFound];
const H0 = toks[0] ? toks[0].s : 0;
const H1 = LIST[0];
const W = {};
const mi = findIdx(P.montase, 0, hookEndIdx);
W.montase = mi >= 0 ? toks[mi].s : H0 + (H1 - H0) * 0.25;
if (mi < 0) miss.push('penanda montase');
const zi = findIdx(P.mozaik, Math.max(0, mi + 1), hookEndIdx);
W.mozaik = zi >= 0 ? toks[zi].s : H0 + (H1 - H0) * 0.6;
if (zi < 0) miss.push('penanda mozaik');
const ki = findIdx(P.merek, Math.max(0, zi + 1), hookEndIdx);
W.merek = ki >= 0 ? toks[ki].s : H0 + (H1 - H0) * 0.85;
W.merekEnd = ki >= 0 ? toks[ki].e : W.merek + 0.4;
if (ki < 0) miss.push('penanda merek');

// ---- penutup ----
const afterList = lastIdx + 1;
let ci = findIdx(P.cta, afterList);
if (ci < 0) {
	miss.push('penanda cta');
	ci = toks.findIndex((x, i) => i >= afterList && x.s > LIST[11] + 0.6);
}
W.cta = ci >= 0 ? snap(toks[ci].s) : +(LIST[11] + 0.9).toFixed(2);
const ai = findIdx(P.ajak, Math.max(afterList, ci + 1));
if (ai < 0) miss.push('penanda ajak');
W.ajak = ai >= 0 ? snap(toks[ai].s) : +(W.cta + (END - W.cta) * 0.45).toFixed(2);
const qi = ai >= 0 ? findIdx(P.kata, ai + 1, ai + 4) : -1;
if (qi < 0) miss.push('kata kunci CTA');
W.kata = qi >= 0 ? toks[qi].s : W.ajak + 0.3;
W.kataEnd = qi >= 0 ? toks[qi].e : W.kata + 0.4;
const ti = qi >= 0 ? qi + 1 : ai >= 0 ? ai + 2 : -1;
W.tutup = ti >= 0 && ti < toks.length ? toks[ti].s : W.kataEnd + 0.1;
W.end = +END.toFixed(2);

// urutan wajib naik, rapikan bila perlu
const fix = (k, min) => {
	if (!(W[k] > min)) W[k] = +(min + 0.2).toFixed(2);
};
fix('montase', 0.05);
fix('mozaik', W.montase + 0.6);
fix('merek', W.mozaik + 0.2);
if (W.merek > LIST[0] - 0.1) W.merek = +(LIST[0] - 0.3).toFixed(2);
fix('merekEnd', W.merek);
fix('cta', LIST[11] + 0.3);
fix('ajak', W.cta + 0.4);
fix('kata', W.ajak);
fix('kataEnd', W.kata);
fix('tutup', W.kata);
fix('end', W.tutup);
for (const k of Object.keys(W)) W[k] = +W[k].toFixed(2);
const nextTok = toks[Math.min(toks.length - 1, lastIdx + 1)];
let LIST_END = nextTok && nextTok.s < W.cta ? nextTok.e : LIST[11] + 0.75;
LIST_END = +Math.min(LIST_END, W.cta - 0.15).toFixed(2);
const TOTAL = Math.ceil((DUR + 0.6) * 20) / 20;

fs.writeFileSync(
	'src/words.js',
	`// DIBUAT OTOMATIS oleh scripts/make_words.mjs dari public/captions.json + public/voice_final.wav.
// Boleh dikoreksi manual (detik). Menjalankan ulang script akan menimpa file ini.
export const VO_DUR = ${DUR.toFixed(3)};
// montase = mulai ganti cepat 12 gaya | mozaik = mozaik 3x4 | merek = kilau nama merek di judul
// cta = mulai penutup gelap | ajak = kata ajakan | kata = kata kunci CTA | tutup = kalimat terakhir | end = akhir suara
export const W = ${JSON.stringify(W, null, '\t')};
// Detik saat tiap nama gaya mulai diucapkan (urut sama dengan CONFIG.gaya)
export const LIST = ${JSON.stringify(LIST)};
export const LIST_END = ${LIST_END};
export const TOTAL = ${TOTAL}; // VO + 0.6 s tahan penutup
`,
);

console.log(`VO ${DUR.toFixed(2)} s -> video ${TOTAL} s\n`);
console.log(`PEMBUKA  montase ${W.montase} | mozaik ${W.mozaik} | merek ${W.merek}`);
console.log('DAFTAR GAYA');
CONFIG.gaya.slice(0, 12).forEach((g, i) => console.log(`  ${String(i + 1).padStart(2)}. ${g.nama.padEnd(16)} ${LIST[i].toFixed(2)} s${listIdx[i] < 0 ? '  (DITEBAK)' : ''}`));
console.log(`PENUTUP  cta ${W.cta} | ajak ${W.ajak} | kata ${W.kata} | tutup ${W.tutup} | end ${W.end}`);
if (miss.length) console.log(`\nPERHATIAN: tidak ketemu di transkrip -> waktunya diperkirakan: ${miss.join(', ')}.\nTambahkan ejaan yang terdengar ke src/config.js (ucap / penanda), atau koreksi detik di src/words.js.`);
else console.log('\nOK: semua penanda ketemu, src/words.js sudah ditulis.');
