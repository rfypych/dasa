import React from 'react';
import {rand, SANS, HAND, SERIF} from '../lib';
import {ADEGAN, CRATERS, EARTH, Frame, G, LS, LanderShape, STARS, TEKS, TITIK, TOUCH, VH, VW, dustPuffs, groundPath, motion, stepT} from './core';

// 12 gaya, satu adegan. Tiap komponen: ({t, uid}) -> <svg 540x960>. t = detik lokal (sentuh tanah di t=1.0).

const torn = (y0, amp, seed, step = 18) => {
	let d = `M-10 ${y0}`;
	for (let x = 0; x <= VW + 20; x += step) d += ` L${x} ${y0 + (rand(seed + x) - 0.5) * amp + Math.sin(x / 70 + seed) * amp * 0.8}`;
	return d + ` L${VW + 10} ${VH + 10} L-10 ${VH + 10} Z`;
};
const star5 = (cx, cy, r) => {
	let d = '';
	for (let i = 0; i < 10; i++) {
		const a = (Math.PI / 5) * i - Math.PI / 2;
		const rr = i % 2 ? r * 0.45 : r;
		d += `${i ? 'L' : 'M'}${(cx + Math.cos(a) * rr).toFixed(1)} ${(cy + Math.sin(a) * rr).toFixed(1)}`;
	}
	return d + 'Z';
};

// ---------------- 1. PIXEL ART ----------------
export const PixelArt = ({t, uid = 'p', small = false}) => {
	const ts = stepT(t, 12);
	const m = motion(ts);
	const k = {foil: '#f8b800', foilDk: '#ac7c00', foilHi: '#fce0a8', cabin: '#fcfcfc', cabinDk: '#a4a4a4', hatch: '#686868', leg: '#bcbcbc', pad: '#787878', nozzle: '#545454', dome: '#3cbcfc', domeOp: 0.3, domeBg: '#0038a8', domeBgOp: 1, clawd: '#f87858', clawdDk: '#a81000', eye: '#000', flame1: '#f83800', flame2: '#fce0a8', ink: '#000'};
	const C = 10;
	return (
		<Frame bg="#0c0c2c">
			<defs>
				<filter id={`px${uid}`} x="0" y="0" width={VW} height={VH} filterUnits="userSpaceOnUse" primitiveUnits="userSpaceOnUse">
					<feFlood x={C / 2 - 3} y={C / 2 - 3} width="6" height="6" />
					<feComposite width={C} height={C} />
					<feTile result="a" />
					<feComposite in="SourceGraphic" in2="a" operator="in" />
					<feMorphology operator="dilate" radius={C / 2 - 3} />
				</filter>
			</defs>
			<g filter={small ? undefined : `url(#px${uid})`}>
				<rect width={VW} height={VH} fill="#0c0c2c" />
				<rect y={420} width={VW} height={380} fill="#1c1c4c" />
				{STARS.map((s, i) => ((Math.floor(ts * 4) + i) % 7 ? <rect key={i} x={s.x} y={s.y} width={s.r > 2 ? 12 : 6} height={s.r > 2 ? 12 : 6} fill={i % 5 ? '#fcfcfc' : '#fce0a8'} /> : null))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} fill="#0078f8" />
				<path d="M392 150 l22 -8 l10 18 l-14 14 l-18 -6 Z M430 186 l20 -4 l6 16 l-18 10 Z" fill="#00b800" />
				<circle cx={EARTH.x + 14} cy={EARTH.y - 12} r={EARTH.r} fill="none" stroke="#3cbcfc" strokeWidth={6} opacity={0.5} />
				<path d={groundPath()} fill="#9c9c9c" />
				<path d={groundPath(26)} fill="#7c7c7c" />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry + 4} fill="#545454" />
				))}
				{dustPuffs(m, 10).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r} fill="#d8d8d8" opacity={d.o > 0.3 ? 1 : 0} />
				))}
				<LanderShape m={m} k={k} uid={uid} />
			</g>
			<g fontFamily="Pixel" fontWeight={700} fill="#fcfcfc" fontSize={22}>
				<text x={22} y={42}>1UP 001200</text>
				<text x={518} y={42} textAnchor="end" fill="#fce0a8">BULAN 1-1</text>
				{m.landed && Math.floor(ts * 4) % 2 === 0 && (
					<text x={270} y={330} textAnchor="middle" fontSize={34} fill="#f8b800">
						{TEKS.pixel}
					</text>
				)}
			</g>
		</Frame>
	);
};

// ---------------- 2. GARIS STIK ----------------
export const StickFigure = ({t, uid = 's'}) => {
	const m = motion(t);
	const ink = '#24211d';
	const k = {line: true, sw: 3.6, ink, eye: ink};
	const seed = Math.floor(t * 8);
	return (
		<Frame bg="#f7f2e5">
			<defs>
				<filter id={`boil${uid}`}>
					<feTurbulence type="fractalNoise" baseFrequency="0.035" numOctaves="2" seed={seed} />
					<feDisplacementMap in="SourceGraphic" scale="5" xChannelSelector="R" yChannelSelector="G" />
				</filter>
			</defs>
			{Array.from({length: 26}, (_, i) => (
				<line key={i} x1={0} x2={VW} y1={40 + i * 36} y2={40 + i * 36} stroke="#c9d6ee" strokeWidth={1.5} />
			))}
			<line x1={62} x2={62} y1={0} y2={VH} stroke="#eea0a0" strokeWidth={2} />
			<g filter={`url(#boil${uid})`} fill="none" stroke={ink} strokeWidth={3.2} strokeLinecap="round" strokeLinejoin="round">
				{STARS.filter((_, i) => i % 3 === 0).map((s, i) => (
					<path key={i} d={`M${s.x - 6} ${s.y}L${s.x + 6} ${s.y}M${s.x} ${s.y - 6}L${s.x} ${s.y + 6}`} strokeWidth={2.4} />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} />
				<path d="M392 150 q14 -10 26 0 q6 14 -8 18 q-12 4 -18 -18 M432 186 q12 -6 18 6 q-6 12 -18 4" strokeWidth={2.4} />
				<path d={`M0 ${G + 8} Q140 ${G - 14} 270 ${G + 2} T540 ${G - 6}`} />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<path key={i} d={`M${x - rx} ${y} Q${x} ${y + ry * 2.2} ${x + rx} ${y}`} strokeWidth={2.6} />
				))}
				{dustPuffs(m, 8).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r * 0.6} opacity={d.o} strokeWidth={2.4} />
				))}
				<LanderShape m={m} k={k} uid={uid}>
					{m.happy && (
						<g>
							<path d={`M${TITIK.sapa[0]} ${TITIK.sapa[1]} q30 -26 62 -18`} strokeWidth={2.4} />
							<text x={TITIK.sapa[0] + 64} y={TITIK.sapa[1] - 14} fontFamily={HAND} fontSize={30} fill={ink} stroke="none">
								{TEKS.sapa}
							</text>
						</g>
					)}
				</LanderShape>
			</g>
		</Frame>
	);
};

