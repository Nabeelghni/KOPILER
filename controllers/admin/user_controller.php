<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'create') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kasir';
    
    if (empty($username) || empty($password)) {
        header("Location: /views/admin/user_form.php?error=1");
        exit;
    }
    
    // Cek username sudah ada using prepared statement
    $query = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        header("Location: /views/admin/user_form.php?error=2");
        exit;
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user using prepared statement
    $query = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $username, $hashedPassword, $role);
    
    if ($stmt->execute()) {
        header("Location: /views/admin/user_management.php?success=1");
    } else {
        header("Location: /views/admin/user_form.php?error=1");
    }
    exit;
    
} elseif ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kasir';
    
    if ($id <= 0) {
        header("Location: /views/admin/user_management.php?error=1");
        exit;
    }
    
    // Update user using prepared statement
    if (!empty($password)) {
        // Update dengan password baru
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ?, role = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssi", $hashedPassword, $role, $id);
    } else {
        // Update tanpa password
        $query = "UPDATE users SET role = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $role, $id);
    }
    
    if ($stmt->execute()) {
        header("Location: /views/admin/user_management.php?success=2");
    } else {
        header("Location: /views/admin/user_form.php?id=" . $id . "&error=1");
    }
    exit;
    
} elseif ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    
    if ($id > 0 && $id != $_SESSION['user_id']) {
        // Delete user using prepared statement
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            header("Location: /views/admin/user_management.php?success=3");
        } else {
            header("Location: /views/admin/user_management.php?error=1");
        }
        exit;
    }
    
    header("Location: /views/admin/user_management.php?error=1");
    exit;
}

header("Location: /views/admin/user_management.php");
exit;
?>
