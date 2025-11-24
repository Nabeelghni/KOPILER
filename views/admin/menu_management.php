<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = "Menu & Resep";

$query = "SELECT m.id, m.nama_menu, m.harga, m.created_at, m.image_path,
                 r.langkah, r.coffee_gram, r.espresso_ml, r.milk_ml, r.sweetener_ml, r.cups_from_100g
          FROM menu m
          LEFT JOIN resep r ON r.menu_id = m.id
          ORDER BY m.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$menu_result = $stmt->get_result();

$additionalCSS = ['../assets/css/menu_management.css'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="menu-management-container">
    <div class="menu-header">
        <div>
            <h3>Daftar Menu &amp; Resep</h3>
            <p>Menu yang tersedia akan otomatis muncul pada halaman kasir.</p>
        </div>
        <a href="/views/admin/menu_form.php" class="btn-add">+ Tambah Menu &amp; Resep</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php
            if ($_GET['success'] == 1) echo "Menu baru berhasil ditambahkan!";
            elseif ($_GET['success'] == 2) echo "Menu berhasil diperbarui!";
            elseif ($_GET['success'] == 3) echo "Menu berhasil dihapus!";
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            Terjadi kesalahan. Silakan coba lagi.
        </div>
    <?php endif; ?>

    <div class="menu-list-card">
        <?php if ($menu_result->num_rows === 0): ?>
            <div class="empty-state">
                <p>Belum ada menu. <a href="/views/admin/menu_form.php">Tambah menu pertama</a></p>
            </div>
        <?php else: ?>
            <div class="menu-table-wrapper">
                <table class="menu-table">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th>Takaran (gram/ml)</th>
                            <th>Cups / 100g</th>
                            <th>Langkah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($menu = $menu_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="menu-info">
                                        <div class="menu-thumb" style="background-image: url('<?php echo $menu['image_path'] ? '/assets/images/menu/' . $menu['image_path'] : '/assets/images/kopiler_logo.png'; ?>');"></div>
                                        <div>
                                            <h4><?php echo htmlspecialchars($menu['nama_menu']); ?></h4>
                                            <span class="menu-date">Ditambahkan: <?php echo date('d M Y', strtotime($menu['created_at'])); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo formatRupiah($menu['harga']); ?></td>
                                <td>
                                    <div class="takaran-list">
                                        <span><strong>Coffee:</strong> <?php echo $menu['coffee_gram'] ?? '-'; ?> gr</span>
                                        <span><strong>Espresso:</strong> <?php echo $menu['espresso_ml'] ?? '-'; ?> ml</span>
                                        <span><strong>Milk:</strong> <?php echo $menu['milk_ml'] ?? '-'; ?> ml</span>
                                        <span><strong>Sweetener:</strong> <?php echo $menu['sweetener_ml'] ?? '-'; ?> ml</span>
                                    </div>
                                </td>
                                <td><?php echo $menu['cups_from_100g'] ?? '-'; ?></td>
                                <td>
                                    <?php if (!empty($menu['langkah'])): ?>
                                        <div class="langkah-box">
                                            <?php echo nl2br(htmlspecialchars($menu['langkah'])); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Belum ada langkah</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="/views/admin/menu_form.php?id=<?php echo $menu['id']; ?>" class="btn-edit">Edit</a>
                                    <a href="/controllers/admin/menu_controller.php?action=delete&id=<?php echo $menu['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Yakin hapus menu ini? Menu akan hilang dari halaman kasir.');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