// ---------------- 3. KERTAS POTONG ----------------
export const PaperCut = ({t, uid = 'k'}) => {
	const ts = stepT(t, 12);
	const m = motion(ts);
	const j = (rand(Math.floor(ts * 12)) - 0.5) * 1.6;
	const k = {foil: '#e8b13c', foilDk: '#b9812a', foilHi: '#f6d27a', cabin: '#efe8da', cabinDk: '#c9c0ad', hatch: '#9e947e', leg: '#7c7a80', pad: '#5d5b62', nozzle: '#5d5b62', dome: '#a8e0e8', domeOp: 0.45, domeBg: '#24365f', domeBgOp: 1, clawd: '#e9805d', clawdDk: '#b85a3d', eye: '#1c1410', flame1: '#f06a35', flame2: '#ffd36e', ink: '#000'};
	return (
		<Frame bg="#1f2f57">
			<defs>
				<filter id={`sh${uid}`} x="-20%" y="-20%" width="140%" height="140%">
					<feDropShadow dx="3" dy="6" stdDeviation="3.5" floodColor="#0a0f22" floodOpacity="0.45" />
				</filter>
				<filter id={`grain${uid}`} x="0" y="0" width="100%" height="100%">
					<feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="4" />
					<feColorMatrix type="matrix" values="0 0 0 0 0.5  0 0 0 0 0.45  0 0 0 0 0.4  0 0 0 0.9 -0.35" />
				</filter>
			</defs>
			<rect width={VW} height={VH} fill="#22335f" />
			<g filter={`url(#sh${uid})`}>
				{STARS.filter((_, i) => i % 3 === 1).map((s, i) => (
					<path key={i} d={star5(s.x, s.y, 7 + s.r * 2)} fill="#f4e7c5" transform={`rotate(${s.tw * 10} ${s.x} ${s.y})`} />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r + 4} fill="#5b8fd1" />
				<path d="M386 150 q20 -22 40 -6 q10 18 -10 22 q-22 6 -30 -16 Z M430 184 q18 -6 24 10 q-10 14 -24 6 Z" fill="#7fb069" />
				<path d={torn(G - 90, 24, 3, 30)} fill="#6d6a86" />
				<path d={torn(G, 14, 7)} fill="#cfc8b8" />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry + 3} fill="#a79f8e" />
				))}
				{dustPuffs(m, 10).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r} fill="#efe6d2" opacity={d.o} />
				))}
				<g transform={`rotate(${j} ${m.x} ${m.y - 120})`}>
					<LanderShape m={m} k={k} uid={uid} />
				</g>
			</g>
			<rect width={VW} height={VH} filter={`url(#grain${uid})`} opacity={0.35} style={{mixBlendMode: 'multiply'}} />
		</Frame>
	);
};

// ---------------- 4. WAYANG KULIT ----------------
export const Wayang = ({t, uid = 'w'}) => {
	const m = motion(t);
	const sil = '#1e0f08';
	const lite = '#f7c47c';
	const k = {foil: sil, foilDk: sil, foilHi: sil, cabin: sil, cabinDk: sil, hatch: lite, leg: sil, pad: sil, nozzle: sil, dome: lite, domeOp: 1, domeBg: lite, domeBgOp: 1, clawd: sil, clawdDk: sil, eye: lite, flame1: '#3a1a0b', flame2: '#5a2a10', ink: sil};
	const fl = 0.9 + 0.1 * rand(Math.floor(t * 15));
	return (
		<Frame bg="#7a2c0c">
			<defs>
				<radialGradient id={`kelir${uid}`} cx="50%" cy="42%" r="70%">
					<stop offset="0" stopColor="#ffe3ad" />
					<stop offset="0.45" stopColor="#ef9c45" />
					<stop offset="1" stopColor="#6e260a" />
				</radialGradient>
				<filter id={`soft${uid}`}>
					<feGaussianBlur stdDeviation="1.4" />
				</filter>
			</defs>
			<rect width={VW} height={VH} fill={`url(#kelir${uid})`} opacity={fl} />
			<g filter={`url(#soft${uid})`}>
				{/* tumpal atas */}
				{Array.from({length: 14}, (_, i) => (
					<path key={i} d={`M${i * 40} 0 L${i * 40 + 20} 34 L${i * 40 + 40} 0 Z`} fill={sil} />
				))}
				<rect width={VW} height={8} fill={sil} />
				{STARS.filter((_, i) => i % 4 === 0).map((s, i) => (
					<path key={i} d={`M${s.x} ${s.y - 9}L${s.x + 3} ${s.y}L${s.x} ${s.y + 9}L${s.x - 3} ${s.y}Z M${s.x - 9} ${s.y}L${s.x} ${s.y - 3}L${s.x + 9} ${s.y}L${s.x} ${s.y + 3}Z`} fill={sil} opacity={0.8} />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} fill={sil} />
				{Array.from({length: 12}, (_, i) => (
					<circle key={i} cx={EARTH.x + Math.cos((i / 12) * Math.PI * 2) * 28} cy={EARTH.y + Math.sin((i / 12) * Math.PI * 2) * 28} r={3.5} fill={lite} />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={9} fill={lite} />
				<path d={groundPath()} fill={sil} />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<g key={i}>
						<ellipse cx={x} cy={y} rx={rx * 0.7} ry={ry * 0.8} fill={lite} opacity={0.85} />
						<ellipse cx={x} cy={y} rx={rx * 0.45} ry={ry * 0.45} fill={sil} />
					</g>
				))}
				{dustPuffs(m, 10).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r} fill={sil} opacity={d.o * 0.5} />
				))}
				{/* gapit (tongkat wayang) */}
				<path d={`M${m.x + TITIK.batang1[0] * LS} ${m.y + TITIK.batang1[1] * LS} L${m.x - 30} ${VH + 20}`} stroke={sil} strokeWidth={5} />
				<path d={`M${m.x + TITIK.batang2[0] * LS} ${m.y + TITIK.batang2[1] * LS} Q${m.x + 150} ${m.y - 40} ${m.x + 170} ${VH + 20}`} stroke={sil} strokeWidth={2.5} fill="none" />
				<LanderShape m={m} k={k} uid={uid}>
					{/* tatahan (lubang ukir) khas adegan, bila ada */}
					{ADEGAN.Ukir ? <ADEGAN.Ukir lite={lite} /> : null}
				</LanderShape>
			</g>
			{/* gedebog (batang pisang) */}
			<rect y={VH - 40} width={VW} height={40} fill="#3b2414" />
			<path d={`M0 ${VH - 30} H540 M0 ${VH - 16} H540`} stroke="#5a3a20" strokeWidth={3} />
		</Frame>
	);
};

