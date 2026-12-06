import React from 'react';
import {AbsoluteFill} from 'remotion';
import {SANS, SERIF, useFonts, useT} from './lib';
import {STYLES} from './scene/styles';
import {ADEGAN} from './scene/core';

// Lembar aset: 12 gaya berdampingan (4x3). tFix = detik lokal tetap; tanpa tFix = animasi berjalan (loop 2.6 s).
export const SheetStyles = ({tFix = null}) => {
	useFonts();
	const T = useT();
	const t = tFix ?? (T % 2.6) + 0.1;
	const cw = 240;
	const ch = 427;
	return (
		<AbsoluteFill style={{background: '#f3efe9', fontFamily: SANS}}>
			<div style={{position: 'absolute', top: 40, width: '100%', textAlign: 'center', fontSize: 50, fontWeight: 700, color: '#181314'}}>
				12 Gaya · <span style={{fontFamily: SERIF, fontStyle: 'italic', fontWeight: 400, color: '#C96A4C', fontSize: 62}}>{ADEGAN.nama}</span>
			</div>
			<div style={{position: 'absolute', top: 112, width: '100%', textAlign: 'center', fontSize: 26, color: '#8a8282'}}>{tFix === null ? 'animasi berjalan (loop)' : `detik lokal ${tFix.toFixed(2)}`}</div>
			{STYLES.map((s, i) => {
				const col = i % 4;
				const row = Math.floor(i / 4);
				const x = 24 + col * (cw + 24);
				const y = 180 + row * (ch + 150 - 60);
				const C = s.C;
				return (
					<div key={s.id} style={{position: 'absolute', left: x, top: y, width: cw}}>
						<div style={{width: cw, height: ch, borderRadius: 18, overflow: 'hidden', boxShadow: '0 14px 30px rgba(60,30,20,.18)'}}>
							<C t={t} uid={'sh' + i} />
						</div>
						<div style={{marginTop: 12, fontSize: 28, fontWeight: 700, color: '#181314', textAlign: 'center'}}>
							{i + 1}. {s.name}
						</div>
					</div>
				);
			})}
		</AbsoluteFill>
	);
};

// Satu kartu besar per gaya (cek detail). Prop: i (indeks gaya), loop 2.6 s
export const StyleSolo = ({i = 0}) => {
	useFonts();
	const T = useT();
	const C = STYLES[i].C;
	return (
		<AbsoluteFill style={{background: '#222'}}>
			<C t={(T % 2.6) + 0.1} uid="solo" />
		</AbsoluteFill>
	);
};
