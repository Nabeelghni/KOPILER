<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = "Dashboard Admin";

// Query statistik using prepared statement
$stats = [];

// Total User
$query = "SELECT COUNT(*) as total FROM users";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$stats['total_user'] = $result->fetch_assoc()['total'];

// Total Barang
$query = "SELECT COUNT(*) as total FROM barang";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$stats['total_barang'] = $result->fetch_assoc()['total'];

// Pemasukan Hari Ini
$query = "SELECT SUM(total) as total FROM transaksi WHERE DATE(tanggal) = CURDATE() AND status = 'sudah_bayar'";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$stats['pemasukan_hari_ini'] = $result->fetch_assoc()['total'] ?? 0;

// Total Transaksi Hari Ini
$query = "SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal) = CURDATE()";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$stats['transaksi_hari_ini'] = $result->fetch_assoc()['total'];

// Transaksi Belum Bayar
$query = "SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal) = CURDATE() AND status = 'belum_bayar'";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$stats['belum_bayar'] = $result->fetch_assoc()['total'];

$additionalCSS = ['../assets/css/admin.css'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-container">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3>Total User</h3>
                <p class="stat-value"><?php echo $stats['total_user']; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">☕</div>
            <div class="stat-content">
                <h3>Total Barang</h3>
                <p class="stat-value"><?php echo $stats['total_barang']; ?></p>
            </div>
        </div>
        
        <div class="stat-card highlight">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3>Pemasukan Hari Ini</h3>
                <p class="stat-value"><?php echo formatRupiah($stats['pemasukan_hari_ini']); ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-content">
                <h3>Transaksi Hari Ini</h3>
                <p class="stat-value"><?php echo $stats['transaksi_hari_ini']; ?></p>
            </div>
        </div>
        
        <div class="stat-card warning">
            <div class="stat-icon">⚠️</div>
            <div class="stat-content">
                <h3>Belum Bayar</h3>
                <p class="stat-value"><?php echo $stats['belum_bayar']; ?></p>
            </div>
        </div>
    </div>
    
    <div class="quick-actions">
        <h3>Quick Actions</h3>
        <div class="action-buttons">
            <a href="/views/admin/user_management.php" class="btn-action">👥 Kelola User</a>
            <a href="/views/admin/master_barang.php" class="btn-action">☕ Kelola Barang</a>
            <a href="/views/admin/menu_management.php" class="btn-action">🍽️ Menu & Resep</a>
            <a href="/views/reports/daily_report.php" class="btn-action">📈 Laporan Harian</a>
            <a href="/views/reports/riwayat.php" class="btn-action">📋 Riwayat</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
