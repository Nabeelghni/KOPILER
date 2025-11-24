<?php
// Konfigurasi Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set session timeout (2 jam = 7200 detik)
$timeout = 7200;

// Cek apakah session sudah timeout (hanya jika user sudah login)
if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    // Session timeout, destroy session
    session_unset();
    session_destroy();
    header("Location: /views/auth/login.php?timeout=1");
    exit;
}

// Update last activity time (hanya jika user sudah login)
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}
?>