// ---------------- 5. PAPAN TULIS ----------------
export const Chalkboard = ({t, uid = 'c'}) => {
	const m = motion(t);
	const ink = '#f1efe6';
	const k = {line: true, sw: 4, ink, eye: ink};
	return (
		<Frame bg="#263b30">
			<defs>
				<filter id={`chalk${uid}`} x="-5%" y="-5%" width="110%" height="110%">
					<feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="3" result="n" />
					<feColorMatrix in="n" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  2.4 0 0 0 -0.35" result="mask" />
					<feComposite in="SourceGraphic" in2="mask" operator="in" result="g" />
					<feTurbulence type="fractalNoise" baseFrequency="0.05" numOctaves="2" seed="8" result="w" />
					<feDisplacementMap in="g" in2="w" scale="3" xChannelSelector="R" yChannelSelector="G" />
				</filter>
				<filter id={`smudge${uid}`}>
					<feGaussianBlur stdDeviation="22" />
				</filter>
			</defs>
			<rect width={VW} height={VH} fill="#263b30" />
			<g filter={`url(#smudge${uid})`} fill="#e8efe8" opacity={0.07}>
				<ellipse cx={140} cy={300} rx={140} ry={60} />
				<ellipse cx={420} cy={560} rx={120} ry={50} />
				<ellipse cx={260} cy={860} rx={200} ry={40} />
			</g>
			<g filter={`url(#chalk${uid})`} fill="none" stroke={ink} strokeWidth={4} strokeLinecap="round">
				<text x={40} y={96} fontFamily={HAND} fontWeight={700} fontSize={44} fill={ink} stroke="none">
					{TEKS.papan}
				</text>
				<path d="M40 112 Q150 104 268 114" strokeWidth={3} />
				{STARS.filter((_, i) => i % 3 === 2).map((s, i) => (
					<circle key={i} cx={s.x} cy={s.y + 60} r={2.2} fill={ink} stroke="none" />
				))}
				<circle cx={EARTH.x} cy={EARTH.y + 20} r={EARTH.r} />
				<path d={`M${EARTH.x - 40} ${EARTH.y + 12} Q${EARTH.x} ${EARTH.y + 26} ${EARTH.x + 40} ${EARTH.y + 12} M${EARTH.x - 34} ${EARTH.y + 40} Q${EARTH.x} ${EARTH.y + 52} ${EARTH.x + 34} ${EARTH.y + 40}`} strokeWidth={2.5} />
				<path d={`M0 ${G + 8} Q140 ${G - 14} 270 ${G + 2} T540 ${G - 6}`} />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry} strokeWidth={3} />
				))}
				<path d="M60 860 l40 0 M70 872 l40 0" strokeWidth={2} opacity={0.5} />
				{dustPuffs(m, 8).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r * 0.6} opacity={d.o} strokeWidth={2.5} />
				))}
				<LanderShape m={m} k={k} uid={uid}>
					<path d={`M${TITIK.label[0] + 32} ${TITIK.label[1] - 48} Q${TITIK.label[0] + 18} ${TITIK.label[1] - 22} ${TITIK.label[0]} ${TITIK.label[1]} M${TITIK.label[0]} ${TITIK.label[1]} l2 14 M${TITIK.label[0]} ${TITIK.label[1]} l13 -4`} strokeWidth={3} />
					<text x={TITIK.label[0] + 26} y={TITIK.label[1] - 54} fontFamily={HAND} fontSize={30} fill={ink} stroke="none">
						{TEKS.label}
					</text>
				</LanderShape>
			</g>
			<rect y={VH - 34} width={VW} height={34} fill="#7a5130" />
			<rect x={360} y={VH - 46} width={60} height={14} rx={6} fill="#f4f1e6" />
			<rect x={300} y={VH - 44} width={40} height={12} rx={5} fill="#f2c9c9" />
		</Frame>
	);
};

