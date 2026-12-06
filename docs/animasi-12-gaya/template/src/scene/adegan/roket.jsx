import React from 'react';
import {MiniClawd} from '../miniClawd.jsx';

// CONTOH ADEGAN KEDUA: Clawd meluncur naik roket.
// Koordinat objek: (0,0) = tengah bawah sirip di tanah, y ke atas negatif. Tinggi objek ~ 372.
// Momen utama (TOUCH = 1.0 s) = lepas landas.

const motion = (t, {G, TOUCH, rand}) => {
	const a = t - TOUCH;
	const rumble = a < 0 ? Math.min(1, Math.max(0, t / TOUCH)) : 1;
	const shake = a < 0.15 ? (rand(Math.floor(t * 40)) - 0.5) * 6 * rumble : 0;
	const up = a > 0 ? 430 * Math.pow(a, 1.6) : 0;
	const fl = 0.85 + 0.3 * rand(Math.floor(t * 30));
	const b = a - 0.15;
	return {
		t,
		x: 270 + shake,
		y: G - up,
		tilt: a > 0 ? Math.sin(a * 3) * 1.5 : shake * 0.3,
		sq: a > 0 && a < 0.3 ? -0.05 * Math.sin((a / 0.3) * Math.PI) : 0, // memanjang sedikit saat lepas landas
		flame: (a < 0 ? 0.25 + 0.55 * rumble : 1.15) * fl,
		dust: t > 0.55 ? t - 0.55 : -1, // kepulan mulai sebelum lepas landas
		dustX: 270,
		hop: 0,
		wave: b > 0 ? Math.min(1, b / 0.15) : 0,
		waveAng: b > 0 ? Math.sin(b * 13) : 0,
		happy: a > 0.1,
		landed: a > 0, // "momen utama sudah terjadi"
	};
};

const BODY = 'M-44 -44 L-44 -280 Q-44 -330 0 -372 Q44 -330 44 -280 L44 -44 Z';

const Subject = ({m, k, uid, noFlame}) => {
	const line = k.line;
	const sw = k.sw || 0;
	const ink = k.ink;
	const F = (c) => (line ? 'none' : c);
	const S = line || sw ? ink : 'none';
	const L = m.flame * 130;
	return (
		<g>
			{!noFlame && L > 2 && (
				<g>
					<path d={`M-26 -14 Q-18 ${-14 + L * 0.65} 0 ${-14 + L} Q18 ${-14 + L * 0.65} 26 -14 Z`} fill={line ? 'none' : k.flame1} stroke={line ? k.flameInk || ink : 'none'} strokeWidth={sw} opacity={0.95} />
					{!line && <path d={`M-13 -14 Q-8 ${-14 + L * 0.45} 0 ${-14 + L * 0.7} Q8 ${-14 + L * 0.45} 13 -14 Z`} fill={k.flame2} />}
				</g>
			)}
			{/* sirip kiri-kanan (belakang badan) */}
			<path d="M-40 -124 L-88 -32 L-88 0 L-40 -46 Z" fill={F(k.foil)} stroke={S} strokeWidth={sw} />
			<path d="M40 -124 L88 -32 L88 0 L40 -46 Z" fill={F(k.foilDk || k.foil)} stroke={S} strokeWidth={sw} />
			{/* nosel */}
			<path d="M-24 -46 L24 -46 L31 -14 L-31 -14 Z" fill={F(k.nozzle)} stroke={S} strokeWidth={sw} />
			{/* badan */}
			<path d={BODY} fill={F(k.cabin)} stroke={S} strokeWidth={sw} />
			{!line && <path d="M16 -46 L16 -300 Q30 -318 44 -280 L44 -46 Z" fill={k.cabinDk} opacity={0.85} />}
			{/* hidung */}
			<path d="M-31 -320 Q-15 -350 0 -372 Q15 -350 31 -320 Q0 -312 -31 -320 Z" fill={F(k.foil)} stroke={S} strokeWidth={sw} />
			{/* pita */}
			<rect x={-44} y={-112} width={88} height={16} fill={F(k.foilDk || k.foil)} stroke={S} strokeWidth={sw * 0.8} />
			{/* sirip tengah */}
			<rect x={-6} y={-96} width={12} height={84} rx={3} fill={F(k.foilDk || k.foil)} stroke={S} strokeWidth={sw * 0.8} />
			{/* paku keling */}
			{[-150, -165, -260, -275].map((y, i) => (
				<circle key={i} cx={i % 2 ? 28 : -28} cy={y} r={3.5} fill={F(k.cabinDk)} stroke={S} strokeWidth={sw * 0.5} />
			))}
			{/* jendela + Clawd */}
			<defs>
				<clipPath id={`win${uid}`}>
					<circle cx={0} cy={-212} r={31} />
				</clipPath>
			</defs>
			{!line && <circle cx={0} cy={-212} r={31} fill={k.domeBg || '#0d1020'} opacity={k.domeBgOp ?? 0.9} />}
			<g clipPath={`url(#win${uid})`}>
				<g transform="translate(0 -60) scale(0.78)">
					<MiniClawd m={m} k={k} />
				</g>
			</g>
			<circle cx={0} cy={-212} r={31} fill={line ? 'none' : k.dome} opacity={line ? 1 : k.domeOp ?? 0.35} />
			<circle cx={0} cy={-212} r={34} fill="none" stroke={line ? ink : k.leg} strokeWidth={line ? sw : 7} />
			{!line && <path d="M-18 -226 A22 22 0 0 1 -4 -236" stroke="#fff" strokeWidth={4} strokeLinecap="round" fill="none" opacity={0.7} />}
		</g>
	);
};

// Lubang ukir untuk gaya wayang
const Ukir = ({lite}) => (
	<g>
		{[-140, -160, -180, -250, -270, -290].map((y, i) => (
			<circle key={i} cx={i % 2 ? 22 : -22} cy={y} r={4} fill={lite} />
		))}
		<path d="M-40 -104 q10 -10 20 0 q10 10 20 0 q10 -10 20 0 q10 10 20 0" stroke={lite} strokeWidth={3} fill="none" />
		<circle cx={-64} cy={-40} r={5} fill={lite} />
		<circle cx={64} cy={-40} r={5} fill={lite} />
	</g>
);

export const roket = {
	nama: 'Clawd meluncur naik roket',
	motion,
	Subject,
	Ukir,
	isoAsli: false, // gaya isometrik memakai gambar datar di atas pulau
	titik: {batang1: [0, -40], batang2: [40, -262], tali: [0, -372], label: [30, -232], sapa: [40, -300]},
	teks: {pixel: 'LIFTOFF!', sapa: 'dadah!', papan: 'Peluncuran', label: 'Clawd', narasi: 'HITUNG MUNDUR...', komikPre: '3.. 2.. 1..', komik: 'BRRUM!', neon: 'Meluncur', film: '~ Ke Angkasa ~'},
};
