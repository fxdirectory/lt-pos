<?php
// LT POS Product List
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

// Access: Owner can manage, Kasir can only view list. Let's verify auth.
checkAuth();

$pageTitle = "Kelola Produk - LT POS";

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    $db = db();

    // Count total products for pagination
    if ($search !== '') {
        $countStmt = $db->prepare("SELECT COUNT(*) FROM products WHERE name LIKE :search OR sku LIKE :search OR barcode LIKE :search");
        $countStmt->execute([':search' => "%{$search}%"]);
    } else {
        $countStmt = $db->query("SELECT COUNT(*) FROM products");
    }
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = max(1, ceil($totalRecords / $limit));

    // Adjust page if out of bounds
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    // Fetch products
    if ($search !== '') {
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.name LIKE :search OR p.sku LIKE :search OR p.barcode LIKE :search 
            ORDER BY p.id DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':search', "%{$search}%", PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    } else {
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            ORDER BY p.id DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    $products = $stmt->fetchAll();
} catch (Exception $e) {
    writeLog('Products', 'ERROR', "Failed to load products: " . $e->getMessage());
    $products = [];
    $totalRecords = 0;
    $totalPages = 1;
    $error = "Gagal memuat data produk.";
}

$userRole = $_SESSION['role'] ?? 'kasir';
?>

<div class="products-header-row">
    <div style="margin-bottom: 16px;">
        <h1>Daftar Produk</h1>
    </div>

    <?php if ($userRole === 'owner'): ?>
        <div class="products-action-buttons">
            <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary">
                <i class="bi bi-tags"></i> Kategori
            </a>
            <a href="<?= base_url('index.php?module=products&action=import') ?>" class="btn" style="background-color: #16A34A; color: white; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-file-earmark-excel"></i> Import Excel
            </a>
            <a href="<?= base_url('index.php?module=products&action=create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Tambah Produk
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if (isset($_SESSION['import_errors'])): ?>
    <div class="alert alert-warning" style="margin-bottom: 20px;">
        <h4 style="margin-top: 0; margin-bottom: 8px; font-size: 13px;"><i class="bi bi-exclamation-triangle-fill"></i> Beberapa baris dilewati saat import:</h4>
        <ul style="margin-bottom: 0; padding-left: 20px; font-size: 11px; line-height: 1.5;">
            <?php foreach ($_SESSION['import_errors'] as $err): ?>
                <li><?= sanitize($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php unset($_SESSION['import_errors']); ?>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">
        <h3 class="card-title">Stok & Produk</h3>
        <form action="" method="GET" style="display: flex; gap: 8px;">
            <input type="hidden" name="module" value="products">
            <input type="text" name="search" class="form-control" placeholder="Cari nama, SKU, barcode..." value="<?= sanitize($search) ?>" style="width: 240px; height: 32px;">
            <button type="submit" class="btn btn-secondary btn-sm" style="height: 32px;">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary btn-sm" style="height: 32px; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive" style="margin-top: 16px;">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Barcode</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th style="text-align: right;">Harga Modal</th>
                    <th style="text-align: right;">Harga Jual</th>
                    <th style="text-align: center; width: 100px;">Stok</th>
                    <th style="text-align: center; width: 90px;">Status</th>
                    <?php if ($userRole === 'owner'): ?>
                        <th style="text-align: center; width: 150px;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="<?= $userRole === 'owner' ? 9 : 8 ?>" style="text-align: center; color: #64748B;">Belum ada data produk.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><code><?= sanitize($p['sku']) ?></code></td>
                            <td><?= $p['barcode'] ? sanitize($p['barcode']) : '<span style="color: #adadad;">-</span>' ?></td>
                            <td><strong><?= sanitize($p['name']) ?></strong></td>
                            <td><?= $p['category_name'] ? sanitize($p['category_name']) : '<span style="color: #64748B; font-style: italic;">Tanpa Kategori</span>' ?></td>
                            <td style="text-align: right;"><?= formatRupiah($p['cost_price']) ?></td>
                            <td style="text-align: right;"><?= formatRupiah($p['sell_price']) ?></td>
                            <td style="text-align: center;">
                                <?php if ($p['stock_qty'] <= 3): ?>
                                    <span style="color: #EF4444; font-weight: bold; background-color: #FEE2E2; padding: 2px 6px; border-radius: 2px;">
                                        <?= sanitize($p['stock_qty']) ?>
                                    </span>
                                <?php else: ?>
                                    <span><?= sanitize($p['stock_qty']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($p['status'] === 1): ?>
                                    <span style="color: #166534; background-color: #DCFCE7; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;">Aktif</span>
                                <?php else: ?>
                                    <span style="color: #991B1B; background-color: #FEE2E2; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($userRole === 'owner'): ?>
                                <td style="text-align: center; display: flex; justify-content: center; gap: 8px;">
                                    <a href="<?= base_url('index.php?module=products&action=edit&id=' . $p['id']) ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>
                                    <a href="<?= base_url('index.php?module=products&action=delete&id=' . $p['id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            <?php endif; ?>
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
                Menampilkan <?= $offset + 1 ?> - <?= min($totalRecords, $offset + $limit) ?> dari <?= $totalRecords ?> produk
            <?php else: ?>
                Menampilkan 0 dari 0 produk
            <?php endif; ?>
        </div>
        <div style="display: flex; gap: 4px;">
            <!-- Previous Button -->
            <?php if ($page > 1): ?>
                <a href="<?= base_url('index.php?module=products&page=' . ($page - 1) . ($search !== '' ? '&search=' . urlencode($search) : '')) ?>" class="btn btn-secondary btn-sm" style="height: 32px;">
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
                <a href="<?= base_url('index.php?module=products&page=' . ($page + 1) . ($search !== '' ? '&search=' . urlencode($search) : '')) ?>" class="btn btn-secondary btn-sm" style="height: 32px;">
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