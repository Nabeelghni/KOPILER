<?php
// Export PDF untuk Riwayat Transaksi
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

// Filter (sama seperti di riwayat.php)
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

$itemsMap = [];
if (!empty($ids)) {
    $idList = implode(',', array_map('intval', $ids));
    $detailResult = $conn->query("SELECT transaksi_id, menu_name, qty, harga_satuan, total FROM transaksi_items WHERE transaksi_id IN ($idList) ORDER BY id ASC");
    while ($detail = $detailResult->fetch_assoc()) {
        $itemsMap[$detail['transaksi_id']][] = $detail;
    }
}

// Hitung total using prepared statement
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Transaksi - <?php echo $tanggal_dari . ' s/d ' . $tanggal_sampai; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #3b321b; padding-bottom: 10px; }
        .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        .summary-box { background: #f9f9f9; padding: 15px; border-left: 4px solid #d89b40; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th { background: #3b321b; color: white; padding: 8px; text-align: left; }
        td { padding: 6px 8px; border-bottom: 1px solid #ddd; }
        tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Riwayat Transaksi</h1>
        <p>Periode: <?php echo date('d/m/Y', strtotime($tanggal_dari)) . ' - ' . date('d/m/Y', strtotime($tanggal_sampai)); ?></p>
    </div>
    
    <div class="summary">
        <div class="summary-box">
            <h4>Total Transaksi</h4>
            <p><?php echo $summary['total_orders'] ?? 0; ?></p>
        </div>
        <div class="summary-box">
            <h4>Total Pemasukan</h4>
            <p><?php echo formatRupiah($summary['total_income'] ?? 0); ?></p>
        </div>
        <div class="summary-box">
            <h4>Total Semua</h4>
            <p><?php echo formatRupiah($summary['total_all'] ?? 0); ?></p>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Costumer</th>
                <th>Pesanan</th>
                <th>Jumlah</th>
                <th>Total</th>
                <th>Pembuat</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="8" style="text-align:center;padding:40px 10px;color:#999;">Tidak ada transaksi</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($transactions as $transaksi): 
                    $items = $itemsMap[$transaksi['id']] ?? null;
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($transaksi['tanggal'])); ?></td>
                    <td><?php echo htmlspecialchars($transaksi['costumer']); ?></td>
                    <td>
                        <?php if (!empty($items)): ?>
                            <?php foreach ($items as $item): ?>
                                <div><?php echo htmlspecialchars($item['menu_name']); ?> (<?php echo $item['qty']; ?>)</div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php echo htmlspecialchars($transaksi['pesanan']); ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $transaksi['jumlah']; ?></td>
                    <td><?php echo formatRupiah($transaksi['total']); ?></td>
                    <td><?php echo $transaksi['maker_name'] ? htmlspecialchars($transaksi['maker_name']) : '-'; ?></td>
                    <td><?php echo $transaksi['status'] === 'sudah_bayar' ? 'Sudah Bayar' : 'Belum Bayar'; ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