// ---------------- 6. DIORAMA KARDUS ----------------
export const Cardboard = ({t, uid = 'd'}) => {
	const ts = stepT(t, 12);
	const m = motion(ts);
	const k = {foil: '#d9a75a', foilDk: '#a9773a', foilHi: '#efc77e', cabin: '#dcc7a2', cabinDk: '#b49c76', hatch: '#8f7653', leg: '#9c7a4c', pad: '#6e5333', nozzle: '#5a5a5a', dome: '#d6eef6', domeOp: 0.5, domeBg: '#33406a', domeBgOp: 1, clawd: '#e07b55', clawdDk: '#b65a38', eye: '#1c1410', flame1: '#f47a2c', flame2: '#ffd06a', ink: '#6b4d2c', sw: 2.5};
	const sw = (i) => Math.sin(ts * 2.2 + i) * 4;
	return (
		<Frame bg="#8f6638">
			<defs>
				<pattern id={`corr${uid}`} width="9" height="10" patternUnits="userSpaceOnUse">
					<rect width="9" height="10" fill="#c59a63" />
					<rect width="3" height="10" fill="#b88c55" />
				</pattern>
				<filter id={`dsh${uid}`} x="-20%" y="-20%" width="140%" height="140%">
					<feDropShadow dx="4" dy="7" stdDeviation="4" floodColor="#2b1a0a" floodOpacity="0.45" />
				</filter>
				<radialGradient id={`lamp${uid}`} cx="50%" cy="10%" r="90%">
					<stop offset="0" stopColor="#fff3d6" stopOpacity="0.35" />
					<stop offset="1" stopColor="#000" stopOpacity="0.35" />
				</radialGradient>
			</defs>
			<path d="M0 0 L540 0 L480 60 L60 60 Z" fill="#8a6234" />
			<path d="M0 0 L60 60 L60 800 L0 960 Z" fill="#a77c48" />
			<path d="M540 0 L480 60 L480 800 L540 960 Z" fill="#94693a" />
			<rect x={60} y={60} width={420} height={740} fill={`url(#corr${uid})`} />
			<path d="M72 74 L470 70 L466 600 L74 610 Z" fill="#283463" />
			{STARS.filter((_, i) => i % 3 === 0 && i < 40).map((s, i) => (
				<circle key={i} cx={80 + (s.x / 540) * 380} cy={80 + (s.y / 690) * 500} r={2} fill="#f6e9b8" />
			))}
			<path d="M60 800 L480 800 L540 960 L0 960 Z" fill="#b78d58" />
			<g filter={`url(#dsh${uid})`}>
				{[
					[150, 210, 0],
					[250, 150, 1],
					[350, 250, 2],
				].map(([x, y, i]) => (
					<g key={i} transform={`rotate(${sw(i)} ${x} 60)`}>
						<line x1={x} y1={60} x2={x} y2={y} stroke="#eee" strokeWidth={1.4} />
						<path d={star5(x, y + 14, 16)} fill="#f2d45c" stroke="#b89422" strokeWidth={2} />
					</g>
				))}
				<g transform={`rotate(${sw(4) * 0.6} 410 60)`}>
					<line x1={410} y1={60} x2={410} y2={150} stroke="#eee" strokeWidth={1.4} />
					<circle cx={410} cy={190} r={40} fill="#4f8fd6" stroke="#2c5c97" strokeWidth={2.5} />
					<path d="M384 176 q20 -18 36 -2 q4 16 -14 18 q-16 2 -22 -16 Z" fill="#6fb36a" />
				</g>
				<path d={torn(G, 16, 5, 26)} fill="#a9a59a" stroke="#6e5a3f" strokeWidth={3} />
				<path d={torn(G + 6, 14, 5, 26)} fill="none" stroke="#cdbb98" strokeWidth={2} strokeDasharray="3 4" />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry + 2} fill="#8d897e" stroke="#6e5a3f" strokeWidth={2} />
				))}
				{dustPuffs(m, 8).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r * 0.8} fill="#efe7dc" opacity={d.o} />
				))}
				<line x1={m.x + TITIK.tali[0] * LS} y1={60} x2={m.x + TITIK.tali[0] * LS} y2={m.y + TITIK.tali[1] * LS} stroke="#eee" strokeWidth={1.6} />
				<LanderShape m={m} k={k} uid={uid}>
					<rect x={-40} y={-104} width={80} height={16} fill="#f3e6c2" opacity={0.75} transform="rotate(-6)" />
				</LanderShape>
			</g>
			<rect width={VW} height={VH} fill={`url(#lamp${uid})`} />
		</Frame>
	);
};

// ---------------- 7. KOMIK ----------------
export const Comic = ({t, uid = 'm'}) => {
	const m = motion(t);
	const a = t - TOUCH;
	const k = {foil: '#ffc21a', foilDk: '#e08a00', foilHi: '#fff1a8', cabin: '#f2f2f2', cabinDk: '#b9c0cc', hatch: '#7b8494', leg: '#9aa3b0', pad: '#5a606b', nozzle: '#3a3f48', dome: '#9fe6ff', domeOp: 0.45, domeBg: '#183080', domeBgOp: 1, clawd: '#ff7a4d', clawdDk: '#d24e25', eye: '#111', flame1: '#ff4b1f', flame2: '#ffe14d', ink: '#111', sw: 5};
	const pop = a > 0 ? Math.min(1, a / 0.1) * (1 + 0.25 * Math.exp(-a * 8) * Math.sin(a * 30)) : 0;
	const burst = (r1, r2, n) => {
		let d = '';
		for (let i = 0; i < n * 2; i++) {
			const ang = (Math.PI / n) * i;
			const r = i % 2 ? r2 : r1 * (0.85 + rand(i) * 0.3);
			d += `${i ? 'L' : 'M'}${(Math.cos(ang) * r).toFixed(1)} ${(Math.sin(ang) * r).toFixed(1)}`;
		}
		return d + 'Z';
	};
	return (
		<Frame bg="#fff">
			<defs>
				<pattern id={`dot${uid}`} width="12" height="12" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
					<rect width="12" height="12" fill="#22378a" />
					<circle cx="6" cy="6" r="3" fill="#3a55b8" />
				</pattern>
				<pattern id={`dotG${uid}`} width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
					<rect width="10" height="10" fill="#e2dccb" />
					<circle cx="5" cy="5" r="2.6" fill="#b9b19c" />
				</pattern>
				<clipPath id={`panel${uid}`}>
					<rect x={16} y={16} width={VW - 32} height={VH - 32} />
				</clipPath>
			</defs>
			<g clipPath={`url(#panel${uid})`}>
				<rect width={VW} height={VH} fill={`url(#dot${uid})`} />
				{!m.landed &&
					Array.from({length: 9}, (_, i) => (
						<line key={i} x1={m.x - 80 + i * 20} x2={m.x - 80 + i * 20} y1={m.y - 420 + rand(i) * 80} y2={m.y - 270 + rand(i + 4) * 50} stroke="#fff" strokeWidth={3} opacity={0.7} />
					))}
				{STARS.filter((_, i) => i % 2 === 0).map((s, i) => (
					<path key={i} d={star5(s.x, s.y, 4 + s.r * 1.5)} fill="#fff" />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} fill="#38a3e0" stroke="#111" strokeWidth={4} />
				<path d="M388 150 q20 -20 38 -4 q8 16 -12 20 q-20 4 -26 -16 Z" fill="#4cc26a" stroke="#111" strokeWidth={3} />
				<path d={groundPath()} fill={`url(#dotG${uid})`} stroke="#111" strokeWidth={5} />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry + 3} fill="#a89f88" stroke="#111" strokeWidth={3.5} />
				))}
				{dustPuffs(m, 10).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r} fill="#fff" stroke="#111" strokeWidth={3} opacity={d.o > 0.15 ? 1 : 0} />
				))}
				<LanderShape m={m} k={k} uid={uid} />
				{/* kotak narasi */}
				<g transform="translate(30 34) rotate(-1)">
					<rect width={300} height={58} fill="#ffe14d" stroke="#111" strokeWidth={4} />
					<text x={14} y={38} fontFamily={SANS} fontWeight={900} fontStyle="italic" fontSize={25} fill="#111">
						{TEKS.narasi}
					</text>
				</g>
				{!m.landed && (
					<text x={70} y={330} fontFamily={SANS} fontWeight={900} fontStyle="italic" fontSize={58} fill="#fff" stroke="#111" strokeWidth={4} paintOrder="stroke" transform="rotate(-10 70 330)">
						{TEKS.komikPre}
					</text>
				)}
				{a > 0 && (
					<g transform={`translate(${m.x - 120} ${G - 270}) scale(${pop}) rotate(-8)`}>
						<path d={burst(110, 70, 12)} fill="#ffe14d" stroke="#111" strokeWidth={5} />
						<text x={0} y={18} textAnchor="middle" fontFamily={SANS} fontWeight={900} fontStyle="italic" fontSize={54} fill="#e8261c" stroke="#111" strokeWidth={3} paintOrder="stroke">
							{TEKS.komik}
						</text>
					</g>
				)}
			</g>
			<rect x={16} y={16} width={VW - 32} height={VH - 32} fill="none" stroke="#111" strokeWidth={8} />
		</Frame>
	);
};

