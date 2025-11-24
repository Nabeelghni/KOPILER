<?php
// Export PDF menggunakan mPDF atau dompdf
// Untuk sementara, kita akan generate HTML yang bisa di-print atau convert ke PDF

require_once __DIR__ . '/../config/db.php';

// Fungsi untuk mendapatkan transaksi harian (dummy data untuk sementara)
function getDailyTransactions() {
    // TODO: Ganti dengan query database
    // $query = "SELECT * FROM transaksi WHERE DATE(created_at) = CURDATE()";
    // $result = mysqli_query($GLOBALS['conn'], $query);
    // return mysqli_fetch_all($result, MYSQLI_ASSOC);
    
    // Dummy data
    return [
        [
            "barang" => "Produk A",
            "jumlah" => 2,
            "total" => 50000,
            "pembuat" => "Nabeel",
            "status" => "Sudah Bayar"
        ],
        [
            "barang" => "Produk B",
            "jumlah" => 1,
            "total" => 30000,
            "pembuat" => "Fazira",
            "status" => "Belum Bayar"
        ],
        [
            "barang" => "Produk C",
            "jumlah" => 3,
            "total" => 75000,
            "pembuat" => "Raihan",
            "status" => "Sudah Bayar"
        ]
    ];
}

// Fungsi untuk menghitung ringkasan
function calculateSummary($transactions) {
    $totalIncome = 0;
    $totalOrders = count($transactions);
    $unpaidCount = 0;

    foreach ($transactions as $transaction) {
        if ($transaction['status'] === "Sudah Bayar") {
            $totalIncome += $transaction['total'];
        }
        if ($transaction['status'] === "Belum Bayar") {
            $unpaidCount++;
        }
    }

    return [
        'totalIncome' => $totalIncome,
        'totalOrders' => $totalOrders,
        'unpaidCount' => $unpaidCount
    ];
}

// Format rupiah
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Format tanggal Indonesia
function formatDateIndonesia() {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    
    $tanggal = date('w');
    $hari_ini = $hari[$tanggal];
    $tanggal_angka = date('d');
    $bulan_ini = $bulan[date('n') - 1];
    $tahun = date('Y');
    
    return "$hari_ini, $tanggal_angka $bulan_ini $tahun";
}

// Ambil data
$transactions = getDailyTransactions();
$summary = calculateSummary($transactions);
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
            <p><?php echo formatRupiah($summary['totalIncome']); ?></p>
        </div>
        <div class="summary-box">
            <h3>Total Pesanan</h3>
            <p><?php echo $summary['totalOrders']; ?></p>
        </div>
        <div class="summary-box">
            <h3>Belum Bayar</h3>
            <p><?php echo $summary['unpaidCount']; ?></p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Total</th>
                <th>Pembuat</th>
                <th>Status Bayar</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: #999;">
                        Tidak ada transaksi hari ini
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $index => $transaction): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($transaction['barang']); ?></td>
                        <td><?php echo $transaction['jumlah']; ?></td>
                        <td><?php echo formatRupiah($transaction['total']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['pembuat']); ?></td>
                        <td>
                            <?php 
                            $statusClass = ($transaction['status'] === 'Sudah Bayar') ? 'status-paid' : 'status-unpaid';
                            ?>
                            <span class="<?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($transaction['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <script>
        // Auto print atau download sebagai PDF
        window.onload = function() {
            // Jika menggunakan library PDF, bisa langsung download
            // Untuk sementara, user bisa print manual atau install library PDF
            // window.print();
        };
    </script>
</body>
</html>

