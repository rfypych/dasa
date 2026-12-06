import {Config} from '@remotion/cli/config';
import fs from 'node:fs';

// Windows: kalau path folder proyek panjang, Chrome bawaan Remotion bisa gagal jalan (batas 260 karakter).
// Edge sudah terpasang di semua Windows 10/11, jadi dipakai sebagai browser render.
const EDGE = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
if (process.platform === 'win32' && fs.existsSync(EDGE)) Config.setBrowserExecutable(EDGE);
