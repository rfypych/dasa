# Siapkan proyek video "12 Gaya Animasi" (Windows PowerShell).
# Pemakaian:  powershell -ExecutionPolicy Bypass -File "<folder skill>\scripts\setup.ps1" "<folder proyek baru>"
param([Parameter(Mandatory = $true)][string]$Proyek)
$ErrorActionPreference = 'Stop'
$SK = Split-Path -Parent $PSScriptRoot

if (-not (Get-Command node -ErrorAction SilentlyContinue)) { throw 'Node.js belum terpasang. Pasang Node.js LTS dari https://nodejs.org lalu ulangi.' }
New-Item -ItemType Directory -Force $Proyek | Out-Null
$P = (Resolve-Path $Proyek).Path
New-Item -ItemType Directory -Force "$P\scripts", "$P\out", "$P\work" | Out-Null

# template (tidak menimpa file yang sudah ada)
Get-ChildItem -Path "$SK\template" -Recurse -File | ForEach-Object {
	$rel = $_.FullName.Substring("$SK\template".Length + 1)
	$dst = Join-Path $P $rel
	if (-not (Test-Path $dst)) { New-Item -ItemType Directory -Force (Split-Path $dst) | Out-Null; Copy-Item $_.FullName $dst }
}
Copy-Item "$SK\scripts\*.mjs" "$P\scripts\" -Force

# Font Segoe dari Windows milik sendiri (tidak ikut di zip karena lisensi Microsoft)
foreach ($f in 'segoeui.ttf', 'seguisb.ttf', 'segoeuib.ttf', 'seguibl.ttf', 'segoeuii.ttf', 'segoeuiz.ttf', 'seguibli.ttf', 'segoepr.ttf', 'segoeprb.ttf') {
	$s = Join-Path $env:WINDIR "Fonts\$f"
	if (Test-Path $s) { Copy-Item $s "$P\public\fonts\$f" -Force } else { Write-Host "PERINGATAN: font $f tidak ada, dipakai font cadangan." }
}

Set-Location $P
Write-Host 'Memasang Remotion + ffmpeg (sekali saja, 2-5 menit)...'
npm install --no-fund --no-audit
if (-not (Test-Path 'node_modules\ffmpeg-static\ffmpeg.exe')) { node node_modules\ffmpeg-static\install.js }
if (-not (Test-Path 'node_modules\ffmpeg-static\ffmpeg.exe')) { throw 'ffmpeg gagal terpasang. Jalankan: npm rebuild ffmpeg-static' }
Write-Host ''
Write-Host "SIAP: $P"
Write-Host 'Langkah berikut: node scripts/vo_prep.mjs "<file VO>"'
