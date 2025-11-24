<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = "Riwayat Transaksi";

// Filter
$tanggal_dari = $_GET['tanggal_dari'] ?? date('Y-m-d', strtotime('-7 days'));
$tanggal_sampai = $_GET['tanggal_sampai'] ?? date('Y-m-d');
$status = $_GET['status'] ?? '';
$maker_filter = $_GET['maker_id'] ?? '';

// Build query using prepared statement
$where = ["DATE(t.tanggal) BETWEEN ? AND ?"];
$params = [$tanggal_dari, $tanggal_sampai];
$types = "ss";

if (!empty($status)) {
    $where[] = "t.status = ?";
    $params[] = $status;
    $types .= "s";
}

$makerOptions = [];
$makerStmt = $conn->prepare("SELECT id, username FROM users WHERE role = 'kasir' ORDER BY username");
$makerStmt->execute();
$makerRes = $makerStmt->get_result();
while ($row = $makerRes->fetch_assoc()) {
    $makerOptions[] = $row;
}

if (!empty($maker_filter)) {
    $where[] = "t.maker_id = ?";
    $params[] = intval($maker_filter);
    $types .= "i";
}

$whereClause = implode(" AND ", $where);

// Header transaksi
$query = "SELECT t.*, u.username AS maker_name 
          FROM transaksi t 
          LEFT JOIN users u ON u.id = t.maker_id
          WHERE $whereClause
          ORDER BY t.tanggal DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transaksi_result = $stmt->get_result();
$transactions = [];
$ids = [];
while ($row = $transaksi_result->fetch_assoc()) {
    $transactions[] = $row;
    $ids[] = (int)$row['id'];
}

// Detail item
$itemsMap = [];
if (!empty($ids)) {
    $idList = implode(',', array_map('intval', $ids));
    $detailResult = $conn->query("SELECT transaksi_id, menu_name, qty, harga_satuan, total FROM transaksi_items WHERE transaksi_id IN ($idList) ORDER BY id ASC");
    while ($detail = $detailResult->fetch_assoc()) {
        $itemsMap[$detail['transaksi_id']][] = $detail;
    }
}

// Summary angka
$query = "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN t.status = 'sudah_bayar' THEN t.total ELSE 0 END) as total_income,
            SUM(t.total) as total_all
          FROM transaksi t
          WHERE $whereClause";
$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$summary_result = $stmt->get_result();
$summary = $summary_result->fetch_assoc();

$additionalCSS = ['../assets/css/riwayat.css'];
$additionalJS = ['../assets/js/riwayat.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="riwayat-container">
    <div class="filter-card">
        <h3>Filter Transaksi</h3>
        <form method="GET" action="">
            <div class="filter-row">
                <div class="form-group">
                    <label>Tanggal Dari</label>
                    <input type="date" name="tanggal_dari" value="<?php echo htmlspecialchars($tanggal_dari); ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Sampai</label>
                    <input type="date" name="tanggal_sampai" value="<?php echo htmlspecialchars($tanggal_sampai); ?>" required>
                </div>
                <div class="form-group">
                    <label>Status Bayar</label>
                    <select name="status">
                        <option value="">Semua</option>
                        <option value="sudah_bayar" <?php echo $status === 'sudah_bayar' ? 'selected' : ''; ?>>Sudah Bayar</option>
                        <option value="belum_bayar" <?php echo $status === 'belum_bayar' ? 'selected' : ''; ?>>Belum Bayar</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Pembuat</label>
                    <select name="maker_id">
                        <option value="">Semua</option>
                        <?php foreach ($makerOptions as $maker): ?>
                            <option value="<?php echo $maker['id']; ?>" <?php echo ($maker_filter == $maker['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($maker['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-filter">Filter</button>
                    <a href="/views/reports/riwayat.php" class="btn-reset">Reset</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Summary Boxes -->
    <div class="summary-boxes">
        <div class="summary-box">
            <h4>Total Pesanan</h4>
            <p><?php echo $summary['total_orders'] ?? 0; ?></p>
        </div>
        <div class="summary-box highlight">
            <h4>Total Pemasukan</h4>
            <p><?php echo formatRupiah($summary['total_income'] ?? 0); ?></p>
        </div>
        <div class="summary-box">
            <h4>Total Semua</h4>
            <p><?php echo formatRupiah($summary['total_all'] ?? 0); ?></p>
        </div>
    </div>
    
    <!-- Transaction Table -->
    <div class="table-container">
        <table class="transaction-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Costumer</th>
                    <th>Pesanan</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th>Total</th>
                        <th>Pembuat</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #999;">
                                Tidak ada transaksi ditemukan
                            </td>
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
                                            <span class="mini-total"><?php echo formatRupiah($transaksi['total']); ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $transaksi['jumlah']; ?></td>
                            <td><?php echo formatRupiah($transaksi['harga_satuan']); ?></td>
                            <td><?php echo formatRupiah($transaksi['total']); ?></td>
                            <td><?php echo $transaksi['maker_name'] ? htmlspecialchars($transaksi['maker_name']) : '-'; ?></td>
                            <td>
                                <span class="status-badge <?php echo $transaksi['status'] === 'sudah_bayar' ? 'paid' : 'unpaid'; ?>">
                                    <?php echo $transaksi['status'] === 'sudah_bayar' ? 'Sudah Bayar' : 'Belum Bayar'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($transaksi['tanggal'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
        </table>
    </div>
    
    <div class="export-buttons">
        <a href="/controllers/reports/export_riwayat_pdf.php?tanggal_dari=<?php echo urlencode($tanggal_dari); ?>&tanggal_sampai=<?php echo urlencode($tanggal_sampai); ?>&status=<?php echo urlencode($status); ?>" 
           class="btn-export" target="_blank">Export PDF</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
