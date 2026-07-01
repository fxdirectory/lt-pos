<?php
// LT POS Edit User Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$id = intval($_GET['id'] ?? 0);
$currentUserId = $_SESSION['user_id'];

try {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        setFlashToast("User tidak ditemukan.", "error");
        redirect(base_url('index.php?module=users'));
    }
} catch (Exception $e) {
    writeLog('Users', 'ERROR', "Failed to load edit form for user ID {$id}: " . $e->getMessage());
    setFlashToast("Gagal memproses data.", "error");
    redirect(base_url('index.php?module=users'));
}

$pageTitle = "Edit User - LT POS";
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=users') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Edit User</h1>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=users&action=save&id=' . $user['id']) ?>" method="POST" autocomplete="off">
        <div class="form-group">
            <label for="name" class="form-label">Nama Lengkap <span style="color: red;">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama lengkap" value="<?= sanitize($user['name']) ?>" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="username" class="form-label">Username <span style="color: red;">*</span></label>
            <input type="text" name="username" id="username" class="form-control" placeholder="Contoh: kasirbaru" value="<?= sanitize($user['username']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="password" class="form-label">Password (Kosongkan jika tidak diubah)</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password baru untuk mereset">
            <small style="color: #64748B;">Ketik password baru untuk mengatur ulang (reset) kata sandi pengguna ini.</small>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="role" class="form-label">Hak Akses / Role</label>
                <?php if ($user['id'] === $currentUserId): ?>
                    <!-- Cannot change own role -->
                    <select name="role" id="role" class="form-control" style="background-color: #F1F5F9; cursor: not-allowed;" disabled>
                        <option value="owner" selected>Owner</option>
                    </select>
                    <input type="hidden" name="role" value="owner">
                <?php else: ?>
                    <select name="role" id="role" class="form-control">
                        <option value="kasir" <?= $user['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                        <option value="owner" <?= $user['role'] === 'owner' ? 'selected' : '' ?>>Owner</option>
                    </select>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="status" class="form-label">Status Akun</label>
                <?php if ($user['id'] === $currentUserId): ?>
                    <!-- Cannot deactivate own self -->
                    <select name="status" id="status" class="form-control" style="background-color: #F1F5F9; cursor: not-allowed;" disabled>
                        <option value="1" selected>Aktif</option>
                    </select>
                    <input type="hidden" name="status" value="1">
                <?php else: ?>
                    <select name="status" id="status" class="form-control">
                        <option value="1" <?= $user['status'] === 1 ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= $user['status'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Perbarui User
            </button>
            <a href="<?= base_url('index.php?module=users') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
