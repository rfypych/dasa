// Cek hasil render: ukuran, fps, durasi, loudness, true peak + contact sheet 12 frame.
// Pemakaian (dari folder proyek): node scripts/check_video.mjs out/video.mp4
import ffmpeg from 'ffmpeg-static';
import {spawnSync} from 'node:child_process';
import fs from 'node:fs';

const f = process.argv[2];
if (!f || !fs.existsSync(f)) {
	console.error('Pemakaian: node scripts/check_video.mjs <video.mp4>');
	process.exit(1);
}
const info = spawnSync(ffmpeg, ['-hide_banner', '-i', f], {encoding: 'utf8'}).stderr;
const v = info.match(/Video: .*?(\d{3,4})x(\d{3,4}).*?(\d+(?:\.\d+)?) fps/);
const d = info.match(/Duration: (\d+):(\d+):([\d.]+)/);
const r = spawnSync(ffmpeg, ['-hide_banner', '-nostats', '-i', f, '-af', 'ebur128=peak=true', '-f', 'null', '-'], {encoding: 'utf8'});
const sum = (r.stderr || '').split('Summary:')[1] || '';
const I = (sum.match(/I:\s+(-?[\d.]+) LUFS/) || [])[1];
const TP = (sum.match(/Peak:\s+(-?[\d.]+) dBFS/) || [])[1];
const dur = d ? +d[1] * 3600 + +d[2] * 60 + +d[3] : 0;
console.log(`${f}\n  ${v ? `${v[1]}x${v[2]} ${v[3]} fps` : '?'} | ${dur.toFixed(2)} s | ${I} LUFS | true peak ${TP} dBTP`);
if (TP && +TP > -1) console.log('  PERHATIAN: true peak > -1 dBTP -> kecilkan volume SFX di src/sfx.js');
const sheet = f.replace(/\.mp4$/i, '_cek.jpg');
const step = Math.max(0.5, dur / 12);
spawnSync(ffmpeg, ['-v', 'error', '-y', '-i', f, '-vf', `fps=1/${step.toFixed(3)},scale=270:-1,tile=6x2`, '-frames:v', '1', sheet]);
console.log(`  contact sheet: ${sheet}`);
