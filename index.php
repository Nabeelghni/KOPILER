<?php
// Router untuk PHP Built-in Server
// Redirect ke halaman login

// Jika request ke file yang ada, serve file tersebut
if (file_exists(__DIR__ . $_SERVER['REQUEST_URI']) && !is_dir(__DIR__ . $_SERVER['REQUEST_URI'])) {
    return false; // Serve file as-is
}

// Redirect root ke login
if ($_SERVER['REQUEST_URI'] === '/' || $_SERVER['REQUEST_URI'] === '/index.php') {
    header("Location: views/auth/login.php");
    exit;
}

// Jika tidak ditemukan, return 404
http_response_code(404);
echo "404 - File not found";
?>
