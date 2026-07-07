<?php
// LT POS User List
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Manajemen User - LT POS";

try {
    $db = db();
    $stmt = $db->query("SELECT * FROM users ORDER BY id ASC");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    writeLog('Users', 'ERROR', "Failed to load users: " . $e->getMessage());
    $users = [];
    $error = "Gagal memuat data user.";
}

$currentUserId = $_SESSION['user_id'];
?>

<div class="products-header-row">
    <div style="margin-bottom: 16px;">
        <h1>Manajemen User</h1>
    </div>
    <div class="products-action-buttons">
        <a href="<?= base_url('index.php?module=users&action=create') ?>" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> Tambah User Baru
        </a>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Pengguna Sistem</h3>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Hak Akses / Role</th>
                    <th style="text-align: center; width: 100px;">Status</th>
                    <th style="width: 180px;">Tanggal Dibuat</th>
                    <th style="text-align: center; width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #64748B;">Belum ada data user.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= sanitize($u['id']) ?></td>
                            <td><strong><?= sanitize($u['name']) ?></strong></td>
                            <td><code><?= sanitize($u['username']) ?></code></td>
                            <td>
                                <?php if ($u['role'] === 'owner'): ?>
                                    <span style="font-weight: 600; color: #64748B;"><i class="bi bi-shield-lock"></i> Owner</span>
                                <?php else: ?>
                                    <span style="color: #475569;"><i class="bi bi-person"></i> Kasir</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($u['status'] === 1): ?>
                                    <span style="color: #166534; background-color: #DCFCE7; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;">Aktif</span>
                                <?php else: ?>
                                    <span style="color: #991B1B; background-color: #FEE2E2; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td><?= sanitize(date('d/m/Y H:i', strtotime($u['created_at']))) ?></td>
                            <td style="text-align: center; display: flex; justify-content: center; gap: 8px;">
                                <a href="<?= base_url('index.php?module=users&action=edit&id=' . $u['id']) ?>" class="btn btn-warning btn-sm">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </a>
                                <?php if ($u['id'] !== $currentUserId): ?>
                                    <a href="<?= base_url('index.php?module=users&action=delete&id=' . $u['id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-danger btn-sm" style="opacity: 0.5; cursor: not-allowed;" title="Anda tidak dapat menghapus akun Anda sendiri." disabled>
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
