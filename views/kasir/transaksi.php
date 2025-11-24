<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

$pageTitle = "Transaksi Kasir";

// Ambil daftar menu
$menus = [];
$menuStmt = $conn->prepare("SELECT id, nama_menu, harga, image_path FROM menu ORDER BY nama_menu");
$menuStmt->execute();
$menuResult = $menuStmt->get_result();
while ($row = $menuResult->fetch_assoc()) {
    $menus[] = $row;
}

// Ambil daftar pembuat (role kasir)
$makers = [];
$makerStmt = $conn->prepare("SELECT id, username FROM users WHERE role = 'kasir' ORDER BY username");
$makerStmt->execute();
$makerResult = $makerStmt->get_result();
while ($row = $makerResult->fetch_assoc()) {
    $makers[] = $row;
}
$defaultMaker = null;
if (isset($_SESSION['user_id'])) {
    foreach ($makers as $maker) {
        if ($maker['id'] == $_SESSION['user_id']) {
            $defaultMaker = $maker['id'];
            break;
        }
    }
}

// Ambil transaksi hari ini
$transactions = [];
$ids = [];
$trxStmt = $conn->prepare("SELECT t.*, u.username AS maker_name 
                           FROM transaksi t 
                           LEFT JOIN users u ON u.id = t.maker_id
                           WHERE DATE(t.tanggal) = CURDATE()
                           ORDER BY t.tanggal DESC");
$trxStmt->execute();
$trxResult = $trxStmt->get_result();
while ($row = $trxResult->fetch_assoc()) {
    $transactions[] = $row;
    $ids[] = (int)$row['id'];
}

// Ambil detail item untuk transaksi yang ditemukan
$itemsMap = [];
if (!empty($ids)) {
    $idList = implode(',', array_map('intval', $ids));
    $detailQuery = $conn->query("SELECT transaksi_id, menu_name, qty, harga_satuan, total 
                                 FROM transaksi_items 
                                 WHERE transaksi_id IN ($idList)
                                 ORDER BY id ASC");
    while ($detail = $detailQuery->fetch_assoc()) {
        $itemsMap[$detail['transaksi_id']][] = $detail;
    }
}

$additionalCSS = ['../assets/css/transaksi.css'];
$additionalJS = ['../assets/js/transaksi.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="transaksi-container">
    <!-- Menu Grid -->
    <div class="menu-card-wrapper">
        <div class="menu-card-header">
            <div>
                <h3>Pilih Menu</h3>
                <p>Klik menu untuk menambah ke keranjang. Harga mengikuti data admin.</p>
                <div class="help-text" style="margin-top: 8px;">💡 Tips: Klik menu untuk menambah, klik lagi untuk menambah jumlah</div>
            </div>
            <button type="button" class="btn-ghost" id="reset-selection" disabled title="Hapus semua item dari keranjang">Reset Pilihan</button>
        </div>
        <div class="menu-grid">
            <?php if (empty($menus)): ?>
                <div class="empty-state">
                    <div style="font-size: 48px; margin-bottom: 16px;">☕</div>
                    <h4>Belum ada menu</h4>
                    <p>Hubungi admin untuk menambahkan menu di modul Menu &amp; Resep.</p>
                    <p style="font-size: 12px; color: #999; margin-top: 8px;">Setelah admin menambahkan menu, menu akan muncul di sini secara otomatis</p>
                </div>
            <?php else: ?>
                <?php foreach ($menus as $menu): 
                    $imageUrl = $menu['image_path'] ? '/assets/images/menu/' . $menu['image_path'] : '/assets/images/kopiler_logo.png';
                ?>
                    <button type="button"
                            class="menu-card"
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

    <!-- Keranjang + Form -->
    <div class="transaksi-form-card">
        <h3>Keranjang &amp; Transaksi</h3>

        <div class="cart-board">
            <div id="cart-empty" class="cart-empty">Belum ada item dipilih.</div>
            <div id="cart-items" class="cart-items"></div>
            <div class="cart-summary">
                <div>
                    <span>Total Item</span>
                    <strong id="cart-count">0</strong>
                </div>
                <div>
                    <span>Total Harga</span>
                    <strong id="cart-total">Rp 0</strong>
                </div>
            </div>
        </div>

        <form id="form-transaksi" action="/controllers/kasir/transaksi_controller.php" method="POST">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="tanggal" value="<?php echo date('Y-m-d H:i:s'); ?>">
            <input type="hidden" name="cart_data" id="cart_data">
            <input type="hidden" name="pesanan" id="pesanan">

            <div class="form-group">
                <label>Costumer *</label>
                <input type="text" name="costumer" required placeholder="Nama costumer">
                <div class="help-text">Masukkan nama customer yang memesan</div>
            </div>

            <div class="form-group">
                <label>Ringkasan Pesanan</label>
                <div class="input-with-action">
                    <input type="text" id="pesanan_display" placeholder="Pilih menu terlebih dahulu" readonly>
                    <button type="button" class="ghost-btn" id="toggle-edit-pesanan" disabled>Izinkan Edit</button>
                </div>
            </div>

            <div class="form-group">
                <label>Pembuat Minuman * 
                    <span class="tooltip">
                        <span style="font-size: 14px; color: #666;">❓</span>
                        <span class="tooltip-text">Pilih kasir yang akan membuat minuman untuk pesanan ini</span>
                    </span>
                </label>
                <select name="maker_id" id="maker_id" required>
                    <option value="" disabled <?php echo $defaultMaker ? '' : 'selected'; ?>>Pilih pembuat</option>
                    <?php foreach ($makers as $maker): ?>
                        <option value="<?php echo $maker['id']; ?>" <?php echo ($defaultMaker === $maker['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($maker['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($makers)): ?>
                    <small class="text-warning">⚠️ Belum ada user role kasir. Tambahkan melalui modul Manajemen User.</small>
                <?php else: ?>
                    <div class="help-text">Pilih kasir yang bertanggung jawab membuat minuman</div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Status Pembayaran *</label>
                <select name="status" required>
                    <option value="sudah_bayar">Sudah Bayar</option>
                    <option value="belum_bayar" selected>Belum Bayar</option>
                </select>
            </div>

            <button type="submit" class="btn-submit" id="btn-submit" disabled>Proses Transaksi</button>
        </form>
    </div>

    <!-- Daftar Transaksi Hari Ini -->
    <div class="transaksi-list-card">
        <h3>Transaksi Hari Ini</h3>
        <div class="table-container">
            <table class="transaksi-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Costumer</th>
                        <th>Pesanan</th>
                        <th>Total Item</th>
                        <th>Total Harga</th>
                        <th>Pembuat</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="9" class="empty-row">Belum ada transaksi hari ini</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; ?>
                        <?php foreach ($transactions as $transaksi): 
                            $items = $itemsMap[$transaksi['id']] ?? null;
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($transaksi['costumer']); ?></td>
                                <td>
                                    <?php if (!empty($items)): ?>
                                        <div class="item-mini-list">
                                            <?php foreach ($items as $item): ?>
                                                <div class="mini-row">
                                                    <span class="mini-name"><?php echo htmlspecialchars($item['menu_name']); ?></span>
                                                    <span class="mini-meta"><?php echo $item['qty']; ?> x <?php echo formatRupiah($item['harga_satuan']); ?></span>
                                                    <span class="mini-total"><?php echo formatRupiah($item['total']); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="item-mini-list">
                                            <div class="mini-row">
                                                <span class="mini-name"><?php echo htmlspecialchars($transaksi['pesanan']); ?></span>
                                                <span class="mini-meta"><?php echo $transaksi['jumlah']; ?> item</span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $transaksi['jumlah']; ?></td>
                                <td><?php echo formatRupiah($transaksi['total']); ?></td>
                                <td><?php echo $transaksi['maker_name'] ? htmlspecialchars($transaksi['maker_name']) : '-'; ?></td>
                                <td>
                                    <select class="status-select" data-id="<?php echo $transaksi['id']; ?>" data-current="<?php echo $transaksi['status']; ?>">
                                        <option value="belum_bayar" <?php echo $transaksi['status'] === 'belum_bayar' ? 'selected' : ''; ?>>Belum Bayar</option>
                                        <option value="sudah_bayar" <?php echo $transaksi['status'] === 'sudah_bayar' ? 'selected' : ''; ?>>Sudah Bayar</option>
                                    </select>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($transaksi['tanggal'])); ?></td>
                                <td>
                                    <a href="/controllers/kasir/transaksi_controller.php?action=delete&id=<?php echo $transaksi['id']; ?>" class="btn-delete" onclick="return confirm('Hapus transaksi ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

