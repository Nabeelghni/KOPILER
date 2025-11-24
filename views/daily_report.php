<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Harian - Kopiler</title>
    <link rel="stylesheet" href="../assets/css/daily_report.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>Laporan Harian — <span id="today-date"></span></h1>
            <div class="action-buttons">
                <button onclick="printReport()" class="btn btn-print">
                    <span>🖨️</span> Cetak Laporan
                </button>
                <button onclick="exportPDF()" class="btn btn-export">
                    <span>📄</span> Export PDF
                </button>
            </div>
        </div>

        <!-- Summary Boxes -->
        <div class="summary-container">
            <div class="summary-box box-income">
                <div class="summary-icon">💰</div>
                <div class="summary-content">
                    <h3>Total Pemasukan</h3>
                    <p class="summary-value" id="total-income">Rp 0</p>
                </div>
            </div>
            <div class="summary-box box-orders">
                <div class="summary-icon">📦</div>
                <div class="summary-content">
                    <h3>Total Pesanan</h3>
                    <p class="summary-value" id="total-orders">0</p>
                </div>
            </div>
            <div class="summary-box box-unpaid">
                <div class="summary-icon">⚠️</div>
                <div class="summary-content">
                    <h3>Belum Bayar</h3>
                    <p class="summary-value" id="unpaid-count">0</p>
                </div>
            </div>
        </div>

        <!-- Transaction Table -->
        <div class="table-container">
            <table class="transaction-table">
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
                <tbody id="transaction-tbody">
                    <!-- Data akan diisi oleh JavaScript -->
                </tbody>
            </table>
        </div>
    </div>

    <script src="../assets/js/daily_report.js"></script>
</body>
</html>

