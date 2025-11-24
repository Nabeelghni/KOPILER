<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'create') {
    $merk_kopi = sanitize($_POST['merk_kopi'] ?? '');
    // Hapus format rupiah (titik) dari harga sebelum konversi
    $harga_raw = str_replace('.', '', $_POST['harga'] ?? '0');
    $harga = floatval($harga_raw);
    $deskripsi = sanitize($_POST['deskripsi'] ?? '');
    
    if (empty($merk_kopi) || $harga <= 0) {
        header("Location: /views/admin/barang_form.php?error=1");
        exit;
    }
    
    $image_barang = null;
    
    // Handle upload image
    if (isset($_FILES['image_barang']) && $_FILES['image_barang']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFoto($_FILES['image_barang']);
        if ($uploadResult['success']) {
            $image_barang = $uploadResult['filename'];
        } else {
            header("Location: /views/admin/barang_form.php?error=2");
            exit;
        }
    }
    
    // Insert barang using prepared statement
    if ($image_barang) {
        $query = "INSERT INTO barang (merk_kopi, harga, deskripsi, image_barang) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sdss", $merk_kopi, $harga, $deskripsi, $image_barang);
    } else {
        $query = "INSERT INTO barang (merk_kopi, harga, deskripsi) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sds", $merk_kopi, $harga, $deskripsi);
    }
    
    if ($stmt->execute()) {
        header("Location: /views/admin/master_barang.php?success=1");
    } else {
        header("Location: /views/admin/barang_form.php?error=1");
    }
    exit;
    
} elseif ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $merk_kopi = sanitize($_POST['merk_kopi'] ?? '');
    // Hapus format rupiah (titik) dari harga sebelum konversi
    $harga_raw = str_replace('.', '', $_POST['harga'] ?? '0');
    $harga = floatval($harga_raw);
    $deskripsi = sanitize($_POST['deskripsi'] ?? '');
    $oldImage = $_POST['old_image_barang'] ?? '';
    
    if ($id <= 0 || empty($merk_kopi) || $harga <= 0) {
        header("Location: /views/admin/master_barang.php?error=1");
        exit;
    }
    
    $image_barang = $oldImage; // Default: gunakan image lama
    
    // Handle upload image baru
    if (isset($_FILES['image_barang']) && $_FILES['image_barang']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFoto($_FILES['image_barang'], $oldImage);
        if ($uploadResult['success']) {
            $image_barang = $uploadResult['filename'];
        } else {
            header("Location: /views/admin/barang_form.php?id=" . $id . "&error=2");
            exit;
        }
    }
    
    // Update barang using prepared statement
    $query = "UPDATE barang SET merk_kopi = ?, harga = ?, deskripsi = ?, image_barang = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sdssi", $merk_kopi, $harga, $deskripsi, $image_barang, $id);
    
    if ($stmt->execute()) {
        header("Location: /views/admin/master_barang.php?success=2");
    } else {
        header("Location: /views/admin/barang_form.php?id=" . $id . "&error=1");
    }
    exit;
    
} elseif ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    
    if ($id > 0) {
        // Ambil info image untuk dihapus using prepared statement
        $query = "SELECT image_barang FROM barang WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $barang = $result->fetch_assoc();
            
            // Hapus image jika ada
            if ($barang['image_barang'] && file_exists(UPLOAD_PATH . $barang['image_barang'])) {
                unlink(UPLOAD_PATH . $barang['image_barang']);
            }
            
            // Hapus barang using prepared statement
            $query = "DELETE FROM barang WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                header("Location: /views/admin/master_barang.php?success=3");
            } else {
                header("Location: /views/admin/master_barang.php?error=1");
            }
            exit;
        }
    }
    
    header("Location: /views/admin/master_barang.php?error=1");
    exit;
}

header("Location: /views/admin/master_barang.php");
exit;
?>
