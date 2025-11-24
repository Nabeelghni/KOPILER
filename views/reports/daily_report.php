<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

$pageTitle = "Laporan Harian";

// Detail transaksi hari ini (header + item)
$detailQuery = "SELECT 
                    t.id,
                    t.costumer,
                    t.pesanan,
                    t.jumlah,
                    t.harga_satuan,
                    t.total,
                    t.status,
                    t.tanggal,
                    u.username AS maker_name,
                    ti.menu_name,
                    ti.qty,
                    ti.harga_satuan AS item_price,
                    ti.total AS item_total
                FROM transaksi t
                LEFT JOIN transaksi_items ti ON ti.transaksi_id = t.id
                LEFT JOIN users u ON u.id = t.maker_id
                WHERE DATE(t.tanggal) = CURDATE()
                ORDER BY t.tanggal DESC, ti.id ASC";
$stmt = $conn->prepare($detailQuery);
$stmt->execute();
$detail_result = $stmt->get_result();
$reportRows = [];
while ($row = $detail_result->fetch_assoc()) {
    if (!empty($row['menu_name'])) {
        $reportRows[] = [
            'costumer'   => $row['costumer'],
            'menu_name'  => $row['menu_name'],
            'qty'        => $row['qty'],
            'total'      => $row['item_total'],
            'status'     => $row['status'],
            'maker_name' => $row['maker_name'],
            'tanggal'    => $row['tanggal']
        ];
    } else {
        $reportRows[] = [
            'costumer'   => $row['costumer'],
            'menu_name'  => $row['pesanan'],
            'qty'        => $row['jumlah'],
            'total'      => $row['total'],
            'status'     => $row['status'],
            'maker_name' => $row['maker_name'],
            'tanggal'    => $row['tanggal']
        ];
    }
}

// Hitung ringkasan using prepared statement
$query = "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'sudah_bayar' THEN total ELSE 0 END) as total_income,
            SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END) as unpaid_count
          FROM transaksi 
          WHERE DATE(tanggal) = CURDATE()";
$stmt = $conn->prepare($query);
$stmt->execute();
$summary_result = $stmt->get_result();
$summary = $summary_result->fetch_assoc();

$additionalCSS = ['../assets/css/daily_report.css'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="daily-report-container">
    <div class="report-header">
        <h1>Laporan Harian — <span><?php echo formatDateIndonesia(); ?></span></h1>
        <div class="action-buttons">
            <button onclick="printReport()" class="btn btn-print">
                <span>🖨️</span> Cetak Laporan
            </button>
            <a href="/controllers/reports/export_pdf.php" class="btn btn-export" target="_blank">
                <span>📄</span> Export PDF
            </a>
        </div>
    </div>

    <!-- Summary Boxes -->
    <div class="summary-container">
        <div class="summary-box box-income">
            <div class="summary-icon">💰</div>
            <div class="summary-content">
                <h3>Total Pemasukan</h3>
                <p class="summary-value"><?php echo formatRupiah($summary['total_income'] ?? 0); ?></p>
            </div>
        </div>
        <div class="summary-box box-orders">
            <div class="summary-icon">📦</div>
            <div class="summary-content">
                <h3>Total Pesanan</h3>
                <p class="summary-value"><?php echo $summary['total_orders'] ?? 0; ?></p>
            </div>
        </div>
        <div class="summary-box box-unpaid">
            <div class="summary-icon">⚠️</div>
            <div class="summary-content">
                <h3>Belum Bayar</h3>
                <p class="summary-value"><?php echo $summary['unpaid_count'] ?? 0; ?></p>
            </div>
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
                    <th>Total</th>
                    <th>Pembuat</th>
                    <th>Status Bayar</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reportRows)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px; color: #999;">
                            Tidak ada transaksi hari ini
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; ?>
                    <?php foreach ($reportRows as $row): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($row['costumer']); ?></td>
                            <td><?php echo htmlspecialchars($row['menu_name']); ?></td>
                            <td><?php echo (int)$row['qty']; ?></td>
                            <td><?php echo formatRupiah($row['total']); ?></td>
                            <td><?php echo $row['maker_name'] ? htmlspecialchars($row['maker_name']) : '-'; ?></td>
                            <td>
                                <span class="status-badge <?php echo $row['status'] === 'sudah_bayar' ? 'status-paid' : 'status-unpaid'; ?>">
                                    <?php echo $row['status'] === 'sudah_bayar' ? 'Sudah Bayar' : 'Belum Bayar'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function printReport() {
    window.print();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
