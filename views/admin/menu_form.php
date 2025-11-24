<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$isEdit = false;
$menu = null;
$resep = null;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = "SELECT m.id, m.nama_menu, m.harga, r.langkah, r.coffee_gram, r.espresso_ml, r.milk_ml, r.sweetener_ml, r.cups_from_100g
              FROM menu m
              LEFT JOIN resep r ON r.menu_id = m.id
              WHERE m.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $menu = $result->fetch_assoc();
        $isEdit = true;
    } else {
        header("Location: /views/admin/menu_management.php");
        exit;
    }
}

$pageTitle = $isEdit ? "Edit Menu & Resep" : "Tambah Menu & Resep";
$additionalCSS = ['../assets/css/menu_management.css'];
$additionalJS = ['../assets/js/master_barang.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="menu-form-container">
    <div class="menu-form-card">
        <h3><?php echo $isEdit ? 'Edit Menu & Resep' : 'Tambah Menu & Resep Baru'; ?></h3>
        <p class="form-subtitle">
            Menu yang dibuat di sini akan muncul di halaman kasir dan bisa langsung diproses sebagai transaksi.
        </p>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                Terjadi kesalahan. Pastikan semua field wajib sudah diisi dengan benar.
            </div>
        <?php endif; ?>

        <form id="menu-form" method="POST" action="/controllers/admin/menu_controller.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'create'; ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?php echo $menu['id']; ?>">
                <input type="hidden" name="old_image_path" value="<?php echo htmlspecialchars($menu['image_path'] ?? ''); ?>">
            <?php endif; ?>
            <div class="form-section">
                <h4>Foto Menu</h4>
                <p class="section-hint">Foto ini akan tampil di kartu kasir. Gunakan rasio 1:1 agar proporsional.</p>
                <div class="form-group">
                    <label>Upload Foto <?php echo $isEdit ? '(opsional)' : '*'; ?></label>
                    <input type="file" name="menu_image" accept="image/jpeg,image/png,image/gif" <?php echo $isEdit ? '' : 'required'; ?>>
                    <small>Format yang didukung: JPG, PNG, GIF. Maks 2MB.</small>
                    <div class="foto-preview" style="display: <?php echo ($isEdit && !empty($menu['image_path'])) ? 'block' : 'none'; ?>;">
                        <img id="preview-img" src="<?php echo ($isEdit && !empty($menu['image_path'])) ? '/assets/images/menu/' . $menu['image_path'] : ''; ?>" alt="Preview">
                    </div>
                    <?php if ($isEdit && !empty($menu['image_path'])): ?>
                        <div class="current-foto">
                            <p>Foto saat ini:</p>
                            <img src="/assets/images/menu/<?php echo htmlspecialchars($menu['image_path']); ?>" alt="Menu Image">
                        </div>
                    <?php endif; ?>
                </div>
            </div>


            <div class="form-section">
                <h4>Informasi Menu</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Menu *</label>
                        <input type="text" name="nama_menu" value="<?php echo $isEdit ? htmlspecialchars($menu['nama_menu']) : ''; ?>" required placeholder="Contoh: Iced Caramel Latte">
                    </div>
                    <div class="form-group">
                        <label>Harga *</label>
                        <input type="text" name="harga" id="harga"
                               value="<?php echo $isEdit ? number_format($menu['harga'], 0, ',', '.') : ''; ?>"
                               placeholder="Contoh: 25.000" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h4>Resep & Takaran</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Coffee (gram)</label>
                        <input type="number" name="coffee_gram" value="<?php echo $isEdit ? ($menu['coffee_gram'] ?? '') : ''; ?>" min="0" placeholder="Contoh: 18">
                    </div>
                    <div class="form-group">
                        <label>Espresso (ml)</label>
                        <input type="number" name="espresso_ml" value="<?php echo $isEdit ? ($menu['espresso_ml'] ?? '') : ''; ?>" min="0" placeholder="Contoh: 30">
                    </div>
                    <div class="form-group">
                        <label>Milk (ml)</label>
                        <input type="number" name="milk_ml" value="<?php echo $isEdit ? ($menu['milk_ml'] ?? '') : ''; ?>" min="0" placeholder="Contoh: 120">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Sweetener (ml)</label>
                        <input type="number" name="sweetener_ml" value="<?php echo $isEdit ? ($menu['sweetener_ml'] ?? '') : ''; ?>" min="0" placeholder="Contoh: 10">
                    </div>
                    <div class="form-group">
                        <label>Cups dari 100g</label>
                        <input type="number" name="cups_from_100g" value="<?php echo $isEdit ? ($menu['cups_from_100g'] ?? '') : ''; ?>" min="0" placeholder="Contoh: 6">
                    </div>
                </div>

                <div class="form-group">
                    <label>Langkah Pembuatan</label>
                    <textarea name="langkah" rows="5" placeholder="Tuliskan langkah pembuatan atau catatan khusus."><?php echo $isEdit ? htmlspecialchars($menu['langkah'] ?? '') : ''; ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit"><?php echo $isEdit ? 'Simpan Perubahan' : 'Simpan Menu Baru'; ?></button>
                <a href="/views/admin/menu_management.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

