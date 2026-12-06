@echo off
rem Jalankan-Pendataan.bat
rem Menjalankan peladen Pendataan Dasawisma pada komputer ini.
rem Jendela ini harus tetap terbuka selama aplikasi dipakai.
cd /d %~dp0
if exist php\php.exe (
  set PHP=php\php.exe
) else (
  set PHP=php
)
echo Menjalankan Pendataan Dasawisma ...
echo Buka peramban ke http://localhost:8000 pada komputer ini.
echo Dari HP atau komputer lain satu jaringan, buka http://ALAMAT-IP-KOMPUTER-INI:8000
echo Biarkan jendela ini terbuka. Tutup jendela ini untuk mematikan aplikasi.
start "" /min cmd /c "timeout /t 3 >nul & start http://localhost:8000"
%PHP% artisan serve --host=0.0.0.0 --port=8000
pause
