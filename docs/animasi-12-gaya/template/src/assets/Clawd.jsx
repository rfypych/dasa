import React from 'react';
import {C} from '../lib';

// Clawd balok 3D (gaya ref: muka depan oranye, atas lebih terang, sisi kanan lebih gelap, mata oval berkilau).
// Koordinat dasar: badan 120x80, titik (0,0) komponen = tengah bawah kaki. Gambar vektor, tajam di resolusi apa pun.
const D = [12, -9]; // arah kedalaman (kanan-atas)

const Block = ({x, y, w, h, front = C.clay, side = C.claySide, top = C.clayTop, dx = D[0], dy = D[1]}) => (
	<g>
		<path d={`M${x} ${y}L${x + w} ${y}L${x + w + dx} ${y + dy}L${x + dx} ${y + dy}Z`} fill={top} />
		<path d={`M${x + w} ${y}L${x + w + dx} ${y + dy}L${x + w + dx} ${y + h + dy}L${x + w} ${y + h}Z`} fill={side} />
		<rect x={x} y={y} width={w} height={h} fill={front} />
	</g>
);

// pose: armL/armR derajat (+ = naik), legs [dy x4], blink 0..1, eyes 'oval'|'happy'|'wide', look -1..1
export const Clawd = ({x = 0, y = 0, size = 1, armL = 0, armR = 0, legs = [0, 0, 0, 0], blink = 0, eyes = 'oval', look = 0, squash = 0, tilt = 0, opacity = 1, shadow = true}) => {
	const sx = 1 + squash * 0.1;
	const sy = 1 - squash * 0.1;
	const ex = look * 5;
	const eh = 11 * (1 - blink) + 1.2 * blink;
	return (
		<g transform={`translate(${x} ${y}) scale(${size})`} opacity={opacity}>
			{shadow && <ellipse cx={6} cy={2} rx={70} ry={7} fill="#5A2A1A" opacity={0.12} />}
			<g transform={`rotate(${tilt}) scale(${sx} ${sy})`}>
				{/* kaki (belakang dulu) */}
				{[-48, -24, 16, 40].map((lx, i) => (
					<g key={i} transform={`translate(0 ${-(legs[i] || 0)})`}>
						<Block x={lx - 2} y={-26} w={11} h={26} front="#E2714F" side="#B85C40" top={C.clay} dx={6} dy={-5} />
					</g>
				))}
				{/* lengan: engsel di sisi badan */}
				<g transform={`translate(-60 -64) rotate(${-armL})`}>
					<Block x={-16} y={-6} w={16} h={22} front="#E8754F" side="#B85C40" top={C.clayTop} dx={6} dy={-5} />
				</g>
				<g transform={`translate(${60 + D[0]} ${-64 + D[1] * 0.5}) rotate(${armR})`}>
					<Block x={0} y={-6} w={16} h={22} front="#D86A48" side="#AE5639" top={C.clayTop} dx={6} dy={-5} />
				</g>
				{/* badan */}
				<Block x={-60} y={-104} w={120} h={80} />
				{/* kilau tipis tepi atas muka depan */}
				<rect x={-60} y={-104} width={120} height={5} fill="#FFB596" opacity={0.55} />
				{/* mata */}
				{eyes === 'oval' && (
					<g>
						{[-22, 22].map((cx) => (
							<g key={cx}>
								<ellipse cx={cx + ex} cy={-66} rx={6.5} ry={eh} fill="#1E1210" />
								{blink < 0.5 && <ellipse cx={cx + ex - 2} cy={-71} rx={2.2} ry={3} fill="#fff" opacity={0.85} />}
							</g>
						))}
					</g>
				)}
				{eyes === 'happy' && (
					<g fill="none" stroke="#1E1210" strokeWidth={5} strokeLinecap="round">
						<path d={`M${-30 + ex} -62 Q${-22 + ex} -74 ${-14 + ex} -62`} />
						<path d={`M${14 + ex} -62 Q${22 + ex} -74 ${30 + ex} -62`} />
					</g>
				)}
				{eyes === 'wide' && (
					<g>
						{[-22, 22].map((cx) => (
							<g key={cx}>
								<ellipse cx={cx + ex} cy={-66} rx={8} ry={13} fill="#1E1210" />
								<ellipse cx={cx + ex - 2.5} cy={-72} rx={2.8} ry={3.6} fill="#fff" opacity={0.9} />
							</g>
						))}
					</g>
				)}
			</g>
		</g>
	);
};

// Pose siap pakai (t = detik)
export const CPOSE = {
	idle: (t) => ({armL: 8 + Math.sin(t * 2.2) * 6, armR: 8 + Math.sin(t * 2.2 + 1) * 6, squash: Math.sin(t * 3.2) * 0.05, blink: t % 3.4 < 0.12 ? 1 : 0, look: Math.sin(t * 0.7) * 0.5}),
	walk: (t) => ({armL: 10 + Math.sin(t * 9) * 18, armR: 10 - Math.sin(t * 9) * 18, legs: [Math.max(0, Math.sin(t * 9)) * 6, Math.max(0, -Math.sin(t * 9)) * 6, Math.max(0, -Math.sin(t * 9)) * 6, Math.max(0, Math.sin(t * 9)) * 6], squash: Math.abs(Math.sin(t * 9)) * 0.06, blink: t % 3 < 0.1 ? 1 : 0}),
	cheer: (t) => ({eyes: 'happy', armL: 70 + Math.sin(t * 14) * 12, armR: 70 + Math.sin(t * 14 + 1) * 12, squash: -Math.abs(Math.sin(t * 7)) * 0.12}),
	wave: (t) => ({eyes: 'happy', armL: 8, armR: 80 + Math.sin(t * 12) * 22, squash: Math.sin(t * 3) * 0.04}),
	surprise: () => ({eyes: 'wide', armL: 45, armR: 45, squash: -0.15}),
};
