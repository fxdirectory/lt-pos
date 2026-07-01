<?php
// LT POS Stock In Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Stok Masuk - LT POS";

try {
    $db = db();
    $products = $db->query("SELECT id, name, sku, stock_qty FROM products WHERE status = 1 ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    writeLog('Stock', 'ERROR', "Failed to load products for stock in: " . $e->getMessage());
    $products = [];
}
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Stok Masuk (Penambahan)</h1>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=stock&action=save') ?>" method="POST" autocomplete="off">
        <input type="hidden" name="type" value="in">
        
        <div class="form-group">
            <label for="product_id" class="form-label">Pilih Produk <span style="color: red;">*</span></label>
            <select name="product_id" id="product_id" class="form-control" required autofocus>
                <option value="">-- Pilih Produk --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>">
                        <?= sanitize($p['sku']) ?> - <?= sanitize($p['name']) ?> (Stok: <?= sanitize($p['stock_qty']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="qty" class="form-label">Jumlah Masuk <span style="color: red;">*</span></label>
            <input type="number" name="qty" id="qty" class="form-control" placeholder="Masukkan kuantitas penambahan stok" min="1" required>
        </div>
        
        <div class="form-group">
            <label for="remarks" class="form-label">Keterangan / Catatan</label>
            <textarea name="remarks" id="remarks" class="form-control" placeholder="Contoh: Pembelian dari Supplier X, Restock bulanan (opsional)"></textarea>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-plus-square"></i> Tambah Stok
            </button>
            <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
