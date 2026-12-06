// node scripts/vo_env.mjs public/voice.wav [-42] [0.12]  -> daftar hening + bagian bicara
import {readWav, silences} from './wav.mjs';
const [file = 'public/voice.wav', thr = '-42', md = '0.12'] = process.argv.slice(2);
const {mono, sr} = readWav(file);
const dur = mono.length / sr;
const s = silences(mono, sr, +thr, +md);
console.log(`durasi ${dur.toFixed(3)} s, ${s.length} hening (< ${thr} dB, >= ${md} s)`);
let prev = 0;
for (const [a, b] of s) {
	if (a > prev) console.log(`BICARA ${prev.toFixed(2)}-${a.toFixed(2)}`);
	console.log(`  hening ${a.toFixed(2)}-${b.toFixed(2)} (${(b - a).toFixed(2)})`);
	prev = b;
}
if (prev < dur) console.log(`BICARA ${prev.toFixed(2)}-${dur.toFixed(2)}`);