// ---------------- 8. NEON ----------------
export const Neon = ({t, uid = 'n'}) => {
	const m = motion(t);
	const cyan = '#43f5ff';
	const pink = '#ff3fd2';
	const k = {line: true, sw: 3.6, ink: cyan, flameInk: '#ff9a3c', eye: pink, clawdInk: pink};
	const flick = t < 0.35 ? (rand(Math.floor(t * 30)) > 0.4 ? 1 : 0.25) : 1;
	const signOn = rand(Math.floor(t * 20) + 3) > 0.12 ? 1 : 0.3;
	const scroll = (t * 60) % 40;
	return (
		<Frame bg="#07030f">
			<defs>
				<filter id={`glow${uid}`} x="-30%" y="-30%" width="160%" height="160%">
					<feGaussianBlur in="SourceGraphic" stdDeviation="7" result="b1" />
					<feGaussianBlur in="SourceGraphic" stdDeviation="2.5" result="b2" />
					<feMerge>
						<feMergeNode in="b1" />
						<feMergeNode in="b1" />
						<feMergeNode in="b2" />
						<feMergeNode in="SourceGraphic" />
					</feMerge>
				</filter>
				<linearGradient id={`hz${uid}`} x1="0" y1="0" x2="0" y2="1">
					<stop offset="0" stopColor="#3a0b4a" stopOpacity="0" />
					<stop offset="1" stopColor="#5b0f6e" stopOpacity="0.7" />
				</linearGradient>
			</defs>
			<rect y={G - 260} width={VW} height={260} fill={`url(#hz${uid})`} />
			<g filter={`url(#glow${uid})`} fill="none" strokeLinecap="round">
				{STARS.filter((_, i) => i % 2).map((s, i) => (
					<circle key={i} cx={s.x} cy={s.y} r={1.6} fill={i % 3 ? '#bdf8ff' : '#ffc2f2'} />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} stroke={pink} strokeWidth={3} />
				{[-18, 0, 18].map((dy) => (
					<line key={dy} x1={EARTH.x - Math.sqrt(EARTH.r ** 2 - dy ** 2) + 6} x2={EARTH.x + Math.sqrt(EARTH.r ** 2 - dy ** 2) - 6} y1={EARTH.y + dy} y2={EARTH.y + dy} stroke={pink} strokeWidth={2} />
				))}
				<g opacity={signOn}>
					<text x={270} y={118} textAnchor="middle" fontFamily={HAND} fontWeight={700} fontSize={58} fill="none" stroke={pink} strokeWidth={2.6}>
						{TEKS.neon}
					</text>
				</g>
				<line x1={0} x2={VW} y1={G} y2={G} stroke={pink} strokeWidth={3.5} />
				{Array.from({length: 7}, (_, i) => {
					const y = G + Math.pow((i * 40 + scroll) / 280, 1.8) * 170;
					return <line key={i} x1={0} x2={VW} y1={y} y2={y} stroke={pink} strokeWidth={2} opacity={0.75} />;
				})}
				{Array.from({length: 13}, (_, i) => (
					<line key={i} x1={270 + (i - 6) * 30} y1={G} x2={270 + (i - 6) * 150} y2={VH} stroke={pink} strokeWidth={2} opacity={0.75} />
				))}
				{dustPuffs(m, 8).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r * 0.6} stroke={cyan} strokeWidth={2} opacity={d.o} />
				))}
				<g opacity={flick}>
					<LanderShape m={m} k={k} uid={uid} />
				</g>
			</g>
		</Frame>
	);
};

