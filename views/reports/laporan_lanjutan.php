<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = "Laporan Lanjutan";

// Filter periode
$periode = $_GET['periode'] ?? 'bulanan'; // bulanan atau tahunan
$tahun = $_GET['tahun'] ?? date('Y');
$bulan = $_GET['bulan'] ?? date('m');

// Query data berdasarkan periode
$chartData = [];
$menuTerlaris = [];
$analisisTren = [];

if ($periode === 'bulanan') {
    // Data bulanan
    $query = "SELECT 
                DATE_FORMAT(tanggal, '%Y-%m') as periode,
                COUNT(*) as jumlah_transaksi,
                SUM(CASE WHEN status = 'sudah_bayar' THEN total ELSE 0 END) as total_pemasukan,
                SUM(CASE WHEN status = 'belum_bayar' THEN total ELSE 0 END) as total_belum_bayar
              FROM transaksi 
              WHERE YEAR(tanggal) = ?
              GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
              ORDER BY periode ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $chartData[] = [
            'periode' => date('M Y', strtotime($row['periode'] . '-01')),
            'transaksi' => (int)$row['jumlah_transaksi'],
            'pemasukan' => (float)$row['total_pemasukan'],
            'belum_bayar' => (float)$row['total_belum_bayar']
        ];
    }
    
    // Menu terlaris bulan ini
    $queryMenu = "SELECT 
                    ti.menu_name,
                    SUM(ti.qty) as total_terjual,
                    SUM(ti.total) as total_pendapatan
                  FROM transaksi_items ti
                  INNER JOIN transaksi t ON t.id = ti.transaksi_id
                  WHERE YEAR(t.tanggal) = ? AND MONTH(t.tanggal) = ?
                  GROUP BY ti.menu_name
                  ORDER BY total_terjual DESC
                  LIMIT 10";
    $stmtMenu = $conn->prepare($queryMenu);
    $bulanInt = (int)$bulan;
    $tahunInt = (int)$tahun;
    $stmtMenu->bind_param("ii", $tahunInt, $bulanInt);
    $stmtMenu->execute();
    $resultMenu = $stmtMenu->get_result();
    
    while ($row = $resultMenu->fetch_assoc()) {
        $menuTerlaris[] = $row;
    }
    
    // Analisis tren (perbandingan bulan ini vs bulan lalu)
    $queryTren = "SELECT 
                    COUNT(*) as jumlah_transaksi,
                    SUM(CASE WHEN status = 'sudah_bayar' THEN total ELSE 0 END) as total_pemasukan
                  FROM transaksi 
                  WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?";
    $stmtTren = $conn->prepare($queryTren);
    $bulanInt = (int)$bulan;
    $tahunInt = (int)$tahun;
    $stmtTren->bind_param("ii", $tahunInt, $bulanInt);
    $stmtTren->execute();
    $bulanIni = $stmtTren->get_result()->fetch_assoc();
    
    $bulanLalu = $bulanInt - 1;
    $tahunLalu = $tahunInt;
    if ($bulanLalu < 1) {
        $bulanLalu = 12;
        $tahunLalu = $tahunInt - 1;
    }
    
    $stmtTren->bind_param("ii", $tahunLalu, $bulanLalu);
    $stmtTren->execute();
    $dataBulanLalu = $stmtTren->get_result()->fetch_assoc();
    
    $analisisTren = [
        'bulan_ini' => $bulanIni,
        'bulan_lalu' => $dataBulanLalu,
        'selisih_transaksi' => ($bulanIni['jumlah_transaksi'] ?? 0) - ($dataBulanLalu['jumlah_transaksi'] ?? 0),
        'selisih_pemasukan' => ($bulanIni['total_pemasukan'] ?? 0) - ($dataBulanLalu['total_pemasukan'] ?? 0)
    ];
    
} else {
    // Data tahunan
    $query = "SELECT 
                YEAR(tanggal) as periode,
                COUNT(*) as jumlah_transaksi,
                SUM(CASE WHEN status = 'sudah_bayar' THEN total ELSE 0 END) as total_pemasukan,
                SUM(CASE WHEN status = 'belum_bayar' THEN total ELSE 0 END) as total_belum_bayar
              FROM transaksi 
              WHERE YEAR(tanggal) = ?
              GROUP BY YEAR(tanggal)
              ORDER BY periode ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $chartData[] = [
            'periode' => $row['periode'],
            'transaksi' => (int)$row['jumlah_transaksi'],
            'pemasukan' => (float)$row['total_pemasukan'],
            'belum_bayar' => (float)$row['total_belum_bayar']
        ];
    }
    
    // Menu terlaris tahun ini
    $queryMenu = "SELECT 
                    ti.menu_name,
                    SUM(ti.qty) as total_terjual,
                    SUM(ti.total) as total_pendapatan
                  FROM transaksi_items ti
                  INNER JOIN transaksi t ON t.id = ti.transaksi_id
                  WHERE YEAR(t.tanggal) = ?
                  GROUP BY ti.menu_name
                  ORDER BY total_terjual DESC
                  LIMIT 10";
    $stmtMenu = $conn->prepare($queryMenu);
    $stmtMenu->bind_param("i", $tahun);
    $stmtMenu->execute();
    $resultMenu = $stmtMenu->get_result();
    
    while ($row = $resultMenu->fetch_assoc()) {
        $menuTerlaris[] = $row;
    }
    
    // Analisis tren (perbandingan tahun ini vs tahun lalu)
    $queryTren = "SELECT 
                    COUNT(*) as jumlah_transaksi,
                    SUM(CASE WHEN status = 'sudah_bayar' THEN total ELSE 0 END) as total_pemasukan
                  FROM transaksi 
                  WHERE YEAR(tanggal) = ?";
    $stmtTren = $conn->prepare($queryTren);
    $stmtTren->bind_param("i", $tahun);
    $stmtTren->execute();
    $tahunIni = $stmtTren->get_result()->fetch_assoc();
    
    $tahunLalu = $tahun - 1;
    $stmtTren->bind_param("i", $tahunLalu);
    $stmtTren->execute();
    $dataTahunLalu = $stmtTren->get_result()->fetch_assoc();
    
    $analisisTren = [
        'tahun_ini' => $tahunIni,
        'tahun_lalu' => $dataTahunLalu,
        'selisih_transaksi' => ($tahunIni['jumlah_transaksi'] ?? 0) - ($dataTahunLalu['jumlah_transaksi'] ?? 0),
        'selisih_pemasukan' => ($tahunIni['total_pemasukan'] ?? 0) - ($dataTahunLalu['total_pemasukan'] ?? 0)
    ];
}

