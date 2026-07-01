<?php
// LT POS Stock Out Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Stok Keluar - LT POS";

try {
    $db = db();
    $products = $db->query("SELECT id, name, sku, stock_qty FROM products WHERE status = 1 ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    writeLog('Stock', 'ERROR', "Failed to load products for stock out: " . $e->getMessage());
    $products = [];
}
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Stok Keluar (Pengurangan)</h1>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=stock&action=save') ?>" method="POST" autocomplete="off" id="stockOutForm">
        <input type="hidden" name="type" value="out">
        
        <div class="form-group">
            <label for="product_id" class="form-label">Pilih Produk <span style="color: red;">*</span></label>
            <select name="product_id" id="product_id" class="form-control" required autofocus>
                <option value="">-- Pilih Produk --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" data-stock="<?= $p['stock_qty'] ?>">
                        <?= sanitize($p['sku']) ?> - <?= sanitize($p['name']) ?> (Stok: <?= sanitize($p['stock_qty']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="qty" class="form-label">Jumlah Keluar <span style="color: red;">*</span></label>
            <input type="number" name="qty" id="qty" class="form-control" placeholder="Masukkan kuantitas pengurangan stok" min="1" required>
            <small id="stockWarning" style="color: #EF4444; display: none; margin-top: 4px;">
                <i class="bi bi-exclamation-triangle-fill"></i> Jumlah keluar melebihi stok yang tersedia saat ini!
            </small>
        </div>
        
        <div class="form-group">
            <label for="remarks" class="form-label">Keterangan / Catatan <span style="color: red;">*</span></label>
            <textarea name="remarks" id="remarks" class="form-control" placeholder="Contoh: Barang kadaluwarsa, Rusak di gudang, Retur ke supplier" required></textarea>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-danger" id="submitBtn">
                <i class="bi bi-dash-square"></i> Kurangi Stok
            </button>
            <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

<!-- Client-side validation helper to prevent negative stocks -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productSelect = document.getElementById('product_id');
    const qtyInput = document.getElementById('qty');
    const warning = document.getElementById('stockWarning');
    const submitBtn = document.getElementById('submitBtn');
    
    function validateQty() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        if (!selectedOption || selectedOption.value === "") {
            warning.style.display = 'none';
            submitBtn.disabled = false;
            return;
        }
        
        const currentStock = parseInt(selectedOption.getAttribute('data-stock') || '0', 10);
        const qtyVal = parseInt(qtyInput.value || '0', 10);
        
        if (qtyVal > currentStock) {
            warning.style.display = 'block';
            // We can prevent submission, or let it slide depending on business rule.
            // Let's prevent negative stocks for safety.
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            submitBtn.style.cursor = 'not-allowed';
        } else {
            warning.style.display = 'none';
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
        }
    }
    
    productSelect.addEventListener('change', validateQty);
    qtyInput.addEventListener('input', validateQty);
});
</script>
