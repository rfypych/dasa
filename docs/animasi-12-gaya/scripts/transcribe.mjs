// Transkrip kata-per-kata VO dengan whisper.cpp (offline). Bahasa diambil dari src/config.js (CONFIG.bahasa).
// Pemakaian (dari folder proyek): node scripts/transcribe.mjs [file=public/voice_final.wav] [model=small]
// Pertama kali: mengunduh whisper.cpp (~10 MB) + model small (~466 MB) ke folder proyek/whisper.cpp.
// Hasil: public/captions.json + daftar kata di layar (cek ejaannya, nama gaya harus terbaca).
import ffmpeg from 'ffmpeg-static';
import {downloadWhisperModel, installWhisperCpp, toCaptions, transcribe} from '@remotion/install-whisper-cpp';
import {execFileSync} from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import {pathToFileURL} from 'node:url';

const input = process.argv[2] || 'public/voice_final.wav';
const model = process.argv[3] || 'small';
const VERSION = '1.5.5';
const {CONFIG} = await import(pathToFileURL(path.resolve('src/config.js')).href);
const dir = path.resolve('whisper.cpp');
const wav = path.resolve('public/voice16k.wav');

execFileSync(ffmpeg, ['-v', 'error', '-y', '-i', input, '-vn', '-ar', '16000', '-ac', '1', '-c:a', 'pcm_s16le', wav]);
await installWhisperCpp({to: dir, version: VERSION, printOutput: false});
await downloadWhisperModel({model, folder: dir, printOutput: true});
const out = await transcribe({inputPath: wav, whisperPath: dir, whisperCppVersion: VERSION, model, tokenLevelTimestamps: true, language: CONFIG.bahasa || 'id', splitOnWord: true, printOutput: false});
const {captions} = toCaptions({whisperCppOutput: out});
fs.writeFileSync('public/captions.json', JSON.stringify(captions, null, 1));
console.log(captions.map((c) => `${(c.startMs / 1000).toFixed(2)} ${c.text.trim()}`).join(' | '));
console.log('\nLanjut: node scripts/make_words.mjs');
