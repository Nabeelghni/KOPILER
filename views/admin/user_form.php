<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

$pageTitle = isset($_GET['id']) ? "Edit User" : "Tambah User";
$user = null;
$isEdit = false;

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = "SELECT id, username, role FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $isEdit = true;
    } else {
        header("Location: /views/admin/user_management.php");
        exit;
    }
}

$additionalCSS = ['../assets/css/user_management.css'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="form-container">
    <div class="form-card">
        <h3><?php echo $isEdit ? 'Edit User' : 'Tambah User Baru'; ?></h3>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                if ($_GET['error'] == 1) echo "Terjadi kesalahan. Silakan coba lagi.";
                elseif ($_GET['error'] == 2) echo "Username sudah digunakan.";
                ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="/controllers/admin/user_controller.php">
            <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'create'; ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" value="<?php echo $isEdit ? htmlspecialchars($user['username']) : ''; ?>" 
                       required <?php echo $isEdit ? 'readonly' : ''; ?>>
                <?php if ($isEdit): ?>
                    <small>Username tidak bisa diubah</small>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label>Password <?php echo $isEdit ? '(kosongkan jika tidak diubah)' : '*'; ?></label>
                <input type="password" name="password" <?php echo $isEdit ? '' : 'required'; ?>>
            </div>
            
            <div class="form-group">
                <label>Role *</label>
                <select name="role" required>
                    <option value="admin" <?php echo ($isEdit && $user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    <option value="kasir" <?php echo ($isEdit && $user['role'] === 'kasir') ? 'selected' : ''; ?>>Kasir</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-submit"><?php echo $isEdit ? 'Update' : 'Simpan'; ?></button>
                <a href="/views/admin/user_management.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
