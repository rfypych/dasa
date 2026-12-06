import React from 'react';
import {AbsoluteFill, Audio, Sequence, staticFile} from 'remotion';
import {SANS, SERIF, easeIO, lerp, prog, spr, useFonts, useT} from './lib';
import {STYLES} from './scene/styles';
import {LIST, LIST_END, TOTAL, W} from './words.js';
import {SFX} from './sfx.js';
import {CONFIG} from './config.js';

export {TOTAL};

const INK = '#161213';
const CORAL = '#C96A4C';
const CARD = {x: 552, y: 486, w: 460, h: 818};
const LIST_X = 60;
const LIST_Y = 506;
const LIST_DY = 66;
// Semua waktu dihitung dari src/words.js (dibuat otomatis oleh scripts/make_words.mjs)
const CTA_IN = W.cta - 0.18; // penutup gelap masuk sedikit sebelum kalimat penutup

// ---------- elemen dasar ----------
const Bg = ({dark}) => (
	<AbsoluteFill style={{background: '#F4F3F2'}}>
		<AbsoluteFill
			style={{
				backgroundImage: 'radial-gradient(circle, rgba(70,60,60,.24) 1.7px, transparent 2.3px)',
				backgroundSize: '19px 19px',
				WebkitMaskImage: 'radial-gradient(ellipse 75% 62% at 50% 46%, transparent 30%, #000 100%)',
				maskImage: 'radial-gradient(ellipse 75% 62% at 50% 46%, transparent 30%, #000 100%)',
			}}
		/>
		<AbsoluteFill style={{background: 'radial-gradient(ellipse 80% 60% at 50% 50%, #1a1418 0%, #0A090B 70%)', opacity: dark}} />
	</AbsoluteFill>
);

// bintang koral sederhana (bukan logo resmi)
const Spark = ({size = 70, rot = 0, color = CORAL}) => (
	<svg width={size} height={size} viewBox="-50 -50 100 100" style={{display: 'inline-block', transform: `rotate(${rot}deg)`, verticalAlign: 'middle'}}>
		{Array.from({length: 12}, (_, i) => {
			const L = i % 2 ? 34 : 47;
			return <rect key={i} x={-4.5} y={-L} width={9} height={L - 8} rx={4.5} fill={color} transform={`rotate(${i * 30})`} />;
		})}
	</svg>
);

const pulse = (t, a, d = 0.36, amt = 0.16) => (t > a && t < a + d ? 1 + amt * Math.sin(((t - a) / d) * Math.PI) : 1);

const Title = ({t, o}) => {
	const p12 = pulse(t, W.montase, 0.4, 0.22);
	const pc = pulse(t, W.merek - 0.04, 0.5, 0.1);
	const rot = t * 18 + Math.max(0, Math.min(1, (t - W.merek + 0.04) / 0.6)) * 180;
	const glow = t > W.merek - 0.04 && t < W.merek + 0.7 ? Math.sin(((t - W.merek + 0.04) / 0.74) * Math.PI) : 0;
	// angka di awal judul1 berdenyut saat diucapkan
	const m = CONFIG.judul1.match(/^(\d+)\s+(.*)$/);
	const fs1 = CONFIG.judul1.length > 18 ? Math.round(94 * 18 / CONFIG.judul1.length) : 94;
	return (
		<div style={{position: 'absolute', top: 104, width: '100%', textAlign: 'center', opacity: o, color: INK, transform: `translateY(${(1 - o) * -30}px)`}}>
			<div style={{fontFamily: SANS, fontWeight: 900, fontStyle: 'italic', fontSize: fs1, lineHeight: 1.04, letterSpacing: -1.5}}>
				{m ? (
					<>
						<span style={{display: 'inline-block', transform: `scale(${p12})`, color: p12 > 1.01 ? CORAL : INK}}>{m[1]}</span> {m[2]}
					</>
				) : (
					CONFIG.judul1
				)}
			</div>
			<div style={{lineHeight: 1, marginTop: 2, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 24}}>
				{CONFIG.judul2 && <span style={{fontFamily: SANS, fontWeight: 700, fontStyle: 'italic', fontSize: 70, letterSpacing: -1}}>{CONFIG.judul2}</span>}
				<span
					style={{
						fontFamily: SERIF,
						fontStyle: 'italic',
						color: CORAL,
						fontSize: 116,
						display: 'inline-block',
						transform: `scale(${pc})`,
						textShadow: glow ? `0 0 ${30 * glow}px rgba(232,140,105,${0.8 * glow})` : 'none',
					}}
				>
					{CONFIG.judulMerek}
				</span>
				<Spark size={82} rot={rot} />
			</div>
			<div style={{fontFamily: SANS, fontWeight: 400, fontSize: 50, color: '#3B3536', marginTop: 4}}>{CONFIG.judul3}</div>
		</div>
	);
};

