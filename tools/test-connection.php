<?php
// Test Database Connection
require_once __DIR__ . '/../config/db.php';

echo "==========================================\n";
echo "  TEST KONEKSI DATABASE\n";
echo "==========================================\n\n";

if ($conn) {
    echo "✅ Koneksi database BERHASIL!\n";
    echo "   Host: localhost\n";
    echo "   Database: KOPILER\n\n";
    
    // Test query
    $query = "SHOW TABLES";
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        echo "✅ Query test BERHASIL!\n";
        echo "\n📋 Tabel yang tersedia:\n";
        while ($row = mysqli_fetch_array($result)) {
            echo "   - " . $row[0] . "\n";
        }
        
        // Cek apakah tabel sudah ada
        $tables = ['users', 'barang', 'transaksi', 'pencatatan_harian'];
        echo "\n📊 Status Tabel:\n";
        foreach ($tables as $table) {
            $check = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
            if (mysqli_num_rows($check) > 0) {
                $count = mysqli_query($conn, "SELECT COUNT(*) as total FROM $table");
                $total = mysqli_fetch_assoc($count)['total'];
                echo "   ✅ $table - Ada ($total records)\n";
            } else {
                echo "   ❌ $table - Tidak ada (Perlu import database/kopiler.sql)\n";
            }
        }
        
        echo "\n✅ Database siap digunakan!\n";
    } else {
        echo "❌ Query test GAGAL: " . mysqli_error($conn) . "\n";
    }
    
    mysqli_close($conn);
} else {
    echo "❌ Koneksi database GAGAL!\n";
    echo "   Error: " . mysqli_connect_error() . "\n\n";
    echo "💡 SOLUSI:\n";
    echo "   1. Pastikan MySQL/XAMPP sudah berjalan\n";
    echo "   2. Cek config/db.php:\n";
    echo "      - Host: localhost\n";
    echo "      - User: root\n";
    echo "      - Password: (kosong atau password MySQL Anda)\n";
    echo "      - Database: KOPILER (atau kopiler)\n";
    echo "   3. Buat database jika belum ada:\n";
    echo "      CREATE DATABASE IF NOT EXISTS kopiler;\n";
    echo "   4. Import database/kopiler.sql\n";
}

echo "\n==========================================\n";
?>

