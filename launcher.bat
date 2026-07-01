@echo off
title LT POS Launcher
echo ==================================================
echo              LT POS Launcher v1.0
echo       Offline-First POS System untuk UMKM
echo ==================================================
echo.

:: Check if port 8000 is already in use
netstat -ano | findstr :8000 >nul
if %errorlevel% equ 0 (
    echo [Pemberitahuan] Port 8000 sudah digunakan.
    echo Membuka aplikasi LT POS di browser...
    start http://127.0.0.1:8000
    timeout /t 3 >nul
    exit
)

echo Menghidupkan server lokal PHP pada port 8000...
:: Runs the built-in php server in background
start /b php -S 127.0.0.1:8000 >nul 2>&1

:: Wait for server to start
timeout /t 2 /nobreak >nul

echo Membuka LT POS di browser bawaan sistem...
start http://127.0.0.1:8000

echo.
echo ==================================================
echo [STATUS] Server AKTIF dan berjalan lancar.
echo JANGAN TUTUP jendela ini selama menggunakan aplikasi.
echo Tekan TOMBOL APA SAJA untuk MEMATIKAN server dan keluar.
echo ==================================================
pause >nul

echo Menghentikan server lokal PHP...
taskkill /f /im php.exe >nul 2>&1
echo Selesai! Sampai jumpa kembali.
timeout /t 2 >nul
exit
