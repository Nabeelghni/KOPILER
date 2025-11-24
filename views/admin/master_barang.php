<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = "Master Barang";

// Ambil semua barang using prepared statement
$query = "SELECT id, merk_kopi, harga, deskripsi, image_barang FROM barang ORDER BY merk_kopi";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Error preparing query: " . $conn->error);
}
$stmt->execute();
$barang_result = $stmt->get_result();

$additionalCSS = ['../assets/css/master_barang.css'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="master-barang-container">
    <div class="page-header">
        <h3>Daftar Barang</h3>
        <a href="/views/admin/barang_form.php" class="btn-add">+ Tambah Barang</a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php
            if ($_GET['success'] == 1) echo "Barang berhasil ditambahkan!";
            elseif ($_GET['success'] == 2) echo "Barang berhasil diupdate!";
            elseif ($_GET['success'] == 3) echo "Barang berhasil dihapus!";
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            Terjadi kesalahan. Silakan coba lagi.
        </div>
    <?php endif; ?>
    
    <div class="barang-grid">
        <?php while ($barang = $barang_result->fetch_assoc()): ?>
            <div class="barang-card">
                <div class="barang-image">
                    <?php if ($barang['image_barang']): ?>
                        <img src="/assets/images/menu/<?php echo htmlspecialchars($barang['image_barang']); ?>" 
                             alt="<?php echo htmlspecialchars($barang['merk_kopi']); ?>">
                    <?php else: ?>
                        <img src="/assets/images/kopiler_logo.png" alt="No Image">
                    <?php endif; ?>
                </div>
                <div class="barang-info">
                    <h4><?php echo htmlspecialchars($barang['merk_kopi']); ?></h4>
                    <p class="barang-harga"><?php echo formatRupiah($barang['harga']); ?></p>
                    <?php if ($barang['deskripsi']): ?>
                        <p class="barang-deskripsi"><?php echo htmlspecialchars($barang['deskripsi']); ?></p>
                    <?php endif; ?>
                    <div class="barang-actions">
                        <a href="/views/admin/barang_form.php?id=<?php echo $barang['id']; ?>" class="btn-edit">Edit</a>
                        <a href="/controllers/admin/barang_controller.php?action=delete&id=<?php echo $barang['id']; ?>" 
                           class="btn-delete" onclick="return confirm('Yakin hapus barang ini?')">Hapus</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        
        <?php if ($barang_result->num_rows === 0): ?>
            <div class="empty-state">
                <p>Belum ada barang. <a href="/views/admin/barang_form.php">Tambah barang pertama</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
