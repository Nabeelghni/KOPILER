<?php
require_once __DIR__ . '/../../config/session.php';

// Jika sudah login, redirect berdasarkan role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: /views/admin/dashboard.php");
    } else {
        header("Location: /views/kasir/transaksi.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Kopiler</title>
    <link rel="stylesheet" href="/assets/css/login.css">
</head>
<body>

<div class="container">

    <!-- KIRI -->
    <div class="left">
        <img src="/assets/images/kopiler_logo.png" alt="coffee">
    </div>

    <!-- KANAN -->
    <div class="right">

    <?php
    // Tampilkan error hanya jika login gagal
    if (isset($_GET['error']) && $_GET['error'] == 1) {
        echo '<div class="error">Login gagal! Username atau password salah.</div>';
    }
    if (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
        echo '<div class="error">Session telah berakhir. Silakan login kembali.</div>';
    }
    ?>

        <div class="brand-pill">Kopiler Premium Workspace</div>
        <h1>Selamat datang!<br><span>Siap mulai shift?</span></h1>
        <p class="sub">Monitoring menu, transaksi, dan resep kini lebih elegan.</p>

        <div class="insight-grid">
            <div class="insight-card">
                <h4>☕ Auto Sinkron</h4>
                <p>Menu baru langsung tersedia untuk kasir tanpa refresh manual.</p>
            </div>
            <div class="insight-card">
                <h4>🧾 Smart Report</h4>
                <p>Statistik harian tersaji real-time di dashboard admin.</p>
            </div>
        </div>

        <!-- Arahkan ke backend baru: proses_login.php -->
        <form action="/controllers/auth/proses_login.php" method="POST">
            <input type="text" name="username" placeholder="Username" required autofocus>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>

        <p style="color: white; font-size: 12px; margin-top: 20px; text-align: center;">
            Default: admin/password atau kasir/password
        </p>

    </div>

</div>

<!-- Live Reload - Hanya aktif di development (localhost) -->
<script>
// Simple Auto-Reload
(function() {
    if (window.location.hostname !== 'localhost' && 
        window.location.hostname !== '127.0.0.1' && 
        window.location.port !== '8000') {
        return;
    }
    
    setInterval(function() {
        fetch(window.location.href + '?__lr=' + Date.now(), {cache: 'no-store'})
            .then(() => {
                const docMod = new Date(document.lastModified).getTime();
                const now = Date.now();
                if (now - docMod < 5000 && now - docMod > 1000) {
                    console.log('[Live Reload] 🔄 Reloading...');
                    setTimeout(() => location.reload(true), 300);
                }
            })
            .catch(() => {});
    }, 2000);
    
    console.log('[Live Reload] ✅ Active');
})();
</script>
</body>
</html>

