<?php
// Helper Functions

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Cek apakah user adalah admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

/**
 * Cek apakah user adalah kasir
 */
function isKasir() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_KASIR;
}

/**
 * Get base path untuk assets dan links
 */
function getBasePath() {
    $scriptPath = $_SERVER['SCRIPT_NAME'];
    
    if (strpos($scriptPath, '/views/admin/') !== false) {
        return '../../';
    } elseif (strpos($scriptPath, '/views/kasir/') !== false) {
        return '../../';
    } elseif (strpos($scriptPath, '/views/reports/') !== false) {
        return '../../';
    } elseif (strpos($scriptPath, '/views/auth/') !== false) {
        return '../../';
    } else {
        return '../';
    }
}

/**
 * Redirect jika belum login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /views/auth/login.php");
        exit;
    }
}

/**
 * Redirect jika bukan admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: /views/kasir/transaksi.php");
        exit;
    }
}

/**
 * Format rupiah
 */
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

/**
 * Format tanggal Indonesia
 */
function formatDateIndonesia($date = null) {
    if ($date === null) {
        $date = date('Y-m-d');
    }
    
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    
    $timestamp = strtotime($date);
    $hari_ini = $hari[date('w', $timestamp)];
    $tanggal = date('d', $timestamp);
    $bulan_ini = $bulan[date('n', $timestamp) - 1];
    $tahun = date('Y', $timestamp);
    
    return "$hari_ini, $tanggal $bulan_ini $tahun";
}

/**
 * Sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Upload foto barang
 */
function uploadFoto($file, $oldFoto = null) {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error upload file'];
    }
    
    // Cek ukuran file
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 2MB)'];
    }
    
    // Cek ekstensi
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'Format file tidak didukung (hanya JPG, PNG, GIF)'];
    }
    
    // Generate nama file unik
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $targetPath = UPLOAD_PATH . $filename;
    
    // Buat folder jika belum ada
    if (!file_exists(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0777, true);
    }
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Hapus foto lama jika ada
        if ($oldFoto && file_exists(UPLOAD_PATH . $oldFoto)) {
            unlink(UPLOAD_PATH . $oldFoto);
        }
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file'];
}
?>

