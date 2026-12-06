// Siapkan VO: konversi -> rapatkan jeda panjang (tanpa memotong kata) -> loudness -14 LUFS.
// Pemakaian (dari folder proyek): node scripts/vo_prep.mjs "<file VO .mp3/.m4a/.wav>"
// Hasil: public/voice.wav (asli), public/voice_tight.wav (rapat), public/voice_final.wav (dipakai video)
import ffmpeg from 'ffmpeg-static';
import {execFileSync, spawnSync} from 'node:child_process';
import fs from 'node:fs';
import {readWav, silences, writeWav24} from './wav.mjs';

const src = process.argv[2];
if (!src || !fs.existsSync(src)) {
	console.error('Pemakaian: node scripts/vo_prep.mjs "<file VO>"');
	process.exit(1);
}
fs.mkdirSync('public', {recursive: true});
execFileSync(ffmpeg, ['-v', 'error', '-y', '-i', src, '-vn', '-ar', '48000', '-c:a', 'pcm_s24le', 'public/voice.wav']);

// 1) rapatkan: hening > MAX dipendekkan jadi TARGET dengan membuang bagian TENGAH hening
//    (ujung kata yang pelan tetap utuh karena tepi hening tidak disentuh)
const MAX = 0.34;
const TARGET = 0.28;
const {chans, sr, mono} = readWav('public/voice.wav');
const n = chans[0].length;
const sil = silences(mono, sr, -42, MAX);
const keep = [];
let pos = 0, removed = 0;
for (const [a, b] of sil) {
	if (a < 0.05 || b > n / sr - 0.05) continue; // hening di awal/akhir file dibiarkan
	const cut = b - a - TARGET;
	const c0 = a + (b - a - cut) / 2;
	keep.push([pos, Math.round(c0 * sr)]);
	pos = Math.round((c0 + cut) * sr);
	removed += cut;
}
keep.push([pos, n]);
const fade = Math.round(0.005 * sr);
const total = keep.reduce((s, [a, b]) => s + b - a, 0);
const out = chans.map(() => new Float32Array(total));
let w = 0;
for (const [a, b] of keep) {
	for (let i = a; i < b; i++) {
		const k = keep.length > 1 ? Math.max(0, Math.min(1, (i - a) / fade, (b - 1 - i) / fade)) : 1;
		for (let c = 0; c < chans.length; c++) out[c][w] = chans[c][i] * k;
		w++;
	}
}
writeWav24('public/voice_tight.wav', out, sr);
console.log(`Rapatkan: ${(n / sr).toFixed(2)} s -> ${(total / sr).toFixed(2)} s (${keep.length - 1} jeda dipendekkan, buang ${removed.toFixed(2)} s)`);

// 2) loudness -14 LUFS, true peak -1.5 dBTP
execFileSync(ffmpeg, ['-v', 'error', '-y', '-i', 'public/voice_tight.wav', '-af', 'highpass=f=70,acompressor=threshold=-26dB:ratio=3:attack=4:release=90:makeup=2,loudnorm=I=-14:TP=-1.5:LRA=7', '-ar', '48000', '-c:a', 'pcm_s24le', 'public/voice_final.wav']);
const r = spawnSync(ffmpeg, ['-hide_banner', '-nostats', '-i', 'public/voice_final.wav', '-af', 'ebur128=peak=true', '-f', 'null', '-'], {encoding: 'utf8'});
const sum = (r.stderr || '').split('Summary:')[1] || '';
const I = (sum.match(/I:\s+(-?[\d.]+) LUFS/) || [])[1];
const TP = (sum.match(/Peak:\s+(-?[\d.]+) dBFS/) || [])[1];
console.log(`voice_final.wav: ${I} LUFS, true peak ${TP} dBTP (target -14 LUFS, <= -1 dBTP)`);
console.log('Lanjut: node scripts/transcribe.mjs');
