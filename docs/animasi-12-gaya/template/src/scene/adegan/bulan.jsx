import React from 'react';
import {MiniClawd} from '../miniClawd.jsx';

// ADEGAN BAWAAN: Clawd mendarat di bulan dengan pendarat (lander).
// Koordinat objek: (0,0) = tengah bawah kaki di tanah, y ke atas negatif. Tinggi objek ~ 230.

const motion = (t, {G, TOUCH, rand}) => {
	const p = Math.min(1, Math.max(0, t / TOUCH));
	const a = t - TOUCH;
	const y = G - 360 * Math.pow(1 - p, 2.1);
	const x = 270 + Math.sin(t * 2.6) * 12 * (1 - p);
	const tilt = Math.sin(t * 2.6 + 0.7) * 4 * (1 - p);
	const sq = a > 0 ? 0.08 * Math.exp(-7 * a) * Math.cos(a * 24) : 0;
	const fl = 0.85 + 0.3 * rand(Math.floor(t * 30));
	const flame = a < 0 ? (0.6 + 0.4 * (1 - p)) * fl : Math.max(0, 1 - a / 0.14) * 0.5 * fl;
	const dust = a > -0.1 ? a + 0.1 : -1;
	const b = a - 0.22;
	const hop = b > 0 ? Math.abs(Math.sin(b * 8)) * 9 * Math.exp(-b * 1.1) : 0;
	const wave = b > 0 ? Math.min(1, b / 0.15) : 0;
	const waveAng = b > 0 ? Math.sin(b * 13) : 0;
	return {t, x, y, tilt, sq, flame, dust, hop, wave, waveAng, happy: a > 0.1, landed: a > 0};
};

