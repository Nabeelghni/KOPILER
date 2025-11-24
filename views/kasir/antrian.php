<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

$pageTitle = "Antrian Pesanan";

// Ambil daftar menu untuk antrian
$menus = [];
$menuStmt = $conn->prepare("SELECT id, nama_menu, harga, image_path FROM menu ORDER BY nama_menu");
$menuStmt->execute();
$menuResult = $menuStmt->get_result();
while ($row = $menuResult->fetch_assoc()) {
    $menus[] = $row;
}

$additionalCSS = ['../assets/css/antrian.css'];
$additionalJS = ['../assets/js/antrian.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="antrian-container">
    <div class="antrian-header">
        <div>
            <h1>Antrian Pesanan</h1>
            <p>Kelola pesanan sementara sebelum masuk ke transaksi. Data disimpan di browser Anda (localStorage). 
               <strong>Data akan masuk ke database setelah Anda klik "Proses ke Transaksi" dan submit form transaksi.</strong></p>
        </div>
        <button type="button" class="btn-clear-all" id="btn-clear-all">Hapus Semua</button>
    </div>

    <!-- Form Tambah Antrian -->
    <div class="antrian-form-card">
        <h3>Tambah ke Antrian</h3>
        <div class="menu-grid-antrian">
            <?php if (empty($menus)): ?>
                <div class="empty-state">
                    <div style="font-size: 48px; margin-bottom: 16px;">☕</div>
                    <h4>Belum ada menu</h4>
                    <p>Hubungi admin untuk menambahkan menu terlebih dahulu.</p>
                    <p style="font-size: 12px; color: #999; margin-top: 8px;">Menu akan muncul di sini setelah admin menambahkannya di modul Menu & Resep</p>
                </div>
            <?php else: ?>
                <?php foreach ($menus as $menu): 
                    $imageUrl = $menu['image_path'] ? '/assets/images/menu/' . $menu['image_path'] : '/assets/images/kopiler_logo.png';
                ?>
                    <button type="button"
                            class="menu-card-antrian"
                            data-id="<?php echo $menu['id']; ?>"
                            data-name="<?php echo htmlspecialchars($menu['nama_menu']); ?>"
                            data-price="<?php echo $menu['harga']; ?>"
                            data-image="<?php echo $imageUrl; ?>">
                        <div class="menu-card-image" style="background-image: url('<?php echo $imageUrl; ?>');"></div>
                        <div class="menu-details">
                            <h4><?php echo htmlspecialchars($menu['nama_menu']); ?></h4>
                            <p><?php echo formatRupiah($menu['harga']); ?></p>
                        </div>
                    </button>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Daftar Antrian -->
    <div class="antrian-list-card">
        <h3>Daftar Antrian (<span id="antrian-count">0</span>)</h3>
        <div id="antrian-list" class="antrian-list">
            <div class="empty-state">
                <div style="font-size: 48px; margin-bottom: 16px;">📋</div>
                <h4>Belum ada pesanan di antrian</h4>
                <p>Klik menu di atas untuk menambahkan pesanan ke antrian.</p>
                <p style="font-size: 12px; color: #999; margin-top: 8px;">Antrian membantu Anda mengelola pesanan sementara sebelum diproses ke transaksi</p>
            </div>
        </div>
    </div>
</div>

<script>
// Data menu untuk antrian
const menuData = <?php echo json_encode($menus); ?>;
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

