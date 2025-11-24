#!/bin/bash

echo "=========================================="
echo "  KOPILER - START SERVER"
echo "=========================================="
echo ""

# Cek apakah PHP terinstall
if ! command -v php &> /dev/null; then
    echo "[ERROR] PHP tidak ditemukan!"
    echo "Pastikan PHP sudah terinstall dan ada di PATH"
    exit 1
fi

echo "[INFO] PHP ditemukan"
php --version
echo ""

# Cek apakah router.php ada
if [ ! -f "router.php" ]; then
    echo "[ERROR] File router.php tidak ditemukan!"
    echo "Pastikan Anda di folder yang benar: Kopiler-main/Kopiler-main"
    exit 1
fi

echo "[INFO] Router ditemukan"
echo ""

# Test koneksi database
echo "[INFO] Testing database connection..."
php test-connection.php
echo ""

# Start server
echo "=========================================="
echo "  Starting PHP Server..."
echo "  URL: http://localhost:8000"
echo "  Press Ctrl+C to stop"
echo "=========================================="
echo ""

php -S localhost:8000 router.php

