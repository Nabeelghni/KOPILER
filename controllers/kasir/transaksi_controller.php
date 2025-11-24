<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

ensureTransaksiSchema($conn);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'create') {
    $costumer = sanitize($_POST['costumer'] ?? '');
    $status = $_POST['status'] ?? 'belum_bayar';
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d H:i:s');
    $maker_id = intval($_POST['maker_id'] ?? 0);
    $cartItems = decodeCartData($_POST['cart_data'] ?? '');

    if (empty($costumer) || empty($cartItems) || $maker_id <= 0) {
        header("Location: /views/kasir/transaksi.php?error=1");
        exit;
    }

    $normalizedItems = normalizeCartWithMenu($conn, $cartItems);
    if (empty($normalizedItems)) {
        header("Location: /views/kasir/transaksi.php?error=1");
        exit;
    }

    $summary = buildSummary($normalizedItems);
    $totalQty = array_sum(array_column($normalizedItems, 'qty'));
    $grandTotal = array_sum(array_column($normalizedItems, 'total'));
    $avgPrice = $totalQty > 0 ? $grandTotal / $totalQty : 0;

    $query = "INSERT INTO transaksi (costumer, pesanan, jumlah, harga_satuan, total, status, tanggal, maker_id) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssiddssi", $costumer, $summary, $totalQty, $avgPrice, $grandTotal, $status, $tanggal, $maker_id);

    if ($stmt->execute()) {
        $transaksi_id = $conn->insert_id;
        insertDetailItems($conn, $transaksi_id, $normalizedItems);
        updatePencatatanHarian($tanggal);
        header("Location: /views/kasir/transaksi.php?success=1");
        exit;
    }

    header("Location: /views/kasir/transaksi.php?error=1");
    exit;

} elseif ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $costumer = sanitize($_POST['costumer'] ?? '');
    $status = $_POST['status'] ?? 'belum_bayar';
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d H:i:s');
    $maker_id = intval($_POST['maker_id'] ?? 0);
    $cartItems = decodeCartData($_POST['cart_data'] ?? '');

    if ($id <= 0 || empty($costumer) || empty($cartItems) || $maker_id <= 0) {
        header("Location: /views/kasir/transaksi.php?error=2");
        exit;
    }

    $normalizedItems = normalizeCartWithMenu($conn, $cartItems);
    if (empty($normalizedItems)) {
        header("Location: /views/kasir/transaksi.php?error=2");
        exit;
    }

    $summary = buildSummary($normalizedItems);
    $totalQty = array_sum(array_column($normalizedItems, 'qty'));
    $grandTotal = array_sum(array_column($normalizedItems, 'total'));
    $avgPrice = $totalQty > 0 ? $grandTotal / $totalQty : 0;

    $old = $conn->prepare("SELECT tanggal FROM transaksi WHERE id = ?");
    $old->bind_param("i", $id);
    $old->execute();
    $oldResult = $old->get_result()->fetch_assoc();
    $oldTanggal = $oldResult['tanggal'] ?? null;

    $query = "UPDATE transaksi 
              SET costumer = ?, pesanan = ?, jumlah = ?, harga_satuan = ?, total = ?, status = ?, tanggal = ?, maker_id = ?
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssiddssii", $costumer, $summary, $totalQty, $avgPrice, $grandTotal, $status, $tanggal, $maker_id, $id);

    if ($stmt->execute()) {
        $delItems = $conn->prepare("DELETE FROM transaksi_items WHERE transaksi_id = ?");
        $delItems->bind_param("i", $id);
        $delItems->execute();
        insertDetailItems($conn, $id, $normalizedItems);
        if ($oldTanggal) {
            updatePencatatanHarian($oldTanggal);
        }
        updatePencatatanHarian($tanggal);
        header("Location: /views/kasir/transaksi.php?success=2");
        exit;
    }

    header("Location: /views/kasir/transaksi.php?error=2");
    exit;

} elseif ($action === 'update_status') {
    // Update status pembayaran via AJAX
    header('Content-Type: application/json');
    
    $id = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    
    if ($id <= 0 || !in_array($status, ['sudah_bayar', 'belum_bayar'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }
    
    $query = "UPDATE transaksi SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        // Update pencatatan harian
        $old = $conn->prepare("SELECT tanggal FROM transaksi WHERE id = ?");
        $old->bind_param("i", $id);
        $old->execute();
        $row = $old->get_result()->fetch_assoc();
        if ($row && $row['tanggal']) {
            updatePencatatanHarian($row['tanggal']);
        }
        
        echo json_encode(['success' => true, 'message' => 'Status berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal update status']);
    }
    exit;
    
} elseif ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);

    if ($id > 0) {
        $old = $conn->prepare("SELECT tanggal FROM transaksi WHERE id = ?");
        $old->bind_param("i", $id);
        $old->execute();
        $row = $old->get_result()->fetch_assoc();
        $tanggal = $row['tanggal'] ?? null;

        $delStmt = $conn->prepare("DELETE FROM transaksi WHERE id = ?");
        $delStmt->bind_param("i", $id);
        if ($delStmt->execute()) {
            if ($tanggal) {
                updatePencatatanHarian($tanggal);
            }
            header("Location: /views/kasir/transaksi.php?success=3");
            exit;
        }
    }

    header("Location: /views/kasir/transaksi.php?error=3");
    exit;
}

