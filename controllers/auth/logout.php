<?php
require_once __DIR__ . '/../../config/session.php';

// Destroy session
session_unset();
session_destroy();

// Redirect ke login
header("Location: /views/auth/login.php");
exit;
?>