// ---------------- 9. CAT AIR ----------------
export const Watercolor = ({t, uid = 'a'}) => {
	const m = motion(t);
	const k = {foil: '#e9b860', foilDk: '#c98f3c', foilHi: '#f6dc9c', cabin: '#f3eee6', cabinDk: '#cdc6da', hatch: '#a9a2bd', leg: '#8d88a0', pad: '#6f6a82', nozzle: '#6f6a82', dome: '#bfe3ef', domeOp: 0.5, domeBg: '#5b6f9a', domeBgOp: 0.7, clawd: '#ee8a64', clawdDk: '#c8643f', eye: '#3a2a2a', flame1: '#f2875a', flame2: '#f9d27a', ink: '#000'};
	const pencil = {line: true, sw: 1.4, ink: '#5a4f4f', eye: '#3a2a2a'};
	return (
		<Frame bg="#f8f2e4">
			<defs>
				<filter id={`wc${uid}`} x="-10%" y="-10%" width="120%" height="120%">
					<feTurbulence type="fractalNoise" baseFrequency="0.022" numOctaves="3" seed="11" result="n" />
					<feDisplacementMap in="SourceGraphic" in2="n" scale="16" xChannelSelector="R" yChannelSelector="G" result="d" />
					<feGaussianBlur in="d" stdDeviation="1.6" />
				</filter>
				<filter id={`wcL${uid}`} x="-10%" y="-10%" width="120%" height="120%">
					<feTurbulence type="fractalNoise" baseFrequency="0.05" numOctaves="2" seed="2" result="n" />
					<feDisplacementMap in="SourceGraphic" in2="n" scale="7" xChannelSelector="R" yChannelSelector="G" result="d" />
					<feGaussianBlur in="d" stdDeviation="0.8" />
				</filter>
				<filter id={`paper${uid}`} x="0" y="0" width="100%" height="100%">
					<feTurbulence type="fractalNoise" baseFrequency="0.6" numOctaves="3" seed="9" />
					<feColorMatrix type="matrix" values="0 0 0 0 0.55  0 0 0 0 0.5  0 0 0 0 0.45  0 0 0 0.6 -0.25" />
				</filter>
				<linearGradient id={`sky${uid}`} x1="0" y1="0" x2="0" y2="1">
					<stop offset="0" stopColor="#3f5f9c" stopOpacity="0.85" />
					<stop offset="0.7" stopColor="#8fb3d9" stopOpacity="0.55" />
					<stop offset="1" stopColor="#c8d8ec" stopOpacity="0.2" />
				</linearGradient>
			</defs>
			<g filter={`url(#wc${uid})`}>
				<path d="M-20 -20 L560 -20 L560 720 Q400 760 270 730 Q120 700 -20 740 Z" fill={`url(#sky${uid})`} />
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} fill="#5f9fd6" opacity={0.85} />
				<path d="M388 150 q20 -20 38 -4 q8 16 -12 20 q-20 4 -26 -16 Z" fill="#8cbf7a" opacity={0.9} />
				<path d={groundPath()} fill="#b8b0c8" opacity={0.9} />
				<path d={groundPath(40)} fill="#9d94b3" opacity={0.5} />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry + 3} fill="#8a80a3" opacity={0.6} />
				))}
				{dustPuffs(m, 10).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r * 1.1} fill="#e6dcd0" opacity={d.o * 0.8} />
				))}
			</g>
			{STARS.filter((_, i) => i % 2).map((s, i) => (
				<circle key={i} cx={s.x} cy={s.y} r={s.r * 0.9} fill="#fffaf0" opacity={0.85} />
			))}
			<g filter={`url(#wcL${uid})`} opacity={0.92}>
				<LanderShape m={m} k={k} uid={uid} />
			</g>
			<g transform="translate(2 -1)" opacity={0.55}>
				<LanderShape m={m} k={pencil} uid={uid + 'p'} noFlame />
			</g>
			<rect width={VW} height={VH} filter={`url(#paper${uid})`} opacity={0.4} style={{mixBlendMode: 'multiply'}} />
		</Frame>
	);
};

// ---------------- 10. PLASTISIN ----------------
export const Clay = ({t, uid = 'l'}) => {
	const ts = stepT(t, 12);
	const m = motion(ts);
	const st = Math.floor(ts * 12);
	const jx = (rand(st) - 0.5) * 3;
	const jy = (rand(st + 50) - 0.5) * 3;
	const k = {foil: '#f2b134', foilDk: '#c8861e', foilHi: '#ffd877', cabin: '#ebe7df', cabinDk: '#bdb8b0', hatch: '#8f8a82', leg: '#8e8f99', pad: '#6c6d78', nozzle: '#55565f', dome: '#b5ecff', domeOp: 0.5, domeBg: '#24345e', domeBgOp: 1, clawd: '#f07a4f', clawdDk: '#c95a33', eye: '#1a1010', flame1: '#ff6a2a', flame2: '#ffd04a', ink: '#000', round: true};
	return (
		<Frame bg="#1f2b52">
			<defs>
				<filter id={`clay${uid}`} x="-10%" y="-10%" width="120%" height="120%">
					<feGaussianBlur in="SourceAlpha" stdDeviation="3.2" result="b" />
					<feColorMatrix in="b" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 22 -10" result="goo" />
					<feComposite in="SourceGraphic" in2="goo" operator="in" result="sg" />
					<feTurbulence type="fractalNoise" baseFrequency="0.045" numOctaves="3" seed={7} result="n" />
					<feDiffuseLighting in="n" surfaceScale="2.6" lightingColor="#ffffff" result="light">
						<feDistantLight azimuth="225" elevation="50" />
					</feDiffuseLighting>
					<feComposite in="sg" in2="light" operator="arithmetic" k1="1.25" k2="0" k3="0" k4="0" result="lit" />
					<feComposite in="lit" in2="goo" operator="in" />
				</filter>
				<radialGradient id={`vig${uid}`} cx="50%" cy="40%" r="75%">
					<stop offset="0.55" stopColor="#000" stopOpacity="0" />
					<stop offset="1" stopColor="#000" stopOpacity="0.5" />
				</radialGradient>
				<radialGradient id={`earth${uid}`} cx="35%" cy="30%" r="75%">
					<stop offset="0" stopColor="#8fd0ff" />
					<stop offset="1" stopColor="#2c6cc4" />
				</radialGradient>
			</defs>
			<rect width={VW} height={VH} fill="#253463" />
			<g filter={`url(#clay${uid})`}>
				{STARS.filter((_, i) => i % 3 === 0).map((s, i) => (
					<circle key={i} cx={s.x} cy={s.y} r={4 + s.r} fill="#fff1b8" />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r + 4} fill={`url(#earth${uid})`} />
				<path d="M386 152 q18 -20 36 -6 q10 14 -10 20 q-20 4 -26 -14 Z" fill="#5fbf5a" />
				<path d={groundPath()} fill="#a7a3a0" />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<g key={i}>
						<ellipse cx={x} cy={y - 2} rx={rx + 6} ry={ry + 6} fill="#c4c0bc" />
						<ellipse cx={x} cy={y} rx={rx} ry={ry + 2} fill="#7f7b78" />
					</g>
				))}
				{dustPuffs(m, 9).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r} fill="#d6d2cc" opacity={d.o > 0.2 ? 1 : 0} />
				))}
				<g transform={`translate(${jx} ${jy})`}>
					<LanderShape m={m} k={k} uid={uid} />
				</g>
			</g>
			<rect width={VW} height={VH} fill={`url(#vig${uid})`} />
		</Frame>
	);
};

