import React from 'react';

// ---------- Clawd mini (dipakai adegan bawaan; boleh dipakai adegan lain) ----------
// Digambar dengan badan di sekitar y -210..-180 (koordinat objek). Geser/skala dengan <g transform>.
export const MiniClawd = ({m, k}) => {
	const line = k.line;
	const sw = k.sw || 0;
	const body = line ? 'none' : k.clawd;
	const st = line || sw ? k.clawdInk || k.ink : 'none';
	const y0 = -(m.hop || 0);
	const ey = -197 + y0;
	return (
		<g>
			<rect x={-31} y={-196 + y0} width={8} height={12} fill={line ? 'none' : k.clawdDk} stroke={st} strokeWidth={sw} />
			<g transform={`translate(25 ${-194 + y0}) rotate(${-(m.wave || 0) * (110 + (m.waveAng || 0) * 25)})`}>
				<rect x={0} y={-2} width={8} height={12} fill={line ? 'none' : k.clawdDk} stroke={st} strokeWidth={sw} />
			</g>
			<rect x={-24} y={-210 + y0} width={48} height={30} rx={k.round ? 7 : 1} fill={body} stroke={st} strokeWidth={sw} />
			{m.happy ? (
				<g fill="none" stroke={k.eye} strokeWidth={line ? sw : 3} strokeLinecap="round">
					<path d={`M-15 ${ey + 2} Q-10 ${ey - 5} -5 ${ey + 2}`} />
					<path d={`M5 ${ey + 2} Q10 ${ey - 5} 15 ${ey + 2}`} />
				</g>
			) : (
				<g fill={k.eye}>
					<ellipse cx={-10} cy={ey + 2} rx={3} ry={4.5} />
					<ellipse cx={10} cy={ey + 2} rx={3} ry={4.5} />
				</g>
			)}
		</g>
	);
};

