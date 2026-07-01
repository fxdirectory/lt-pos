<?php
// LT POS Category List
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Kelola Kategori - LT POS";

$search = trim($_GET['search'] ?? '');

try {
    $db = db();
    
    if ($search !== '') {
        $stmt = $db->prepare("SELECT * FROM categories WHERE name LIKE :search OR description LIKE :search ORDER BY id DESC");
        $stmt->execute([':search' => "%{$search}%"]);
    } else {
        $stmt = $db->query("SELECT * FROM categories ORDER BY id DESC");
    }
    
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    writeLog('Categories', 'ERROR', "Failed to load categories: " . $e->getMessage());
    $categories = [];
    $error = "Gagal memuat data kategori.";
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <h1>Kategori Produk</h1>
    <a href="<?= base_url('index.php?module=categories&action=create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Tambah Kategori
    </a>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">
        <h3 class="card-title">Daftar Kategori</h3>
        <form action="" method="GET" style="display: flex; gap: 8px;">
            <input type="hidden" name="module" value="categories">
            <input type="text" name="search" class="form-control" placeholder="Cari kategori..." value="<?= sanitize($search) ?>" style="width: 200px; height: 32px;">
            <button type="submit" class="btn btn-secondary btn-sm" style="height: 32px;">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary btn-sm" style="height: 32px; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="table-responsive" style="margin-top: 16px;">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th style="width: 180px;">Tanggal Dibuat</th>
                    <th style="width: 150px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #64748B;">Belum ada data kategori.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= sanitize($cat['id']) ?></td>
                            <td><strong><?= sanitize($cat['name']) ?></strong></td>
                            <td><?= sanitize($cat['description']) ?></td>
                            <td><?= sanitize(date('d/m/Y H:i', strtotime($cat['created_at']))) ?></td>
                            <td style="text-align: center; display: flex; justify-content: center; gap: 8px;">
                                <a href="<?= base_url('index.php?module=categories&action=edit&id=' . $cat['id']) ?>" class="btn btn-warning btn-sm">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </a>
                                <a href="<?= base_url('index.php?module=categories&action=delete&id=' . $cat['id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Produk dalam kategori ini akan diubah menjadi Tanpa Kategori.')">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