const List = ({t, o}) => (
	<div style={{position: 'absolute', left: LIST_X, top: LIST_Y, opacity: o}}>
		{STYLES.map((s, i) => {
			const on = LIST[i] - 0.06;
			const p = prog(t, on, on + 0.24);
			const next = i < 11 ? LIST[i + 1] - 0.06 : LIST_END + 0.4;
			const cur = t >= on && t < next;
			const hp = cur ? Math.min(1, (t - on) / 0.15) : 0;
			return (
				<div key={s.id} style={{height: LIST_DY, display: 'flex', alignItems: 'center', fontFamily: SANS, fontSize: 38, whiteSpace: 'nowrap'}}>
					<span style={{width: 62, fontWeight: 600, color: p > 0 ? INK : '#A49D9D'}}>{i + 1}.</span>
					<span
						style={{
							display: 'inline-block',
							fontWeight: 700,
							color: cur ? CORAL : INK,
							opacity: p,
							filter: `blur(${(1 - p) * 6}px)`,
							transform: `translateX(${(1 - p) * -26}px) scale(${1 + hp * 0.06})`,
							transformOrigin: 'left center',
						}}
					>
						{CONFIG.gaya[i]?.nama ?? s.name}
					</span>
				</div>
			);
		})}
	</div>
);

const Sty = ({i, lt, uid, small}) => {
	const S = STYLES[i].C;
	return <S t={Math.max(0, lt)} uid={uid} small={small} />;
};
const abs = {position: 'absolute', left: 0, top: 0, width: '100%', height: '100%'};

// ---------- kartu HP ----------
const Card = ({t, o}) => {
	let inner = null;
	if (t < W.montase) {
		inner = <Sty i={2} lt={t * 0.95 + 0.12} uid="hero" />;
	} else if (t < W.mozaik - 0.02) {
		const MONT = (W.mozaik - W.montase) / 12; // durasi tiap gaya di montase
		const k = Math.min(11, Math.floor((t - W.montase) / MONT));
		inner = <Sty i={k} lt={1.25 + (t - W.montase) * 0.6} uid={`mt${k}`} />;
	} else if (t < LIST[0] - 0.06) {
		// mozaik 3x4 -> zoom ke Pixel Art
		const q = prog(t, LIST[0] - 0.22, LIST[0] + 0.02, easeIO);
		const tw = CARD.w / 3;
		const th = CARD.h / 4;
		inner = (
			<div style={{...abs, background: '#111'}}>
				{STYLES.map((s, i) => {
					const a = W.mozaik + i * 0.06;
					const sp = spr(t, a, 0.45, 0.35);
					const col = i % 3;
					const row = Math.floor(i / 3);
					return (
						<div key={s.id} style={{position: 'absolute', left: col * tw + 3, top: row * th + 3, width: tw - 6, height: th - 6, borderRadius: 8, overflow: 'hidden', transform: `scale(${sp})`, opacity: Math.min(1, sp * 1.5) * (1 - prog(t, LIST[0] - 0.06, LIST[0] + 0.02))}}>
							<Sty i={i} lt={(t - a) + 0.25} uid={`mz${i}`} small />
						</div>
					);
				})}
				{q > 0 && (
					<div style={{position: 'absolute', left: lerp(q, 3, 0), top: lerp(q, 3, 0), width: lerp(q, tw - 6, CARD.w), height: lerp(q, th - 6, CARD.h), borderRadius: lerp(q, 8, 0), overflow: 'hidden', opacity: Math.min(1, q * 4)}}>
						<Sty i={0} lt={0.45 + (t - LIST[0])} uid="zoom" />
					</div>
				)}
			</div>
		);
	} else {
		let c = 0;
		for (let i = 0; i < 12; i++) if (t >= LIST[i] - 0.08) c = i;
		const s = c > 0 ? prog(t, LIST[c] - 0.08, LIST[c] + 0.16, easeIO) : 1;
		inner = (
			<>
				{s < 1 && (
					<div style={{...abs, transform: `translateX(${-s * 100}%)`}}>
						<Sty i={c - 1} lt={0.45 + (t - LIST[c - 1])} uid={`ls${c - 1}`} />
					</div>
				)}
				<div style={{...abs, transform: `translateX(${(1 - s) * 100}%)`}}>
					<Sty i={c} lt={0.45 + (t - LIST[c])} uid={`ls${c}`} />
				</div>
			</>
		);
	}
	const enter = spr(t, -0.05, 0.5, 0.2);
	return (
		<div
			style={{
				position: 'absolute',
				left: CARD.x,
				top: CARD.y,
				width: CARD.w,
				height: CARD.h,
				borderRadius: 24,
				overflow: 'hidden',
				background: '#111',
				boxShadow: '0 30px 70px rgba(40,20,20,.30), 0 6px 14px rgba(0,0,0,.14)',
				opacity: o,
				transform: `translateX(${(1 - enter) * 60}px) scale(${0.96 + 0.04 * o})`,
			}}
		>
			{inner}
		</div>
	);
};

