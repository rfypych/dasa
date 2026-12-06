// Pembaca/penulis WAV PCM sederhana (pengganti numpy/soundfile di Windows tanpa Python).
import fs from 'node:fs';

export function readWav(file) {
	const b = fs.readFileSync(file);
	let p = 12, fmt = null, data = null;
	while (p < b.length - 8) {
		const id = b.toString('ascii', p, p + 4);
		const size = b.readUInt32LE(p + 4);
		if (id === 'fmt ') fmt = {ch: b.readUInt16LE(p + 10), sr: b.readUInt32LE(p + 12), bits: b.readUInt16LE(p + 22), fmt: b.readUInt16LE(p + 8)};
		if (id === 'data') data = b.subarray(p + 8, p + 8 + size);
		p += 8 + size + (size % 2);
	}
	const {ch, sr, bits} = fmt;
	const bps = bits / 8;
	const n = Math.floor(data.length / (bps * ch));
	const chans = Array.from({length: ch}, () => new Float32Array(n));
	for (let i = 0; i < n; i++) {
		for (let c = 0; c < ch; c++) {
			const o = (i * ch + c) * bps;
			let v;
			if (bits === 16) v = data.readInt16LE(o) / 32768;
			else if (bits === 24) v = data.readIntLE(o, 3) / 8388608;
			else if (bits === 32 && fmt.fmt === 3) v = data.readFloatLE(o);
			else v = data.readInt32LE(o) / 2147483648;
			chans[c][i] = v;
		}
	}
	const mono = new Float32Array(n);
	for (let i = 0; i < n; i++) { let s = 0; for (let c = 0; c < ch; c++) s += chans[c][i]; mono[i] = s / ch; }
	return {sr, ch, chans, mono};
}

export function writeWav24(file, chans, sr) {
	const ch = chans.length, n = chans[0].length;
	const data = Buffer.alloc(n * ch * 3);
	for (let i = 0; i < n; i++) for (let c = 0; c < ch; c++) {
		const v = Math.max(-1, Math.min(1, chans[c][i]));
		data.writeIntLE(Math.round(v * 8388607), (i * ch + c) * 3, 3);
	}
	const h = Buffer.alloc(44);
	h.write('RIFF', 0); h.writeUInt32LE(36 + data.length, 4); h.write('WAVE', 8);
	h.write('fmt ', 12); h.writeUInt32LE(16, 16); h.writeUInt16LE(1, 20); h.writeUInt16LE(ch, 22);
	h.writeUInt32LE(sr, 24); h.writeUInt32LE(sr * ch * 3, 28); h.writeUInt16LE(ch * 3, 32); h.writeUInt16LE(24, 34);
	h.write('data', 36); h.writeUInt32LE(data.length, 40);
	fs.writeFileSync(file, Buffer.concat([h, data]));
}

// Envelope RMS dB per blok
export function envDb(mono, sr, block = 0.02) {
	const bs = Math.round(sr * block), out = [];
	for (let i = 0; i + bs <= mono.length; i += bs) {
		let s = 0; for (let j = 0; j < bs; j++) s += mono[i + j] ** 2;
		out.push(10 * Math.log10(s / bs + 1e-12));
	}
	return out;
}

// Hening: rentang blok < thr dB lebih panjang dari minDur
export function silences(mono, sr, thr = -42, minDur = 0.12, block = 0.02) {
	const e = envDb(mono, sr, block), res = [];
	let st = null;
	for (let i = 0; i <= e.length; i++) {
		const q = i < e.length && e[i] < thr;
		if (q && st === null) st = i;
		if (!q && st !== null) { const a = st * block, b = i * block; if (b - a >= minDur) res.push([a, b]); st = null; }
	}
	return res;
}
