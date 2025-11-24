<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = isset($_GET['id']) ? "Edit Barang" : "Tambah Barang";
$barang = null;
$isEdit = false;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = "SELECT id, merk_kopi, harga, deskripsi, image_barang FROM barang WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $barang = $result->fetch_assoc();
        $isEdit = true;
    } else {
        header("Location: /views/admin/master_barang.php");
        exit;
    }
}

$additionalCSS = ['../assets/css/master_barang.css'];
$additionalJS = ['../assets/js/master_barang.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="form-container">
    <div class="form-card">
        <h3><?php echo $isEdit ? 'Edit Barang' : 'Tambah Barang Baru'; ?></h3>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                if ($_GET['error'] == 1) echo "Terjadi kesalahan. Silakan coba lagi.";
                elseif ($_GET['error'] == 2) echo "Error upload foto. Pastikan format JPG/PNG dan max 2MB.";
                ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="/controllers/admin/barang_controller.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'create'; ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?php echo $barang['id']; ?>">
                <input type="hidden" name="old_image_barang" value="<?php echo htmlspecialchars($barang['image_barang'] ?? ''); ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>Merk Kopi *</label>
                <input type="text" name="merk_kopi" value="<?php echo $isEdit ? htmlspecialchars($barang['merk_kopi']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label>Harga *</label>
                <input type="text" name="harga" id="harga" 
                       value="<?php echo $isEdit ? number_format($barang['harga'], 0, ',', '.') : ''; ?>" 
                       placeholder="Contoh: 15.000" required>
                <small>Format: X.XXX atau XX.XXX atau XXX.XXX (tanpa Rp)</small>
            </div>
            
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="3"><?php echo $isEdit ? htmlspecialchars($barang['deskripsi'] ?? '') : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Image Barang <?php echo $isEdit ? '(kosongkan jika tidak diubah)' : '*'; ?></label>
                <input type="file" name="image_barang" id="image_barang" accept="image/jpeg,image/png,image/gif" 
                       <?php echo $isEdit ? '' : 'required'; ?> onchange="previewFoto(this)">
                <small>Format: JPG, PNG, GIF (max 2MB)</small>
                <div id="foto-preview" class="foto-preview" style="display: none;">
                    <img id="preview-img" src="" alt="Preview">
                </div>
                <?php if ($isEdit && $barang['image_barang']): ?>
                    <div class="current-foto">
                        <p>Foto saat ini:</p>
                        <img src="/assets/images/menu/<?php echo htmlspecialchars($barang['image_barang']); ?>" alt="Current">
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-submit"><?php echo $isEdit ? 'Update' : 'Simpan'; ?></button>
                <a href="/views/admin/master_barang.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
