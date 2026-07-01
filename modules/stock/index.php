<?php
// LT POS Stock History List
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkAuth();

$pageTitle = "Riwayat Stok - LT POS";

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

try {
    $db = db();
    
    // Count total history entries
    if ($search !== '') {
        $countStmt = $db->prepare("
            SELECT COUNT(*) 
            FROM stock_history sh 
            JOIN products p ON sh.product_id = p.id 
            WHERE p.name LIKE :search OR p.sku LIKE :search
        ");
        $countStmt->execute([':search' => "%{$search}%"]);
    } else {
        $countStmt = $db->query("SELECT COUNT(*) FROM stock_history");
    }
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = max(1, ceil($totalRecords / $limit));
    
    // Adjust page if out of bounds
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;
    
    // Fetch stock history with joins
    if ($search !== '') {
        $stmt = $db->prepare("
            SELECT sh.*, p.name as product_name, p.sku as product_sku, u.name as user_name 
            FROM stock_history sh 
            JOIN products p ON sh.product_id = p.id 
            LEFT JOIN users u ON sh.created_by = u.id 
            WHERE p.name LIKE :search OR p.sku LIKE :search 
            ORDER BY sh.id DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':search', "%{$search}%", PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    } else {
        $stmt = $db->prepare("
            SELECT sh.*, p.name as product_name, p.sku as product_sku, u.name as user_name 
            FROM stock_history sh 
            JOIN products p ON sh.product_id = p.id 
            LEFT JOIN users u ON sh.created_by = u.id 
            ORDER BY sh.id DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    $history = $stmt->fetchAll();
    
} catch (Exception $e) {
    writeLog('Stock', 'ERROR', "Failed to load stock history: " . $e->getMessage());
    $history = [];
    $totalRecords = 0;
    $totalPages = 1;
    $error = "Gagal memuat riwayat stok.";
}

$userRole = $_SESSION['role'] ?? 'kasir';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <h1>Riwayat & Kartu Stok</h1>
    <?php if ($userRole === 'owner'): ?>
        <div style="display: flex; gap: 8px;">
            <a href="<?= base_url('index.php?module=stock&action=in') ?>" class="btn btn-success">
                <i class="bi bi-plus-square"></i> Stok Masuk
            </a>
            <a href="<?= base_url('index.php?module=stock&action=out') ?>" class="btn btn-danger">
                <i class="bi bi-dash-square"></i> Stok Keluar
            </a>
            <a href="<?= base_url('index.php?module=stock&action=adjustment') ?>" class="btn btn-warning">
                <i class="bi bi-sliders"></i> Penyesuaian Stok
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">
        <h3 class="card-title">Log Mutasi Barang</h3>
        <form action="" method="GET" style="display: flex; gap: 8px;">
            <input type="hidden" name="module" value="stock">
            <input type="text" name="search" class="form-control" placeholder="Cari nama produk, SKU..." value="<?= sanitize($search) ?>" style="width: 240px; height: 32px;">
            <button type="submit" class="btn btn-secondary btn-sm" style="height: 32px;">Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary btn-sm" style="height: 32px; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="table-responsive" style="margin-top: 16px;">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th style="width: 150px;">Waktu</th>
                    <th>SKU</th>
                    <th>Nama Produk</th>
                    <th style="text-align: center; width: 100px;">Sebelum</th>
                    <th style="text-align: center; width: 100px;">Perubahan</th>
                    <th style="text-align: center; width: 100px;">Sesudah</th>
                    <th style="text-align: center; width: 120px;">Tipe</th>
                    <th>Catatan / Keterangan</th>
                    <th style="width: 120px;">Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #64748B;">Belum ada riwayat mutasi stok.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <?php 
                            $diff = $h['qty_after'] - $h['qty_before'];
                            $diffText = ($diff > 0 ? '+' : '') . $diff;
                            $diffColor = $diff > 0 ? '#166534' : ($diff < 0 ? '#991B1B' : '#1E293B');
                            $diffBg = $diff > 0 ? '#DCFCE7' : ($diff < 0 ? '#FEE2E2' : '#F1F5F9');
                            
                            $typeText = '';
                            $typeBg = '';
                            $typeColor = '';
                            switch($h['type']) {
                                case 'in':
                                    $typeText = 'Stok Masuk';
                                    $typeBg = '#DCFCE7';
                                    $typeColor = '#166534';
                                    break;
                                case 'out':
                                    $typeText = 'Stok Keluar';
                                    $typeBg = '#FEE2E2';
                                    $typeColor = '#991B1B';
                                    break;
                                case 'adjustment':
                                    $typeText = 'Penyesuaian';
                                    $typeBg = '#FEF3C7';
                                    $typeColor = '#92400E';
                                    break;
                            }
                        ?>
                        <tr>
                            <td><?= sanitize(date('d/m/Y H:i:s', strtotime($h['created_at']))) ?></td>
                            <td><code><?= sanitize($h['product_sku']) ?></code></td>
                            <td><strong><?= sanitize($h['product_name']) ?></strong></td>
                            <td style="text-align: center; color: #64748B;"><?= sanitize($h['qty_before']) ?></td>
                            <td style="text-align: center;">
                                <span style="background-color: <?= $diffBg ?>; color: <?= $diffColor ?>; padding: 2px 6px; border-radius: 2px; font-weight: 600;">
                                    <?= sanitize($diffText) ?>
                                </span>
                            </td>
                            <td style="text-align: center; font-weight: 500;"><?= sanitize($h['qty_after']) ?></td>
                            <td style="text-align: center;">
                                <span style="background-color: <?= $typeBg ?>; color: <?= $typeColor ?>; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;">
                                    <?= sanitize($typeText) ?>
                                </span>
                            </td>
                            <td><?= sanitize($h['remarks']) ?></td>
                            <td><?= sanitize($h['user_name'] ? $h['user_name'] : 'System') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination Footer -->
    <?php if ($totalPages > 1): ?>
        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 16px; border-top: 1px solid #E2E8F0; margin-top: 16px;">
            <div style="color: #64748B;">
                Menampilkan <?= min($totalRecords, $offset + 1) ?> - <?= min($totalRecords, $offset + $limit) ?> dari <?= $totalRecords ?> log mutasi
            </div>
            <div style="display: flex; gap: 4px;">
                <?php if ($page > 1): ?>
                    <a href="<?= base_url('index.php?module=stock&page=' . ($page - 1) . ($search !== '' ? '&search=' . urlencode($search) : '')) ?>" class="btn btn-secondary btn-sm" style="height: 32px;">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                <?php else: ?>
                    <button class="btn btn-secondary btn-sm" style="height: 32px; opacity: 0.5; cursor: not-allowed;" disabled>
                        <i class="bi bi-chevron-left"></i>
                    </button>
                <?php endif; ?>
                
                <span class="btn btn-secondary btn-sm" style="height: 32px; cursor: default; background: #FFFFFF; border-color: #CBD5E1; color: #1E293B;">
                    Halaman <?= $page ?> / <?= $totalPages ?>
                </span>
                
                <?php if ($page < $totalPages): ?>
                    <a href="<?= base_url('index.php?module=stock&page=' . ($page + 1) . ($search !== '' ? '&search=' . urlencode($search) : '')) ?>" class="btn btn-secondary btn-sm" style="height: 32px;">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <button class="btn btn-secondary btn-sm" style="height: 32px; opacity: 0.5; cursor: not-allowed;" disabled>
                        <i class="bi bi-chevron-right"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
