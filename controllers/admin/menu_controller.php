<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

ensureMenuSchema($conn);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function normalizeInt($value) {
    if ($value === '' || $value === null) {
        return null;
    }
    return intval($value);
}

if ($action === 'create') {
    $nama_menu = sanitize($_POST['nama_menu'] ?? '');
    $harga_raw = str_replace('.', '', $_POST['harga'] ?? '0');
    $harga = intval($harga_raw);
    $langkah = trim($_POST['langkah'] ?? '');
    $coffee_gram = normalizeInt($_POST['coffee_gram'] ?? null);
    $espresso_ml = normalizeInt($_POST['espresso_ml'] ?? null);
    $milk_ml = normalizeInt($_POST['milk_ml'] ?? null);
    $sweetener_ml = normalizeInt($_POST['sweetener_ml'] ?? null);
    $cups_from_100g = normalizeInt($_POST['cups_from_100g'] ?? null);
    $image_path = null;

    if (empty($nama_menu) || $harga <= 0) {
        header("Location: /views/admin/menu_form.php?error=1");
        exit;
    }

    if (!empty($_FILES['menu_image']['name'])) {
        $upload = uploadFoto($_FILES['menu_image']);
        if (!$upload['success']) {
            header("Location: /views/admin/menu_form.php?error=2&message=" . urlencode($upload['message']));
            exit;
        }
        $image_path = $upload['filename'];
    }

    $query = "INSERT INTO menu (nama_menu, harga, image_path) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sis", $nama_menu, $harga, $image_path);

    if ($stmt->execute()) {
        $menu_id = $conn->insert_id;
        saveOrUpdateRecipe($conn, $menu_id, $langkah, $coffee_gram, $espresso_ml, $milk_ml, $sweetener_ml, $cups_from_100g);
        header("Location: /views/admin/menu_management.php?success=1");
        exit;
    }

    header("Location: /views/admin/menu_form.php?error=1");
    exit;

} elseif ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $nama_menu = sanitize($_POST['nama_menu'] ?? '');
    $harga_raw = str_replace('.', '', $_POST['harga'] ?? '0');
    $harga = intval($harga_raw);
    $langkah = trim($_POST['langkah'] ?? '');
    $coffee_gram = normalizeInt($_POST['coffee_gram'] ?? null);
    $espresso_ml = normalizeInt($_POST['espresso_ml'] ?? null);
    $milk_ml = normalizeInt($_POST['milk_ml'] ?? null);
    $sweetener_ml = normalizeInt($_POST['sweetener_ml'] ?? null);
    $cups_from_100g = normalizeInt($_POST['cups_from_100g'] ?? null);
    $image_path = $_POST['old_image_path'] ?? null;

    if ($id <= 0 || empty($nama_menu) || $harga <= 0) {
        header("Location: /views/admin/menu_form.php?id={$id}&error=1");
        exit;
    }

    if (!empty($_FILES['menu_image']['name'])) {
        $upload = uploadFoto($_FILES['menu_image'], $image_path);
        if (!$upload['success']) {
            header("Location: /views/admin/menu_form.php?id={$id}&error=2&message=" . urlencode($upload['message']));
            exit;
        }
        $image_path = $upload['filename'];
    }

    $query = "UPDATE menu SET nama_menu = ?, harga = ?, image_path = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sisi", $nama_menu, $harga, $image_path, $id);

    if ($stmt->execute()) {
        saveOrUpdateRecipe($conn, $id, $langkah, $coffee_gram, $espresso_ml, $milk_ml, $sweetener_ml, $cups_from_100g);
        header("Location: /views/admin/menu_management.php?success=2");
        exit;
    }

    header("Location: /views/admin/menu_form.php?id={$id}&error=1");
    exit;

} elseif ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);

    if ($id > 0) {
        $photoQuery = "SELECT image_path FROM menu WHERE id = ?";
        $photoStmt = $conn->prepare($photoQuery);
        $photoStmt->bind_param("i", $id);
        $photoStmt->execute();
        $photoResult = $photoStmt->get_result()->fetch_assoc();
        $oldPhoto = $photoResult['image_path'] ?? null;

        $delResep = $conn->prepare("DELETE FROM resep WHERE menu_id = ?");
        $delResep->bind_param("i", $id);
        $delResep->execute();

        $query = "DELETE FROM menu WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        if ($stmt->execute() && $oldPhoto && file_exists(UPLOAD_PATH . $oldPhoto)) {
            unlink(UPLOAD_PATH . $oldPhoto);
        }

        header("Location: /views/admin/menu_management.php?success=3");
        exit;
    }

    header("Location: /views/admin/menu_management.php?error=1");
    exit;
}

header("Location: /views/admin/menu_management.php");
exit;

function saveOrUpdateRecipe($conn, $menu_id, $langkah, $coffee_gram, $espresso_ml, $milk_ml, $sweetener_ml, $cups_from_100g) {
    $query = "SELECT id FROM resep WHERE menu_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $menu_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $query = "UPDATE resep SET langkah = ?, coffee_gram = ?, espresso_ml = ?, milk_ml = ?, sweetener_ml = ?, cups_from_100g = ? WHERE menu_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("siiiiii", $langkah, $coffee_gram, $espresso_ml, $milk_ml, $sweetener_ml, $cups_from_100g, $menu_id);
    } else {
        $query = "INSERT INTO resep (menu_id, langkah, coffee_gram, espresso_ml, milk_ml, sweetener_ml, cups_from_100g) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isiiiii", $menu_id, $langkah, $coffee_gram, $espresso_ml, $milk_ml, $sweetener_ml, $cups_from_100g);
    }

    $stmt->execute();
}

function ensureMenuSchema($conn) {
    $result = $conn->query("SHOW COLUMNS FROM menu LIKE 'image_path'");
    if ($result && $result->num_rows === 0) {
        $conn->query("ALTER TABLE menu ADD COLUMN image_path VARCHAR(255) NULL AFTER harga");
    }
}

