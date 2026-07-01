<?php
// LT POS Edit Product Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$id = intval($_GET['id'] ?? 0);

try {
    $db = db();
    
    // Fetch product details
    $stmt = $db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        setFlashToast("Produk tidak ditemukan.", "error");
        redirect(base_url('index.php?module=products'));
    }
    
    // Fetch categories
    $categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
    
} catch (Exception $e) {
    writeLog('Products', 'ERROR', "Failed to load edit form for product ID {$id}: " . $e->getMessage());
    setFlashToast("Gagal memproses data.", "error");
    redirect(base_url('index.php?module=products'));
}

$pageTitle = "Edit Produk - LT POS";
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Edit Produk</h1>
</div>

<div class="card" style="max-width: 700px;">
    <form action="<?= base_url('index.php?module=products&action=save&id=' . $product['id']) ?>" method="POST" autocomplete="off">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="sku" class="form-label">SKU <span style="color: red;">*</span></label>
                <input type="text" name="sku" id="sku" class="form-control" placeholder="Contoh: PRD0001" value="<?= sanitize($product['sku']) ?>" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="barcode" class="form-label">Barcode (EAN/UPC)</label>
                <input type="text" name="barcode" id="barcode" class="form-control" placeholder="Scan barcode barang (opsional)" value="<?= sanitize($product['barcode']) ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="name" class="form-label">Nama Produk <span style="color: red;">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama produk" value="<?= sanitize($product['name']) ?>" required>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="category_id" class="form-label">Kategori</label>
                <select name="category_id" id="category_id" class="form-control">
                    <option value="">-- Tanpa Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="status" class="form-label">Status Produk</label>
                <select name="status" id="status" class="form-control">
                    <option value="1" <?= $product['status'] === 1 ? 'selected' : '' ?>>Aktif</option>
                    <option value="0" <?= $product['status'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="cost_price" class="form-label">Harga Modal (Rp) <span style="color: red;">*</span></label>
                <input type="number" name="cost_price" id="cost_price" class="form-control" placeholder="0" value="<?= sanitize($product['cost_price']) ?>" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="sell_price" class="form-label">Harga Jual (Rp) <span style="color: red;">*</span></label>
                <input type="number" name="sell_price" id="sell_price" class="form-control" placeholder="0" value="<?= sanitize($product['sell_price']) ?>" min="0" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Stok Saat Ini (Hanya Baca)</label>
                <input type="text" class="form-control" style="background-color: #F1F5F9; cursor: not-allowed;" value="<?= sanitize($product['stock_qty']) ?>" disabled>
                <small style="color: #64748B;">Untuk merubah stok, silakan gunakan menu <a href="<?= base_url('index.php?module=stock') ?>" style="color: #64748B; text-decoration: underline;">Mutasi Stok</a>.</small>
            </div>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Perbarui Produk
            </button>
            <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
