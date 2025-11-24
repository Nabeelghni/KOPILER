<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

$target = $_GET['target'] ?? '/views/auth/login.php';
$allowed = [
    '/views/admin/dashboard.php',
    '/views/kasir/transaksi.php',
    '/views/admin/user_management.php'
];
if (!in_array($target, $allowed, true)) {
    $target = '/';
}

$videoPath = '/assets/videos/login_intro.mp4';
$fallbackVideo = '/assets/videos/login_intro.mov';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kopiler Intro</title>
    <link rel="stylesheet" href="/assets/css/intro.css">
</head>
<body class="intro-body">
    <div class="intro-wrapper" data-target="<?php echo htmlspecialchars($target); ?>">
        <div class="intro-fader intro-fader-start" aria-hidden="true"></div>
        <video id="intro-video" class="intro-video" playsinline>
            <source src="<?php echo $videoPath; ?>" type="video/mp4">
            <source src="<?php echo $fallbackVideo; ?>" type="video/quicktime">
            Browser Anda tidak mendukung pemutaran video.
        </video>
        <div class="intro-fader intro-fader-end" aria-hidden="true"></div>
    </div>

    <script src="/assets/js/intro.js" defer></script>
</body>
</html>
