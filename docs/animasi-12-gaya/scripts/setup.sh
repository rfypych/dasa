#!/bin/bash
# Siapkan proyek video "12 Gaya Animasi" (Mac / Linux).
# Pemakaian:  bash "<folder skill>/scripts/setup.sh" "<folder proyek baru>"
set -e
P="$1"
[ -z "$P" ] && { echo "pemakaian: setup.sh <folder-proyek>"; exit 1; }
command -v node >/dev/null || { echo "Node.js belum terpasang. Pasang Node.js LTS dari https://nodejs.org"; exit 1; }
SK="$(cd "$(dirname "$0")/.." && pwd)"
mkdir -p "$P/scripts" "$P/out" "$P/work"
cp -Rn "$SK/template/." "$P/"
cp "$SK"/scripts/*.mjs "$P/scripts/"
cd "$P"
echo "Memasang Remotion + ffmpeg (sekali saja, 2-5 menit)..."
npm install --no-fund --no-audit
[ -f node_modules/ffmpeg-static/ffmpeg ] || node node_modules/ffmpeg-static/install.js
chmod +x node_modules/ffmpeg-static/ffmpeg
echo ""
echo "SIAP: $(pwd)"
echo "Catatan Mac: font Segoe (Windows) tidak ada -> otomatis pakai Helvetica Neue / Chalkboard."
echo "Langkah berikut: node scripts/vo_prep.mjs \"<file VO>\""
