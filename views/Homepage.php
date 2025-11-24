<?php
// Redirect ke dashboard berdasarkan role
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    header("Location: /views/auth/login.php");
    exit;
}

// Redirect berdasarkan role
if (isAdmin()) {
    header("Location: /views/admin/dashboard.php");
} else {
    header("Location: /views/kasir/transaksi.php");
}
exit;
?>
