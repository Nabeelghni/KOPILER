<?php
// Fix Passwords - Update semua password menjadi hash
require_once __DIR__ . '/../config/db.php';

echo "==========================================\n";
echo "  FIX PASSWORDS - UPDATE KE HASH\n";
echo "==========================================\n\n";

$defaultPassword = "password";
$hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

echo "🔑 Password default: '$defaultPassword'\n";
echo "🔐 Hash baru: $hashedPassword\n\n";

// Update semua user
$users = ['admin', 'kasir'];

foreach ($users as $username) {
    // Cek apakah user ada
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update password
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $updateStmt->bind_param("ss", $hashedPassword, $username);
        
        if ($updateStmt->execute()) {
            echo "✅ Password untuk '$username' berhasil diupdate!\n";
            
            // Verify
            $verifyStmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
            $verifyStmt->bind_param("s", $username);
            $verifyStmt->execute();
            $verifyResult = $verifyStmt->get_result();
            $user = $verifyResult->fetch_assoc();
            
            if (password_verify($defaultPassword, $user['password'])) {
                echo "   ✅ Verifikasi password BERHASIL\n";
            } else {
                echo "   ❌ Verifikasi password GAGAL\n";
            }
        } else {
            echo "❌ Gagal update password untuk '$username': " . mysqli_error($conn) . "\n";
        }
    } else {
        echo "⚠️  User '$username' tidak ditemukan\n";
    }
    echo "\n";
}

// Update semua user yang password-nya masih plain text
echo "🔍 Mencari user dengan password plain text...\n";
$allUsers = mysqli_query($conn, "SELECT id, username, password FROM users");

while ($user = mysqli_fetch_assoc($allUsers)) {
    // Cek apakah password sudah di-hash (hash biasanya dimulai dengan $2y$)
    if (!str_starts_with($user['password'], '$2y$') && !str_starts_with($user['password'], '$2a$')) {
        echo "⚠️  User '{$user['username']}' memiliki password plain text, mengupdate...\n";
        
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updateStmt->bind_param("si", $hashedPassword, $user['id']);
        
        if ($updateStmt->execute()) {
            echo "   ✅ Password untuk '{$user['username']}' berhasil diupdate!\n";
        }
    }
}

echo "\n==========================================\n";
echo "✅ SELESAI!\n";
echo "Sekarang Anda bisa login dengan:\n";
echo "  - Username: admin, Password: password\n";
echo "  - Username: kasir, Password: password\n";
echo "==========================================\n";
?>

