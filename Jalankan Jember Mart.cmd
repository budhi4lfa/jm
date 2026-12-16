@echo off
setlocal
title Jalankan Jember Mart
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File "%~dp0scripts\start-apache-local.ps1" -OpenBrowser
if errorlevel 1 (
    echo.
    echo Periksa pesan di atas, lalu coba kembali.
    pause
    exit /b 1
)
echo.
echo Website menggunakan Apache Laragon di http://localhost:8080/
echo Laragon berjalan otomatis saat masuk Windows. Jendela ini boleh ditutup.
pause >nul
