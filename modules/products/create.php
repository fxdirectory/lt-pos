<?php
// LT POS Create Product Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Tambah Produk - LT POS";

try {
    $db = db();
    $categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    writeLog('Products', 'ERROR', "Failed to load categories for create form: " . $e->getMessage());
    $categories = [];
}
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Tambah Produk Baru</h1>
</div>

<div class="card" style="max-width: 700px;">
    <form action="<?= base_url('index.php?module=products&action=save') ?>" method="POST" autocomplete="off">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="sku" class="form-label">SKU <span style="color: red;">*</span></label>
                <input type="text" name="sku" id="sku" class="form-control" placeholder="Contoh: PRD0001" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="barcode" class="form-label">Barcode (EAN/UPC)</label>
                <input type="text" name="barcode" id="barcode" class="form-control" placeholder="Scan barcode barang (opsional)">
            </div>
        </div>
        
        <div class="form-group">
            <label for="name" class="form-label">Nama Produk <span style="color: red;">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama produk lengkap" required>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="category_id" class="form-label">Kategori</label>
                <select name="category_id" id="category_id" class="form-control">
                    <option value="">-- Tanpa Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= sanitize($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="status" class="form-label">Status Produk</label>
                <select name="status" id="status" class="form-control">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="cost_price" class="form-label">Harga Modal (Rp) <span style="color: red;">*</span></label>
                <input type="number" name="cost_price" id="cost_price" class="form-control" placeholder="0" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="sell_price" class="form-label">Harga Jual (Rp) <span style="color: red;">*</span></label>
                <input type="number" name="sell_price" id="sell_price" class="form-control" placeholder="0" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="stock_qty" class="form-label">Stok Awal</label>
                <input type="number" name="stock_qty" id="stock_qty" class="form-control" placeholder="0" min="0" value="0">
            </div>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan Produk
            </button>
            <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
