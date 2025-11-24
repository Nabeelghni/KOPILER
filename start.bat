@echo off
echo ==========================================
echo   KOPILER - START SERVER
echo ==========================================
echo.

REM Cek apakah PHP terinstall
php --version >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan!
    echo Pastikan PHP sudah terinstall dan ada di PATH
    pause
    exit /b 1
)

echo [INFO] PHP ditemukan
php --version
echo.

REM Cek apakah router.php ada
if not exist "router.php" (
    echo [ERROR] File router.php tidak ditemukan!
    echo Pastikan Anda di folder yang benar: Kopiler-main\Kopiler-main
    pause
    exit /b 1
)

echo [INFO] Router ditemukan
echo.

REM Kill existing server on port 8000
echo [INFO] Checking for existing server on port 8000...
for /f "tokens=5" %%a in ('netstat -ano ^| findstr :8000 ^| findstr LISTENING') do (
    echo [INFO] Killing existing process PID: %%a
    taskkill /F /PID %%a >nul 2>&1
)
timeout /t 1 /nobreak >nul
echo [INFO] Port 8000 is now free
echo.

REM Test koneksi database
echo [INFO] Testing database connection...
php test-connection.php
echo.

REM Start server
echo ==========================================
echo   Starting PHP Server...
echo   URL: http://localhost:8000
echo   Press Ctrl+C to stop
echo ==========================================
echo.

php -S 127.0.0.1:8000 router.php

pause

