<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /views/auth/login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    header("Location: /views/auth/login.php?error=1");
    exit;
}

// Prepared statement untuk mencegah SQL injection
$stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    // Debug: Cek apakah password adalah hash atau plain text
    $isHash = str_starts_with($user['password'], '$2y$') || str_starts_with($user['password'], '$2a$');
    
    // Verifikasi password
    $passwordValid = false;
    
    if ($isHash) {
        // Password sudah di-hash, gunakan password_verify
        $passwordValid = password_verify($password, $user['password']);
    } else {
        // Password masih plain text (untuk backward compatibility sementara)
        // Hanya untuk migration, sebaiknya update password ke hash
        $passwordValid = ($password === $user['password']);
        
        // Auto-update ke hash jika login berhasil dengan plain text
        if ($passwordValid) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateStmt->bind_param("si", $hashedPassword, $user['id']);
            $updateStmt->execute();
        }
    }
    
    if ($passwordValid) {
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['last_activity'] = time();
        
        // Redirect berdasarkan role dengan intro video
        $target = ($user['role'] === 'admin')
            ? '/views/admin/dashboard.php'
            : '/views/kasir/transaksi.php';

        $introUrl = '/views/intro/transition.php?target=' . urlencode($target);
        header("Location: " . $introUrl);
        exit;
    }
}

// Login gagal
header("Location: /views/auth/login.php?error=1");
exit;
?>
