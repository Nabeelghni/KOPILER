<?php
// Fix All Passwords - Update semua password menjadi hash
require_once __DIR__ . '/../config/db.php';

echo "==========================================\n";
echo "  FIX ALL PASSWORDS\n";
echo "==========================================\n\n";

$defaultPassword = "password";
$hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

echo "🔑 Password default: '$defaultPassword'\n";
echo "🔐 Hash baru: $hashedPassword\n\n";

$allUsers = mysqli_query($conn, "SELECT id, username, password, role FROM users");
$updated = 0;
$skipped = 0;

while ($user = mysqli_fetch_assoc($allUsers)) {
    echo "📋 User: {$user['username']} (Role: {$user['role']})\n";

    $isValidHash = password_verify($defaultPassword, $user['password']);
    $isHashFormat = str_starts_with($user['password'], '$2y$') || str_starts_with($user['password'], '$2a$');

    if ($isValidHash && $isHashFormat) {
        echo "   ✅ Password sudah valid, skip\n";
        $skipped++;
        echo "\n";
        continue;
    }

    echo "   ⚠️  Password tidak valid, mengupdate...\n";
    $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $updateStmt->bind_param("si", $hashedPassword, $user['id']);

    if ($updateStmt->execute()) {
        $verifyStmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
        $verifyStmt->bind_param("s", $user['username']);
        $verifyStmt->execute();
        $verifyResult = $verifyStmt->get_result();
        $updatedUser = $verifyResult->fetch_assoc();

        if (password_verify($defaultPassword, $updatedUser['password'])) {
            echo "   ✅ Password berhasil diupdate dan diverifikasi!\n";
            $updated++;
        } else {
            echo "   ❌ Update berhasil tapi verifikasi gagal\n";
        }
    } else {
        echo "   ❌ Gagal update: " . mysqli_error($conn) . "\n";
    }

    echo "\n";
}

echo "==========================================\n";
echo "📊 SUMMARY:\n";
echo "   ✅ Updated: $updated user(s)\n";
echo "   ⏭️  Skipped: $skipped user(s)\n";
echo "\n✅ SELESAI!\n";
echo "\n🔐 Login dengan:\n";
echo "   - Username: admin, Password: password\n";
echo "   - Username: kasir, Password: password\n";
echo "   - Atau username lain dengan password: password\n";
echo "==========================================\n";
?>

<｜tool▁calls▁begin｜><｜tool▁call▁begin｜>
run_terminal_cmd