// ---------- penutup ----------
const ROW = {w: 252, h: 448, gap: 26};
const Marquee = ({t, row}) => {
	const pitch = ROW.w + ROW.gap;
	const span = pitch * 6;
	const sc = (t - CTA_IN) * 110;
	const y = row === 0 ? 150 : 1300;
	const ent = spr(t, CTA_IN + row * 0.08, 0.6, 0.25);
	const items = [];
	for (let i = 0; i < 6; i++) {
		const idx = row * 6 + i;
		let x = row === 0 ? (((i * pitch - sc) % span) + span) % span : (((i * pitch + sc) % span) + span) % span;
		x -= pitch * 0.5;
		[x, x - span].forEach((xx, k) => {
			if (xx > -ROW.w && xx < 1080) items.push({idx, x: xx, key: `${idx}_${k}`});
		});
	}
	return (
		<div style={{position: 'absolute', left: 0, top: y, width: 1080, height: ROW.h, opacity: ent, transform: `translateY(${(1 - ent) * (row === 0 ? -90 : 90)}px)`}}>
			{items.map(({idx, x, key}) => (
				<div key={key} style={{position: 'absolute', left: x, top: 0, width: ROW.w, height: ROW.h, borderRadius: 18, overflow: 'hidden', boxShadow: '0 18px 40px rgba(0,0,0,.5)'}}>
					<Sty i={idx} lt={((t - CTA_IN + idx * 0.41) % 2.6) + 0.2} uid={`cta${key}`} />
				</div>
			))}
		</div>
	);
};

const Word = ({t, a, children, style}) => {
	const p = prog(t, a - 0.1, a + 0.14);
	return <span style={{display: 'inline-block', opacity: p, filter: `blur(${(1 - p) * 8}px)`, transform: `translateY(${(1 - p) * 14}px)`, ...style}}>{children}</span>;
};

// Kalimat dari config: kata muncul bergiliran merata dalam [a, b]. *kata* = serif miring koral.
const EM = {fontFamily: SERIF, fontStyle: 'italic', fontWeight: 400, color: '#F0957A', fontSize: '1.28em'};
const Line = ({t, text, a, b, style}) => {
	const ws = (text || '').split(/\s+/).filter(Boolean);
	return (
		<div style={style}>
			{ws.map((w, i) => (
				<React.Fragment key={i}>
					<Word t={t} a={a + ((b - a) * i) / Math.max(1, ws.length)} style={/^\*.+\*/.test(w) ? EM : undefined}>
						{w.replace(/\*/g, '')}
					</Word>
					{i < ws.length - 1 ? ' ' : ''}
				</React.Fragment>
			))}
		</div>
	);
};