header("Location: /views/kasir/transaksi.php");
exit;

function decodeCartData($raw) {
    if (empty($raw)) {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return [];
    }
    $items = [];
    foreach ($data as $item) {
        $menuId = intval($item['menu_id'] ?? 0);
        $qty = intval($item['qty'] ?? 0);
        if ($menuId > 0 && $qty > 0) {
            $items[] = [
                'menu_id' => $menuId,
                'qty' => $qty
            ];
        }
    }
    return $items;
}

function normalizeCartWithMenu($conn, array $cartItems) {
    if (empty($cartItems)) {
        return [];
    }
    $ids = array_unique(array_column($cartItems, 'menu_id'));
    $idList = implode(',', array_map('intval', $ids));
    $menus = [];
    if (!empty($idList)) {
        $result = $conn->query("SELECT id, nama_menu, harga FROM menu WHERE id IN ($idList)");
        while ($row = $result->fetch_assoc()) {
            $menus[(int)$row['id']] = $row;
        }
    }

    $normalized = [];
    foreach ($cartItems as $item) {
        $menuId = $item['menu_id'];
        if (!isset($menus[$menuId])) {
            return [];
        }
        $price = (float)$menus[$menuId]['harga'];
        $normalized[] = [
            'menu_id'    => $menuId,
            'menu_name'  => $menus[$menuId]['nama_menu'],
            'qty'        => $item['qty'],
            'harga'      => $price,
            'total'      => $price * $item['qty']
        ];
    }
    return $normalized;
}

function buildSummary(array $items) {
    $parts = [];
    foreach ($items as $item) {
        $parts[] = $item['menu_name'] . ' x' . $item['qty'];
    }
    return implode(', ', $parts);
}

function insertDetailItems($conn, $transaksi_id, array $items) {
    $query = "INSERT INTO transaksi_items (transaksi_id, menu_id, menu_name, qty, harga_satuan, total) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    foreach ($items as $item) {
        $stmt->bind_param(
            "iisidd",
            $transaksi_id,
            $item['menu_id'],
            $item['menu_name'],
            $item['qty'],
            $item['harga'],
            $item['total']
        );
        $stmt->execute();
    }
}

function updatePencatatanHarian($tanggal) {
    global $conn;
    $tanggalOnly = date('Y-m-d', strtotime($tanggal));

    $query = "SELECT 
                COUNT(*) as jumlah_transaksi,
                SUM(CASE WHEN status = 'sudah_bayar' THEN total ELSE 0 END) as total_pemasukan
              FROM transaksi 
              WHERE DATE(tanggal) = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $tanggalOnly);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $query = "INSERT INTO pencatatan_harian (tanggal, jumlah_transaksi, total_pemasukan) 
              VALUES (?, ?, ?)
              ON DUPLICATE KEY UPDATE 
                jumlah_transaksi = VALUES(jumlah_transaksi),
                total_pemasukan = VALUES(total_pemasukan)";
    $stmt = $conn->prepare($query);
    $jumlah = $data['jumlah_transaksi'] ?? 0;
    $pemasukan = $data['total_pemasukan'] ?? 0;
    $stmt->bind_param("sid", $tanggalOnly, $jumlah, $pemasukan);
    $stmt->execute();
}

function ensureTransaksiSchema($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS transaksi_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaksi_id INT NOT NULL,
        menu_id INT DEFAULT NULL,
        menu_name VARCHAR(150) NOT NULL,
        qty INT NOT NULL,
        harga_satuan INT NOT NULL,
        total INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $col = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'maker_id'");
    if ($col && $col->num_rows === 0) {
        $conn->query("ALTER TABLE transaksi ADD COLUMN maker_id INT NULL AFTER status");
    }
}
?>

