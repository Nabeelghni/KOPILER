<?php
// Export PDF untuk Daily Report
// Note: Untuk menggunakan DOMPDF, install via Composer: composer require dompdf/dompdf
// Atau download dari: https://github.com/dompdf/dompdf

require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

// Detail transaksi hari ini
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

$tanggal = formatDateIndonesia();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Harian - <?php echo date('Y-m-d'); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            padding: 40px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #3b321b;
            padding-bottom: 20px;
        }
        .header h1 {
            font-size: 24px;
            color: #3b321b;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
            font-size: 14px;
        }
        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-box {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #d89b40;
        }
        .summary-box h3 {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .summary-box p {
            font-size: 20px;
            font-weight: bold;
            color: #3b321b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #3b321b;
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
        }
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 12px;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .status-paid {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-unpaid {
            background: #ffebee;
            color: #c62828;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        @media print {
            body {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Harian - Kopiler</h1>
        <p><?php echo $tanggal; ?></p>
    </div>

    <div class="summary">
        <div class="summary-box">
            <h3>Total Pemasukan</h3>
            <p><?php echo formatRupiah($summary['total_income'] ?? 0); ?></p>
        </div>
        <div class="summary-box">
            <h3>Total Pesanan</h3>
            <p><?php echo $summary['total_orders'] ?? 0; ?></p>
        </div>
        <div class="summary-box">
            <h3>Belum Bayar</h3>
            <p><?php echo $summary['unpaid_count'] ?? 0; ?></p>
        </div>
    </div>

    <table>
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
                            <?php 
                            $statusClass = ($row['status'] === 'sudah_bayar') ? 'status-paid' : 'status-unpaid';
                            $statusText = ($row['status'] === 'sudah_bayar') ? 'Sudah Bayar' : 'Belum Bayar';
                            ?>
                            <span class="<?php echo $statusClass; ?>">
                                <?php echo $statusText; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