const Cta = ({t}) => {
	const aOut = prog(t, W.ajak - 0.12, W.ajak);
	const mau = spr(t, W.kata - 0.06, 0.55, 0.55);
	const glow = t > W.kata ? 0.55 + 0.45 * Math.sin((t - W.kata) * 5) : 0;
	const n1 = (CONFIG.ctaBaris1 || '').split(/\s+/).filter(Boolean).length;
	const n2 = (CONFIG.ctaBaris2 || '').split(/\s+/).filter(Boolean).length;
	const mid = W.cta + ((W.ajak - 0.2 - W.cta) * n1) / Math.max(1, n1 + n2);
	const kataFs = Math.min(230, Math.round(1500 / (CONFIG.ctaKata.length + 3)));
	return (
		<div style={{position: 'absolute', left: 0, top: 640, width: 1080, height: 640, display: 'flex', alignItems: 'center', justifyContent: 'center', textAlign: 'center', color: '#fff'}}>
			<div style={{position: 'absolute', width: 1000, opacity: 1 - aOut, transform: `scale(${1 - aOut * 0.08})`}}>
				<Line t={t} text={CONFIG.ctaBaris1} a={W.cta} b={mid} style={{fontFamily: SANS, fontWeight: 700, fontSize: 92, lineHeight: 1.1}} />
				<Line t={t} text={CONFIG.ctaBaris2} a={mid} b={W.ajak - 0.2} style={{fontFamily: SANS, fontWeight: 400, fontSize: 64, color: '#E9E3E1'}} />
			</div>
			<div style={{position: 'absolute', width: 1000, opacity: aOut}}>
				<div style={{fontFamily: SANS, fontWeight: 700, fontSize: 86, lineHeight: 1}}>
					<Word t={t} a={W.ajak}>{CONFIG.ctaAjak}</Word>
				</div>
				<div
					style={{
						fontFamily: SERIF,
						fontStyle: 'italic',
						color: '#F0957A',
						fontSize: kataFs,
						lineHeight: 1.02,
						display: 'inline-block',
						opacity: Math.min(1, mau * 2),
						transform: `scale(${0.4 + 0.6 * mau})`,
						textShadow: `0 0 ${40 * glow}px rgba(240,140,110,${0.55 * glow})`,
					}}
				>
					{`“${CONFIG.ctaKata}”`}
				</div>
				<Line t={t} text={CONFIG.ctaTutup} a={W.tutup} b={Math.max(W.tutup + 0.2, W.end - 0.2)} style={{fontFamily: SANS, fontWeight: 400, fontSize: 54, color: '#E9E3E1', marginTop: 6}} />
			</div>
		</div>
	);
};

// ---------- komposisi utama ----------
export const Main = () => {
	useFonts();
	const t = useT();
	const out = prog(t, CTA_IN - 0.1, CTA_IN + 0.22, easeIO); // tata letak terang keluar
	const dark = prog(t, CTA_IN - 0.08, CTA_IN + 0.24, easeIO);
	return (
		<AbsoluteFill style={{overflow: 'hidden'}}>
			<Bg dark={dark} />
			{out < 1 && (
				<>
					<Title t={t} o={1 - out} />
					<List t={t} o={1 - out} />
					<Card t={t} o={1 - out} />
				</>
			)}
			{t > CTA_IN - 0.1 && (
				<>
					<Marquee t={t} row={0} />
					<Marquee t={t} row={1} />
					<Cta t={t} />
				</>
			)}
			<Audio src={staticFile('voice_final.wav')} />
			{SFX.map(([s, name, vol], i) => (
				<Sequence key={i} from={Math.round(s * 60)} durationInFrames={90} layout="none">
					<Audio src={staticFile(`sfx/${name}.wav`)} volume={vol} />
				</Sequence>
			))}
		</AbsoluteFill>
	);
};