// ---------------- 11. ISOMETRIK ----------------
const ISO = {c: Math.cos(Math.PI / 6), s: 0.5};
// palet flat pastel untuk adegan non-bawaan di gaya isometrik
const ISO_K = {foil: '#ffd864', foilDk: '#cf8d1c', foilHi: '#fff1b0', cabin: '#ffffff', cabinDk: '#c9cddd', hatch: '#8a86a3', leg: '#8a86a3', pad: '#6f6a8c', nozzle: '#4a4663', dome: '#bfefff', domeOp: 0.5, domeBg: '#5470e6', domeBgOp: 1, clawd: '#f4805c', clawdDk: '#c8694c', eye: '#1e1210', flame1: '#ff8a4c', flame2: '#ffe08a', ink: '#000'};
export const Isometric = ({t, uid = 'i'}) => {
	const m = motion(t);
	const alt = (G - m.y) * 0.95;
	const cx = 270;
	const cy = 700;
	const P = (x, y, z) => [cx + (x - y) * ISO.c, cy + (x + y) * ISO.s - z];
	const poly = (pts) => 'M' + pts.map((p) => p.map((v) => v.toFixed(1)).join(' ')).join('L') + 'Z';
	const box = (x0, y0, z0, w, d, h, [top, left, right], key) => {
		const A = P(x0, y0 + d, z0), B = P(x0 + w, y0 + d, z0), Cc = P(x0 + w, y0, z0);
		const A2 = P(x0, y0 + d, z0 + h), B2 = P(x0 + w, y0 + d, z0 + h), C2 = P(x0 + w, y0, z0 + h), D2 = P(x0, y0, z0 + h);
		return (
			<g key={key}>
				<path d={poly([A, B, B2, A2])} fill={left} />
				<path d={poly([B, Cc, C2, B2])} fill={right} />
				<path d={poly([A2, B2, C2, D2])} fill={top} />
			</g>
		);
	};
	const z0 = alt;
	const sq = 1 - m.sq;
	const L = m.flame * 150;
	const legs = [
		[-1, -1],
		[1, -1],
		[-1, 1],
		[1, 1],
	];
	const dust = dustPuffs(m, 10);
	const hop = m.hop * 0.7;
	return (
		<Frame bg="#ece8ff">
			<defs>
				<linearGradient id={`bgI${uid}`} x1="0" y1="0" x2="0" y2="1">
					<stop offset="0" stopColor="#d9d4ff" />
					<stop offset="1" stopColor="#ffe1ee" />
				</linearGradient>
				<radialGradient id={`domeI${uid}`} cx="35%" cy="30%" r="70%">
					<stop offset="0" stopColor="#ffffff" stopOpacity="0.9" />
					<stop offset="1" stopColor="#8fd9ff" stopOpacity="0.35" />
				</radialGradient>
			</defs>
			<rect width={VW} height={VH} fill={`url(#bgI${uid})`} />
			{STARS.filter((_, i) => i % 3 === 0).map((s, i) => (
				<path key={i} d={`M${s.x} ${s.y - 6}L${s.x + 2} ${s.y}L${s.x} ${s.y + 6}L${s.x - 2} ${s.y}Z`} fill="#9d8cff" opacity={0.6} />
			))}
			<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} fill="#6c8cff" />
			<path d={`M${EARTH.x - EARTH.r} ${EARTH.y} A${EARTH.r} ${EARTH.r} 0 0 0 ${EARTH.x + EARTH.r} ${EARTH.y} Z`} fill="#5470e6" />
			{/* pulau bulan */}
			{box(-170, -170, -80, 340, 340, 80, ['#dedbea', '#b6b0cc', '#9a93b6'], 'isl')}
			{box(150, -60, -40, 40, 40, 30, ['#cfcbe0', '#aaa4c2', '#8f88ad'], 'r1')}
			{[
				[-90, 60, 26],
				[80, 100, 34],
				[-40, -110, 20],
			].map(([x, y, r], i) => {
				const [px, py] = P(x, y, 0);
				return <ellipse key={i} cx={px} cy={py} rx={r * ISO.c * 1.4} ry={r * 0.7} fill="#bdb7d2" />;
			})}
			{/* bayangan */}
			<ellipse cx={cx} cy={cy} rx={120 * (1 - Math.min(1, alt / 600) * 0.5)} ry={60 * (1 - Math.min(1, alt / 600) * 0.5)} fill="#7d7699" opacity={0.35 * (1 - Math.min(1, alt / 500))} />
			{dust.map((d, i) => {
				const ang = (i / dust.length) * Math.PI * 2;
				const rr = Math.abs(d.x - m.x) * 0.8;
				const [px, py] = P(Math.cos(ang) * rr, Math.sin(ang) * rr, 0);
				return <ellipse key={i} cx={px} cy={py - 6} rx={d.r * 0.9} ry={d.r * 0.55} fill="#f6f4fb" opacity={d.o} />;
			})}
			{!ADEGAN.isoAsli && (
				<g transform={`translate(${cx} ${cy - z0 + 30}) scale(0.95)`}>
					<LanderShape m={{...m, x: 0, y: 0, tilt: m.tilt}} k={ISO_K} uid={uid} />
				</g>
			)}
			{ADEGAN.isoAsli && <g transform={`translate(0 ${-z0}) translate(${cx} ${cy}) scale(1.25 ${sq * 1.25}) translate(${-cx} ${-cy})`}>
				{L > 2 && <path d={`M${cx - 18} ${cy - 30} L${cx} ${cy - 30 + L} L${cx + 18} ${cy - 30} Z`} fill="#ff8a4c" />}
				{L > 2 && <path d={`M${cx - 9} ${cy - 30} L${cx} ${cy - 30 + L * 0.6} L${cx + 9} ${cy - 30} Z`} fill="#ffe08a" />}
				{legs.map(([sx, sy], i) => {
					const [ax, ay] = P(sx * 50, sy * 50, 55);
					const [bx, by] = P(sx * 92, sy * 92, 0);
					return (
						<g key={i}>
							<line x1={ax} y1={ay} x2={bx} y2={by} stroke="#8a86a3" strokeWidth={6} strokeLinecap="round" />
							<ellipse cx={bx} cy={by} rx={14} ry={7} fill="#6f6a8c" />
						</g>
					);
				})}
				{box(-14, -14, 30, 28, 28, 25, ['#77738f', '#5c5875', '#4a4663'], 'noz')}
				{box(-60, -60, 55, 120, 120, 55, ['#ffd864', '#f2b636', '#cf8d1c'], 'dsc')}
				{box(-45, -45, 110, 90, 90, 48, ['#ffffff', '#e8eaf3', '#c9cddd'], 'cab')}
				{(() => {
					const [dx, dy] = P(0, 0, 158);
					return (
						<g>
							<g transform={`translate(0 ${-hop})`}>
								{box(-18, -14, 158, 36, 28, 26, ['#ff9b78', '#f4805c', '#c8694c'], 'clawd')}
								{(() => {
									const [ex, ey] = P(-6, 14, 172);
									const [fx, fy] = P(10, 14, 172);
									return m.happy ? (
										<g stroke="#1e1210" strokeWidth={2.6} fill="none" strokeLinecap="round">
											<path d={`M${ex - 4} ${ey + 2} q4 -6 8 0`} />
											<path d={`M${fx - 4} ${fy + 2} q4 -6 8 0`} />
										</g>
									) : (
										<g fill="#1e1210">
											<ellipse cx={ex} cy={ey} rx={2.4} ry={3.6} />
											<ellipse cx={fx} cy={fy} rx={2.4} ry={3.6} />
										</g>
									);
								})()}
							</g>
							<circle cx={dx} cy={dy - 22} r={40} fill={`url(#domeI${uid})`} stroke="#ffffff" strokeWidth={2} />
						</g>
					);
				})()}
			</g>}
		</Frame>
	);
};