// Ambil daftar tahun yang ada data
$queryTahun = "SELECT DISTINCT YEAR(tanggal) as tahun FROM transaksi ORDER BY tahun DESC";
$tahunList = [];
$resultTahun = $conn->query($queryTahun);
while ($row = $resultTahun->fetch_assoc()) {
    $tahunList[] = $row['tahun'];
}

$additionalCSS = ['../assets/css/laporan_lanjutan.css'];
$additionalJS = ['../assets/js/laporan_lanjutan.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="laporan-lanjutan-container">
    <div class="report-header">
        <h1>Laporan Lanjutan</h1>
        <div class="filter-controls">
            <form method="GET" class="filter-form">
                <select name="periode" id="periode-select">
                    <option value="bulanan" <?php echo $periode === 'bulanan' ? 'selected' : ''; ?>>Bulanan</option>
                    <option value="tahunan" <?php echo $periode === 'tahunan' ? 'selected' : ''; ?>>Tahunan</option>
                </select>
                
                <select name="tahun" id="tahun-select">
                    <?php foreach ($tahunList as $t): ?>
                        <option value="<?php echo $t; ?>" <?php echo $tahun == $t ? 'selected' : ''; ?>>
                            <?php echo $t; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <?php if ($periode === 'bulanan'): ?>
                    <select name="bulan" id="bulan-select">
                        <?php 
                        $bulanNama = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                                     'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                        for ($i = 1; $i <= 12; $i++): 
                        ?>
                            <option value="<?php echo sprintf('%02d', $i); ?>" <?php echo $bulan == sprintf('%02d', $i) ? 'selected' : ''; ?>>
                                <?php echo $bulanNama[$i-1]; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                <?php endif; ?>
                
                <button type="submit" class="btn-filter">Filter</button>
            </form>
        </div>
    </div>

    <!-- Analisis Tren -->
    <div class="tren-section">
        <h2>Analisis Tren</h2>
        <div class="tren-cards">
            <div class="tren-card">
                <h3>Transaksi</h3>
                <div class="tren-value">
                    <span class="current"><?php echo number_format($analisisTren[$periode === 'bulanan' ? 'bulan_ini' : 'tahun_ini']['jumlah_transaksi'] ?? 0); ?></span>
                    <?php if (isset($analisisTren['selisih_transaksi'])): 
                        $selisih = $analisisTren['selisih_transaksi'];
                        $isPositive = $selisih >= 0;
                    ?>
                        <span class="change <?php echo $isPositive ? 'positive' : 'negative'; ?>">
                            <?php echo $isPositive ? '↑' : '↓'; ?> 
                            <?php echo number_format(abs($selisih)); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="tren-label">vs <?php echo $periode === 'bulanan' ? 'Bulan Lalu' : 'Tahun Lalu'; ?></p>
            </div>
            
            <div class="tren-card">
                <h3>Pemasukan</h3>
                <div class="tren-value">
                    <span class="current"><?php echo formatRupiah($analisisTren[$periode === 'bulanan' ? 'bulan_ini' : 'tahun_ini']['total_pemasukan'] ?? 0); ?></span>
                    <?php if (isset($analisisTren['selisih_pemasukan'])): 
                        $selisih = $analisisTren['selisih_pemasukan'];
                        $isPositive = $selisih >= 0;
                    ?>
                        <span class="change <?php echo $isPositive ? 'positive' : 'negative'; ?>">
                            <?php echo $isPositive ? '↑' : '↓'; ?> 
                            <?php echo formatRupiah(abs($selisih)); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="tren-label">vs <?php echo $periode === 'bulanan' ? 'Bulan Lalu' : 'Tahun Lalu'; ?></p>
            </div>
        </div>
    </div>

    <!-- Grafik -->
    <div class="chart-section">
        <h2>Grafik <?php echo $periode === 'bulanan' ? 'Bulanan' : 'Tahunan'; ?></h2>
        <div class="chart-container">
            <canvas id="chartPemasukan"></canvas>
        </div>
        <div class="chart-container">
            <canvas id="chartTransaksi"></canvas>
        </div>
    </div>

    <!-- Menu Terlaris -->
    <div class="menu-terlaris-section">
        <h2>Menu Terlaris <?php echo $periode === 'bulanan' ? date('F Y', strtotime($tahun . '-' . $bulan . '-01')) : $tahun; ?></h2>
        <div class="menu-list">
            <?php if (empty($menuTerlaris)): ?>
                <div class="empty-state">Belum ada data menu terlaris</div>
            <?php else: ?>
                <table class="menu-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Total Terjual</th>
                            <th>Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($menuTerlaris as $menu): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($menu['menu_name']); ?></td>
                                <td><?php echo number_format($menu['total_terjual']); ?> pcs</td>
                                <td><?php echo formatRupiah($menu['total_pendapatan']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Data untuk chart
const chartData = <?php echo json_encode($chartData); ?>;
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

