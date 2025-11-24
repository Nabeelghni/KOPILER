<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$basePath = getBasePath();
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h1>KOPILER</h1>
    </div>
    <nav class="sidebar-nav">
        <?php if (isAdmin()): ?>
            <!-- Menu Admin -->
            <a href="/views/admin/dashboard.php" class="nav-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                <span>📊</span> Dashboard
            </a>
            <a href="/views/admin/user_management.php" class="nav-item <?php echo $currentPage === 'user_management.php' ? 'active' : ''; ?>">
                <span>👥</span> Manajemen User
            </a>
            <a href="/views/admin/master_barang.php" class="nav-item <?php echo $currentPage === 'master_barang.php' ? 'active' : ''; ?>">
                <span>☕</span> Master Barang
            </a>
            <a href="/views/admin/menu_management.php" class="nav-item <?php echo $currentPage === 'menu_management.php' ? 'active' : ''; ?>">
                <span>🍽️</span> Menu &amp; Resep
            </a>
            <a href="/views/reports/daily_report.php" class="nav-item <?php echo $currentPage === 'daily_report.php' ? 'active' : ''; ?>">
                <span>📈</span> Laporan Harian
            </a>
            <a href="/views/reports/laporan_lanjutan.php" class="nav-item <?php echo $currentPage === 'laporan_lanjutan.php' ? 'active' : ''; ?>">
                <span>📊</span> Laporan Lanjutan
            </a>
            <a href="/views/reports/riwayat.php" class="nav-item <?php echo $currentPage === 'riwayat.php' ? 'active' : ''; ?>">
                <span>📋</span> Riwayat Transaksi
            </a>
        <?php else: ?>
            <!-- Menu Kasir -->
            <a href="/views/kasir/transaksi.php" class="nav-item <?php echo $currentPage === 'transaksi.php' ? 'active' : ''; ?>">
                <span>💰</span> Transaksi
            </a>
            <a href="/views/kasir/antrian.php" class="nav-item <?php echo $currentPage === 'antrian.php' ? 'active' : ''; ?>">
                <span>📋</span> Antrian
            </a>
            <a href="/views/reports/daily_report.php" class="nav-item <?php echo $currentPage === 'daily_report.php' ? 'active' : ''; ?>">
                <span>📈</span> Laporan Harian
            </a>
        <?php endif; ?>
    </nav>
</aside>

