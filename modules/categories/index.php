<?php
// LT POS Category List
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Kelola Kategori - LT POS";

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    $db = db();

    //count total categories for pagination
    if ($search !== '') {
        $countStmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE name LIKE :search OR description LIKE :search");
        $countStmt->execute([':search' => "%{$search}%"]);
    } else {
        $countStmt = $db->query("SELECT COUNT(*) FROM categories");
    }
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    if ($search !== '') {
        $stmt = $db->prepare("SELECT * FROM categories WHERE name LIKE :search OR description LIKE :search ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->execute([':search' => "%{$search}%", ':limit' => $limit, ':offset' => $offset]);
    } else {
        $stmt = $db->prepare("SELECT * FROM categories ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->execute([':limit' => $limit, ':offset' => $offset]);
    }

    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    writeLog('Categories', 'ERROR', "Failed to load categories: " . $e->getMessage());
    $categories = [];
    $error = "Gagal memuat data kategori.";
}
?>

<div class="products-header-row">
    <div style="margin-bottom: 16px;">
        <h1>Kategori Produk</h1>
    </div>
    <div class="products-action-buttons">
        <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Produk
        </a>
        <a href="<?= base_url('index.php?module=categories&action=create') ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Kategori
        </a>
    </div>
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

    <!-- Pagination Footer -->
    <div class="pagination-container" style="display: flex; justify-content: space-between; align-items: center; padding-top: 16px; border-top: 1px solid #E2E8F0; margin-top: 16px; flex-wrap: wrap; gap: 12px;">
        <div style="color: #64748B;">
            <?php if ($totalRecords > 0): ?>
                Menampilkan <?= $offset + 1 ?> - <?= min($totalRecords, $offset + $limit) ?> dari <?= $totalRecords ?> kategori
            <?php else: ?>
                Menampilkan 0 dari 0 kategori
            <?php endif; ?>
        </div>
        <div style="display: flex; gap: 4px;">
            <!-- Previous Button -->
            <?php if ($page > 1): ?>
                <a href="<?= base_url('index.php?module=categories&page=' . ($page - 1) . ($search !== '' ? '&search=' . urlencode($search) : '')) ?>" class="btn btn-secondary btn-sm" style="height: 32px;">
                    <i class="bi bi-chevron-left"></i>
                </a>
            <?php else: ?>
                <button class="btn btn-secondary btn-sm" style="height: 32px; opacity: 0.5; cursor: not-allowed;" disabled>
                    <i class="bi bi-chevron-left"></i>
                </button>
            <?php endif; ?>
            
            <!-- Page Indicator -->
            <span class="btn btn-secondary btn-sm" style="height: 32px; cursor: default; background: #FFFFFF; border-color: #CBD5E1; color: #1E293B;">
                Halaman <?= $page ?> / <?= $totalPages ?>
            </span>
            
            <!-- Next Button -->
            <?php if ($page < $totalPages): ?>
                <a href="<?= base_url('index.php?module=categories&page=' . ($page + 1) . ($search !== '' ? '&search=' . urlencode($search) : '')) ?>" class="btn btn-secondary btn-sm" style="height: 32px;">
                    <i class="bi bi-chevron-right"></i>
                </a>
            <?php else: ?>
                <button class="btn btn-secondary btn-sm" style="height: 32px; opacity: 0.5; cursor: not-allowed;" disabled>
                    <i class="bi bi-chevron-right"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>