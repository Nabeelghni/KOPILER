<?php
// Konstanta Aplikasi

// Role
define('ROLE_ADMIN', 'admin');
define('ROLE_KASIR', 'kasir');

// Status Pembayaran
define('STATUS_SUDAH_BAYAR', 'sudah_bayar');
define('STATUS_BELUM_BAYAR', 'belum_bayar');

// Path
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$scriptPath = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
if ($scriptPath === '/') {
    $scriptPath = '';
}
define('BASE_URL', $protocol . '://' . $host . $scriptPath . '/');
define('UPLOAD_PATH', __DIR__ . '/../assets/images/menu/');
define('UPLOAD_URL', '/assets/images/menu/');

// Upload Settings
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);
?>
