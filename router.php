<?php
// Router untuk PHP Built-in Server
// File ini digunakan saat menjalankan: php -S localhost:8000 router.php

$requestUri = $_SERVER['REQUEST_URI'];
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Remove query string
$requestPath = strtok($requestPath, '?');

// Normalize path
$requestPath = str_replace('\\', '/', $requestPath);
$requestPath = '/' . ltrim($requestPath, '/');

// Root redirect ke login
if ($requestPath === '/' || $requestPath === '/index.php' || empty($requestPath)) {
    header("Location: /views/auth/login.php");
    exit;
}

// Get full file path
$filePath = __DIR__ . $requestPath;

// Normalize file path
$filePath = str_replace('\\', '/', $filePath);

// Security: Prevent directory traversal
$rootPath = str_replace('\\', '/', realpath(__DIR__));

// Check if file exists
if (file_exists($filePath)) {
    // If it's a directory, check for index.php
    if (is_dir($filePath)) {
        $indexFile = $filePath . '/index.php';
        if (file_exists($indexFile)) {
            chdir(dirname($indexFile));
            require $indexFile;
            return true;
        }
        // Directory without index.php - return 403
        http_response_code(403);
        die("Directory listing not allowed");
    }
    
    // Security check: ensure file is within root directory
    $realFilePath = realpath($filePath);
    if ($realFilePath === false || strpos(str_replace('\\', '/', $realFilePath), $rootPath) !== 0) {
        http_response_code(403);
        die("Access denied");
    }
    
    // For all existing files (PHP, CSS, JS, images, etc.), let PHP built-in server handle them
    // This ensures proper execution of PHP files and serving of static assets
    return false;
}

// 404 - File not found
http_response_code(404);
?>
<!DOCTYPE html>
<html>
<head>
    <title>404 - Not Found</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
            background: #f5f5f5;
        }
        .error-box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            margin: 0 auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #d89b40; }
        a {
            color: #3b321b;
            text-decoration: none;
            padding: 10px 20px;
            background: #d89b40;
            color: white;
            border-radius: 5px;
            display: inline-block;
            margin-top: 20px;
        }
        a:hover { background: #c58935; }
    </style>
</head>
<body>
    <div class="error-box">
        <h1>404 - File Not Found</h1>
        <p>The requested resource was not found on this server.</p>
        <a href="/views/auth/login.php">Go to Login Page</a>
    </div>
</body>
</html>
<?php
return true;
?>
