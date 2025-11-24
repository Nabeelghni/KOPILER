<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = "Manajemen User";

// Ambil semua user using prepared statement
// Cek apakah kolom created_at ada
$checkColumn = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'created_at'");
$hasCreatedAt = (mysqli_num_rows($checkColumn) > 0);

if ($hasCreatedAt) {
    $query = "SELECT id, username, role, created_at FROM users ORDER BY created_at DESC";
} else {
    $query = "SELECT id, username, role FROM users ORDER BY id DESC";
}
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Error preparing query: " . $conn->error);
}
$stmt->execute();
$users_result = $stmt->get_result();

$additionalCSS = ['../assets/css/user_management.css'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="user-management-container">
    <div class="page-header">
        <h3>Daftar User</h3>
        <a href="/views/admin/user_form.php" class="btn-add">+ Tambah User</a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php
            if ($_GET['success'] == 1) echo "User berhasil ditambahkan!";
            elseif ($_GET['success'] == 2) echo "User berhasil diupdate!";
            elseif ($_GET['success'] == 3) echo "User berhasil dihapus!";
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            Terjadi kesalahan. Silakan coba lagi.
        </div>
    <?php endif; ?>
    
    <div class="table-container">
        <table class="user-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                while ($user = $users_result->fetch_assoc()): 
                ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td>
                            <span class="role-badge <?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo isset($user['created_at']) ? date('d/m/Y H:i', strtotime($user['created_at'])) : '-'; ?></td>
                        <td>
                            <a href="/views/admin/user_form.php?id=<?php echo $user['id']; ?>" class="btn-edit">Edit</a>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <a href="/controllers/admin/user_controller.php?action=delete&id=<?php echo $user['id']; ?>" 
                                   class="btn-delete" onclick="return confirm('Yakin hapus user ini?')">Hapus</a>
                            <?php else: ?>
                                <span class="text-muted">(Anda)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
