@echo off
title Jajan Nusantara
cd /d "%~dp0"
set PHP=php
if exist "C:\xampp\php\php.exe" set PHP=C:\xampp\php\php.exe
"%PHP%" -v >nul 2>&1
if errorlevel 1 (
  echo PHP tidak ditemukan. Install XAMPP dulu dari apachefriends.org
  pause
  exit /b
)
netstat -ano | findstr ":3306 " | findstr LISTENING >nul
if errorlevel 1 (
  if exist "C:\xampp\mysql\bin\mysqld.exe" (
    echo Menyalakan MySQL, tunggu sebentar...
    start "MySQL" /min "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
    timeout /t 7 >nul
  ) else (
    echo MySQL belum jalan. Start MySQL di XAMPP Control Panel lalu jalankan file ini lagi.
    pause
    exit /b
  )
)
echo.
echo Website berjalan di http://localhost:8000
echo Biarkan jendela ini terbuka. Tekan Ctrl+C untuk berhenti.
echo.
start "" http://localhost:8000
"%PHP%" -S localhost:8000 -t .
pause
