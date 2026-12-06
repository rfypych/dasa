import React from 'react';
import {rand} from '../lib';
import {CONFIG} from '../config.js';
import {DAFTAR_ADEGAN} from './adegan/index.js';
export {MiniClawd} from './miniClawd.jsx';

// Inti bersama 12 gaya. Kanvas kartu 540x960 (9:16). Tanah di y=G.
// ADEGAN (objek + gerak + teks khas) dipilih lewat CONFIG.adegan -> file di src/scene/adegan/.
export const VW = 540;
export const VH = 960;
export const G = 790;
export const TOUCH = 1.0; // detik lokal "momen utama" (mendarat / lepas landas / melompat ...)
export const LS = 1.45; // skala objek di kartu

export const ADEGAN = DAFTAR_ADEGAN[CONFIG.adegan] || DAFTAR_ADEGAN.bulan;
export const TEKS = ADEGAN.teks;
export const TITIK = ADEGAN.titik;

export const stepT = (t, fps = 12) => Math.floor(t * fps + 1e-6) / fps;

// Gerak bersama (t = detik lokal kartu). Kontrak hasil: lihat references/adegan-baru.md
export const motion = (t) => ADEGAN.motion(t, {G, TOUCH, rand});

// Bintang & elemen langit bersama
export const STARS = Array.from({length: 46}, (_, i) => ({x: rand(i + 1) * 540, y: rand(i + 91) * 690, r: 0.8 + rand(i + 51) * 2.2, tw: rand(i + 7) * 6}));
export const EARTH = {x: 418, y: 175, r: 42};
export const CRATERS = [
	[86, 858, 42, 10],
	[428, 900, 56, 13],
	[250, 930, 30, 7],
	[492, 826, 20, 5],
	[170, 820, 16, 4],
];
export const groundPath = (dy = 0) => `M0 ${G + 8 + dy} Q140 ${G - 14 + dy} 270 ${G + 2 + dy} T540 ${G - 6 + dy} L540 960 L0 960 Z`;

// Debu / kepulan di tanah (m.dust = umur kepulan dalam detik, -1 = belum ada; m.dustX opsional)
export const dustPuffs = (m, n = 14) => {
	if (m.dust < 0) return [];
	const age = m.dust;
	const cx = m.dustX ?? m.x;
	return Array.from({length: n}, (_, i) => {
		const side = i % 2 ? 1 : -1;
		const r = 0.35 + rand(i + 3) * 0.65;
		const k = 1 - Math.exp(-age * 3.2);
		return {
			x: cx + side * (30 + k * 210 * r),
			y: G - 4 - k * 26 * rand(i + 9) - Math.sin(Math.min(1, age) * Math.PI) * 10 * r,
			r: 7 + k * 26 * r,
			o: Math.max(0, 1 - age / 1.5) * (0.55 + 0.45 * rand(i + 5)),
		};
	});
};

// ---------- Objek adegan di posisi gerak ----------
// k = palet gaya (lihat references/adegan-baru.md). children digambar di koordinat objek (label, ukiran, dll).
export const LanderShape = ({m, k, uid = 'a', noFlame = false, children}) => {
	const S = ADEGAN.Subject;
	return (
		<g transform={`translate(${m.x} ${m.y}) rotate(${m.tilt || 0}) scale(${(1 + (m.sq || 0)) * LS} ${(1 - (m.sq || 0)) * LS})`}>
			<S m={m} k={k} uid={uid} noFlame={noFlame} />
			{children}
		</g>
	);
};

// Svg pembungkus kartu
export const Frame = ({children, bg = '#000'}) => (
	<svg viewBox={`0 0 ${VW} ${VH}`} width="100%" height="100%" preserveAspectRatio="xMidYMid slice" style={{display: 'block', background: bg}}>
		{children}
	</svg>
);