// ---------------- 12. FILM BISU ----------------
export const SilentFilm = ({t, uid = 'f'}) => {
	const ts = stepT(t, 16);
	const m = motion(ts);
	const f = Math.floor(t * 24);
	const k = {foil: '#b9b9b9', foilDk: '#7d7d7d', foilHi: '#e6e6e6', cabin: '#efefef', cabinDk: '#9f9f9f', hatch: '#555', leg: '#8a8a8a', pad: '#444', nozzle: '#333', dome: '#dfefff', domeOp: 0.4, domeBg: '#111', domeBgOp: 1, clawd: '#8c8c8c', clawdDk: '#5e5e5e', eye: '#000', flame1: '#f4f4f4', flame2: '#ffffff', ink: '#111', sw: 2.5};
	const weave = (rand(f) - 0.5) * 3;
	const flick = 0.06 + rand(f + 9) * 0.1;
	const scratches = [rand(f + 1) * VW, rand(f + 2) * VW];
	return (
		<Frame bg="#0d0b08">
			<defs>
				<filter id={`sep${uid}`}>
					<feColorMatrix type="saturate" values="0" />
					<feComponentTransfer>
						<feFuncR type="linear" slope="1.25" intercept="-0.06" />
						<feFuncG type="linear" slope="1.18" intercept="-0.07" />
						<feFuncB type="linear" slope="1.0" intercept="-0.08" />
					</feComponentTransfer>
				</filter>
				<filter id={`grainF${uid}`} x="0" y="0" width="100%" height="100%">
					<feTurbulence type="fractalNoise" baseFrequency="0.85" numOctaves="2" seed={f % 97} />
					<feColorMatrix type="matrix" values="0 0 0 0 0.5  0 0 0 0 0.5  0 0 0 0 0.5  0 0 0 1.6 -0.55" />
				</filter>
				<radialGradient id={`vigF${uid}`} cx="50%" cy="50%" r="72%">
					<stop offset="0.45" stopColor="#000" stopOpacity="0" />
					<stop offset="1" stopColor="#000" stopOpacity="0.85" />
				</radialGradient>
			</defs>
			<g transform={`translate(0 ${weave})`} filter={`url(#sep${uid})`}>
				<rect width={VW} height={VH} fill="#1a1a1a" />
				{STARS.map((s, i) => (
					<circle key={i} cx={s.x} cy={s.y} r={s.r} fill="#ddd" />
				))}
				<circle cx={EARTH.x} cy={EARTH.y} r={EARTH.r} fill="#cfcfcf" />
				<path d="M388 150 q20 -20 38 -4 q8 16 -12 20 q-20 4 -26 -16 Z" fill="#8f8f8f" />
				<path d={groundPath()} fill="#b5b5b5" />
				{CRATERS.map(([x, y, rx, ry], i) => (
					<ellipse key={i} cx={x} cy={y} rx={rx} ry={ry + 3} fill="#7a7a7a" />
				))}
				{dustPuffs(m, 10).map((d, i) => (
					<circle key={i} cx={d.x} cy={d.y} r={d.r} fill="#e0e0e0" opacity={d.o} />
				))}
				<LanderShape m={m} k={k} uid={uid} />
				<rect width={VW} height={VH} fill="#fff" opacity={flick} />
			</g>
			<g style={{mixBlendMode: 'multiply'}}>
				<rect width={VW} height={VH} fill="#d8b98a" opacity={0.9} />
			</g>
			<rect width={VW} height={VH} filter={`url(#grainF${uid})`} opacity={0.16} />
			{scratches.map((x, i) => (rand(f + 20 + i) > 0.35 ? <line key={i} x1={x} x2={x + (rand(f + i) - 0.5) * 8} y1={0} y2={VH} stroke="#fff" strokeWidth={1.2} opacity={0.5} /> : null))}
			{rand(f + 40) > 0.6 && <circle cx={rand(f + 41) * VW} cy={rand(f + 42) * VH} r={2 + rand(f + 43) * 3} fill="#000" opacity={0.7} />}
			<rect width={VW} height={VH} fill={`url(#vigF${uid})`} />
			<rect x={-30} y={-30} width={VW + 60} height={VH + 60} rx={90} fill="none" stroke="#0d0b08" strokeWidth={70} />
			<text x={270} y={110} textAnchor="middle" fontFamily={SERIF} fontStyle="italic" fontSize={46} fill="#efe3c8" opacity={0.85}>
				{TEKS.film}
			</text>
		</Frame>
	);
};

export const STYLES = [
	{id: 'pixel', name: 'Pixel Art', C: PixelArt},
	{id: 'stik', name: 'Garis Stik', C: StickFigure},
	{id: 'kertas', name: 'Kertas Potong', C: PaperCut},
	{id: 'wayang', name: 'Wayang Kulit', C: Wayang},
	{id: 'papan', name: 'Papan Tulis', C: Chalkboard},
	{id: 'kardus', name: 'Diorama Kardus', C: Cardboard},
	{id: 'komik', name: 'Komik', C: Comic},
	{id: 'neon', name: 'Neon', C: Neon},
	{id: 'catair', name: 'Cat Air', C: Watercolor},
	{id: 'plastisin', name: 'Plastisin', C: Clay},
	{id: 'iso', name: 'Isometrik', C: Isometric},
	{id: 'film', name: 'Film Bisu', C: SilentFilm},
];