const Subject = ({m, k, uid, noFlame}) => {
	const line = k.line;
	const sw = k.sw || 0;
	const ink = k.ink;
	const F = (c) => (line ? 'none' : c);
	const S = line || sw ? ink : 'none';
	const L = m.flame * 95;
	return (
		<g>
			{!noFlame && L > 2 && (
				<g>
					<path d={`M-20 -38 Q-12 ${-38 + L * 0.65} 0 ${-38 + L} Q12 ${-38 + L * 0.65} 20 -38 Z`} fill={line ? 'none' : k.flame1} stroke={line ? k.flameInk || ink : 'none'} strokeWidth={sw} opacity={0.95} />
					{!line && <path d={`M-10 -38 Q-6 ${-38 + L * 0.45} 0 ${-38 + L * 0.7} Q6 ${-38 + L * 0.45} 10 -38 Z`} fill={k.flame2} />}
				</g>
			)}
			<g stroke={line ? ink : k.leg} strokeWidth={line ? sw : 7} strokeLinecap="round" fill="none">
				<path d="M-62 -76 L-100 -6" />
				<path d="M-40 -64 L-92 -24" />
				<path d="M62 -76 L100 -6" />
				<path d="M40 -64 L92 -24" />
			</g>
			{!line && sw > 0 && (
				<g stroke={ink} strokeWidth={sw * 0.6} fill="none" opacity={0.6}>
					<path d="M-62 -76 L-100 -6" />
					<path d="M62 -76 L100 -6" />
				</g>
			)}
			<ellipse cx={-102} cy={-4} rx={17} ry={5} fill={F(k.pad)} stroke={S} strokeWidth={sw} />
			<ellipse cx={102} cy={-4} rx={17} ry={5} fill={F(k.pad)} stroke={S} strokeWidth={sw} />
			<path d="M-14 -64 L14 -64 L23 -38 L-23 -38 Z" fill={F(k.nozzle)} stroke={S} strokeWidth={sw} />
			<path d="M-74 -122 L74 -122 L80 -113 L80 -71 L74 -62 L-74 -62 L-80 -71 L-80 -113 Z" fill={F(k.foil)} stroke={S} strokeWidth={sw} />
			{!line && (
				<g>
					<path d="M-26 -122 L-26 -62 M26 -122 L26 -62" stroke={k.foilDk} strokeWidth={3} />
					<path d="M-70 -112 L-34 -112 L-40 -96 L-64 -100 Z" fill={k.foilHi} opacity={0.7} />
					<path d="M34 -84 L70 -88 L66 -72 L40 -72 Z" fill={k.foilDk} opacity={0.55} />
				</g>
			)}
			{line && <path d="M-26 -122 L-26 -62 M26 -122 L26 -62" stroke={ink} strokeWidth={sw * 0.7} fill="none" />}
			<path d="M-58 -122 L-64 -150 L-44 -180 L44 -180 L64 -150 L58 -122 Z" fill={F(k.cabin)} stroke={S} strokeWidth={sw} />
			{!line && <path d="M20 -180 L44 -180 L64 -150 L58 -122 L34 -122 Z" fill={k.cabinDk} opacity={0.9} />}
			<rect x={-15} y={-152} width={30} height={26} rx={3} fill={F(k.hatch || k.cabinDk)} stroke={S} strokeWidth={sw * 0.8} />
			<rect x={-72} y={-158} width={10} height={10} fill={F(k.cabinDk)} stroke={S} strokeWidth={sw * 0.7} />
			<rect x={62} y={-158} width={10} height={10} fill={F(k.cabinDk)} stroke={S} strokeWidth={sw * 0.7} />
			<path d="M40 -180 L56 -222" stroke={line ? ink : k.leg} strokeWidth={line ? sw : 3.5} />
			<ellipse cx={58} cy={-226} rx={13} ry={5} transform="rotate(-20 58 -226)" fill={F(k.cabin)} stroke={S} strokeWidth={sw * 0.8} />
			<defs>
				<clipPath id={`dome${uid}`}>
					<path d="M-42 -180 A42 42 0 0 1 42 -180 Z" />
				</clipPath>
			</defs>
			{!line && <path d="M-42 -180 A42 42 0 0 1 42 -180 Z" fill={k.domeBg || '#0d1020'} opacity={k.domeBgOp ?? 0.85} />}
			<g clipPath={`url(#dome${uid})`}>
				<MiniClawd m={m} k={k} />
			</g>
			<path d="M-42 -180 A42 42 0 0 1 42 -180 Z" fill={line ? 'none' : k.dome} opacity={line ? 1 : k.domeOp ?? 0.35} stroke={S} strokeWidth={sw} />
			{!line && <path d="M-28 -200 A30 30 0 0 1 -6 -216" stroke="#fff" strokeWidth={4} strokeLinecap="round" fill="none" opacity={0.7} />}
		</g>
	);
};

// Lubang ukir untuk gaya wayang (koordinat objek)
const Ukir = ({lite}) => (
	<g>
		{[-60, -45, -30, -12, 12, 30, 45, 60].map((x, i) => (
			<circle key={i} cx={x} cy={-102 + (i % 2) * 14} r={4} fill={lite} />
		))}
		<path d="M-66 -78 q12 -12 24 0 q12 12 24 0 q12 -12 24 0 q12 12 24 0 q12 -12 24 0" stroke={lite} strokeWidth={3} fill="none" />
		{[-40, 40].map((x) => (
			<circle key={x} cx={x} cy={-150} r={5} fill={lite} />
		))}
	</g>
);

export const bulan = {
	nama: 'Clawd mendarat di bulan',
	motion,
	Subject,
	Ukir,
	isoAsli: true, // gaya isometrik punya versi 3D khusus untuk adegan ini
	// titik di koordinat objek: tongkat wayang, tali diorama, label papan tulis, sapaan garis stik
	titik: {batang1: [-3, -70], batang2: [50, -190], tali: [1.4, -226], label: [38, -214], sapa: [48, -236]},
	// teks khas adegan di beberapa gaya
	teks: {pixel: 'LANDED!', sapa: 'halo!', papan: 'Pendaratan', label: 'Clawd', narasi: 'SEMENTARA ITU...', komikPre: 'WUSSS!', komik: 'BLAM!', neon: 'Mendarat', film: '~ Ke Bulan ~'},
};
