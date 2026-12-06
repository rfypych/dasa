import {useEffect, useState} from 'react';
import {Easing, continueRender, delayRender, interpolate, staticFile, useCurrentFrame} from 'remotion';

// 12 Gaya Animasi Claude - kanvas 1080x1920, 60 fps.
export const FPS = 60;
export const W = 1080;
export const H = 1920;

// Palet dasar (Clawd + warna UI).
export const C = {
	bg: '#FDFBFC',
	glow: 'rgba(240,158,128,',
	ink: '#181314',
	ink2: '#3B3536',
	grey: '#9C9596',
	greyLight: '#C9C3C3',
	line: '#E9E4E3',
	card: '#FFFFFF',
	coral: '#D47054', // tombol CLIPPER / chip chat
	coralDark: '#B5634A', // kata kunci serif
	coralSoft: '#FBE3DA',
	coralRow: '#F7D6CB',
	green: '#2E9E5B',
	greenDark: '#207C4C',
	greenSoft: '#DCF1E3',
	red: '#E0453A',
	chip: '#0B0B0B',
	term: '#1C1A1A',
	termBar: '#2A2727',
	clay: '#F4805C', // Clawd depan
	claySide: '#C8694C',
	clayTop: '#F89B7C',
};

// Font: Segoe disalin dari Windows murid sendiri oleh setup (tidak dibagikan di zip, lisensi Microsoft).
// Di Mac otomatis memakai Helvetica Neue / Chalkboard (hasil sedikit beda bentuk huruf).
export const SANS = "Segoe, 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, sans-serif";
export const HAND = "SegoePrint, 'Segoe Print', 'Chalkboard SE', 'Marker Felt', cursive";
export const SERIF = "InstrumentSerif, Georgia, serif";
export const MONO = "Consolas, Menlo, monospace";

export const ease = Easing.bezier(0.22, 1, 0.36, 1);
export const easeIO = Easing.bezier(0.65, 0, 0.35, 1);
export const easeIn = Easing.bezier(0.55, 0, 0.9, 0.4);
export const clamp = {extrapolateLeft: 'clamp', extrapolateRight: 'clamp'};
export const prog = (t, a, b, e = ease) => interpolate(t, [a, b], [0, 1], {...clamp, easing: e});
export const lerp = (p, a, b) => a + (b - a) * p;
export const useT = () => useCurrentFrame() / FPS;
export const rand = (i) => {
	const x = Math.sin(i * 127.1 + 311.7) * 43758.5453;
	return x - Math.floor(x);
};
// Pegas teredam 0..1 (sedikit lewat lalu kembali). Kemunculan sudah >=70% dalam 0.12 s.
export const spr = (t, a, dur = 0.6, bounce = 0.3) => {
	if (t <= a) return 0;
	const x = Math.min(1, (t - a) / dur);
	const k = 1 - Math.exp(-7 * x) * Math.cos(x * Math.PI * (1.1 + bounce * 2.2));
	return x >= 1 ? 1 : k;
};
export const inout = (t, a, b, inDur = 0.3, outDur = 0.3) => prog(t, a, a + inDur) * (1 - prog(t, b, b + outDur, easeIO));

const FONTS = [
	['Segoe', 'segoeui.ttf', '400'],
	['Segoe', 'seguisb.ttf', '600'],
	['Segoe', 'segoeuib.ttf', '700'],
	['Segoe', 'seguibl.ttf', '900'],
	['Segoe', 'segoeuii.ttf', '400', 'italic'],
	['Segoe', 'segoeuiz.ttf', '700', 'italic'],
	['Segoe', 'seguibli.ttf', '900', 'italic'],
	['SegoePrint', 'segoepr.ttf', '400'],
	['SegoePrint', 'segoeprb.ttf', '700'],
	['InstrumentSerif', 'InstrumentSerif-Italic.ttf', '400', 'italic'],
	['InstrumentSerif', 'InstrumentSerif-Regular.ttf', '400', 'normal'],
	['Pixel', 'Silkscreen-Regular.ttf', '400'],
	['Pixel', 'Silkscreen-Bold.ttf', '700'],
];
let loaded = null;
export const useFonts = () => {
	const [handle] = useState(() => delayRender('fonts'));
	useEffect(() => {
		if (!loaded) {
			loaded = Promise.all(
				FONTS.map(([fam, file, weight, style = 'normal']) => {
					const f = new FontFace(fam, `url(${staticFile('fonts/' + file)})`, {weight, style});
					document.fonts.add(f);
					return f.load().catch(() => {
						document.fonts.delete(f); // font tidak ada (mis. di Mac) -> pakai cadangan
					});
				}),
			);
		}
		loaded.then(() => continueRender(handle));
	}, [handle]);
};

