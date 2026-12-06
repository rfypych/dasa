// SFX UI lembut, disintesis sendiri (tanpa unduhan). node scripts/sfx_ui.mjs -> public/sfx/*.wav
import fs from 'node:fs';
import {writeWav24} from './wav.mjs';
const SR = 48000;
fs.mkdirSync('public/sfx', {recursive: true});
let seed = 1;
const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647) * 2 - 1;
const make = (name, dur, fn, gain = 1) => {
	const n = Math.round(dur * SR);
	const a = new Float32Array(n);
	let peak = 0;
	for (let i = 0; i < n; i++) {
		a[i] = fn(i / SR, i);
		peak = Math.max(peak, Math.abs(a[i]));
	}
	const g = (0.7 * gain) / (peak || 1);
	const fadeOut = Math.round(0.004 * SR);
	for (let i = 0; i < n; i++) a[i] *= g * Math.min(1, (n - 1 - i) / fadeOut);
	writeWav24(`public/sfx/${name}.wav`, [a], SR);
	console.log(name, dur);
};
const sin = (f, t) => Math.sin(2 * Math.PI * f * t);

// tik montase (3 variasi nada)
[2400, 2000, 2800].forEach((f, k) => make(`tick${k + 1}`, 0.045, (t) => (sin(f, t) * 0.8 + rnd() * 0.25) * Math.exp(-t * 110)));
// pop nama gaya (3 variasi)
[
	[950, 520],
	[1100, 600],
	[820, 460],
].forEach(([f0, f1], k) => {
	let ph = 0;
	make(`pop${k + 1}`, 0.11, (t) => {
		const f = f1 + (f0 - f1) * Math.exp(-t * 40);
		ph += (2 * Math.PI * f) / SR;
		return Math.sin(ph) * Math.exp(-t * 32) * Math.min(1, t * 2000);
	});
});
// whoosh geser kartu (3 variasi): derau lowpass dengan cutoff menyapu
[0.26, 0.24, 0.28].forEach((dur, k) => {
	let lp = 0, lp2 = 0;
	make(`whoosh${k + 1}`, dur, (t) => {
		const x = t / dur;
		const fc = 300 + 5200 * Math.sin(Math.PI * Math.min(1, x * 1.1)) ** 2 * (1 - k * 0.12);
		const al = 1 - Math.exp((-2 * Math.PI * fc) / SR);
		lp += al * (rnd() - lp);
		lp2 += al * (lp - lp2);
		return lp2 * Math.sin(Math.PI * x) ** 1.4;
	}, 0.75);
});
// whoosh rendah (transisi ke CTA)
{
	let lp = 0, lp2 = 0;
	const dur = 0.7;
	make('whooshLow', dur, (t) => {
		const x = t / dur;
		const fc = 120 + 1600 * Math.sin(Math.PI * x) ** 2;
		const al = 1 - Math.exp((-2 * Math.PI * fc) / SR);
		lp += al * (rnd() - lp);
		lp2 += al * (lp - lp2);
		return lp2 * Math.sin(Math.PI * x) ** 1.2 + sin(70 + 40 * x, t) * 0.25 * Math.sin(Math.PI * x);
	}, 0.85);
}
// kilau "Claude"
make('sparkle', 0.7, (t) => {
	let s = 0;
	[2093, 2637, 3136, 4186].forEach((f, i) => {
		const d = t - i * 0.06;
		if (d > 0) s += sin(f, d) * Math.exp(-d * 9) * 0.5;
	});
	return s;
}, 0.6);
// ding CTA (lonceng lembut)
make('ding', 1.1, (t) => (sin(880, t) + 0.45 * sin(1760.6, t) * Math.exp(-t * 3) + 0.2 * sin(2643, t) * Math.exp(-t * 6)) * Math.exp(-t * 3.2) * Math.min(1, t * 800), 0.75);
// pop besar "MAU"
{
	let ph = 0;
	make('popBig', 0.2, (t) => {
		const f = 300 + 500 * Math.exp(-t * 25);
		ph += (2 * Math.PI * f) / SR;
		return (Math.sin(ph) + rnd() * 0.15 * Math.exp(-t * 80)) * Math.exp(-t * 18) * Math.min(1, t * 1500);
	});
}
