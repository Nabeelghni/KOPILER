<?php
// Test Login - Debug
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

echo "==========================================\n";
echo "  TEST LOGIN DEBUG\n";
echo "==========================================\n\n";

// Test password hash
$testPassword = "password";
echo "🔑 Testing password: '$testPassword'\n\n";

// Ambil semua user
$query = "SELECT id, username, password, role FROM users";
$result = mysqli_query($conn, $query);

echo "📋 Users di database:\n";
echo str_repeat("-", 80) . "\n";

while ($user = mysqli_fetch_assoc($result)) {
    echo "Username: " . $user['username'] . "\n";
    echo "Password Hash: " . substr($user['password'], 0, 30) . "...\n";
    echo "Role: " . $user['role'] . "\n";
    
    // Test password verify
    $isValid = password_verify($testPassword, $user['password']);
    echo "Password Verify: " . ($isValid ? "✅ VALID" : "❌ INVALID") . "\n";
    
    // Test dengan prepared statement
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $user['username']);
    $stmt->execute();
    $testResult = $stmt->get_result();
    
    if ($testResult->num_rows === 1) {
        $testUser = $testResult->fetch_assoc();
        $testIsValid = password_verify($testPassword, $testUser['password']);
        echo "Prepared Statement Test: " . ($testIsValid ? "✅ VALID" : "❌ INVALID") . "\n";
    }
    
    echo str_repeat("-", 80) . "\n\n";
}

// Test login flow
echo "\n🔍 Testing Login Flow:\n";
echo str_repeat("-", 80) . "\n";

$testUsername = "admin";
$testPassword = "password";

$stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
$stmt->bind_param("s", $testUsername);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    echo "✅ User ditemukan: " . $user['username'] . "\n";
    
    if (password_verify($testPassword, $user['password'])) {
        echo "✅ Password BENAR\n";
        echo "✅ Login akan BERHASIL\n";
        echo "   User ID: " . $user['id'] . "\n";
        echo "   Role: " . $user['role'] . "\n";
    } else {
        echo "❌ Password SALAH\n";
        echo "   Hash di DB: " . substr($user['password'], 0, 30) . "...\n";
        echo "   Test Hash: " . password_hash($testPassword, PASSWORD_DEFAULT) . "\n";
        echo "\n💡 SOLUSI: Update password di database\n";
        echo "   Jalankan: UPDATE users SET password = '" . password_hash($testPassword, PASSWORD_DEFAULT) . "' WHERE username = 'admin';\n";
    }
} else {
    echo "❌ User tidak ditemukan: $testUsername\n";
}

echo "\n==========================================\n";
?>

