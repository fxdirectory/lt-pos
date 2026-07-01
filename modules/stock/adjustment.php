<?php
// LT POS Stock Adjustment Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Penyesuaian Stok - LT POS";

try {
    $db = db();
    $products = $db->query("SELECT id, name, sku, stock_qty FROM products WHERE status = 1 ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    writeLog('Stock', 'ERROR', "Failed to load products for stock adjustment: " . $e->getMessage());
    $products = [];
}
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Penyesuaian Stok (Stock Opname)</h1>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=stock&action=save') ?>" method="POST" autocomplete="off">
        <input type="hidden" name="type" value="adjustment">
        
        <div class="form-group">
            <label for="product_id" class="form-label">Pilih Produk <span style="color: red;">*</span></label>
            <select name="product_id" id="product_id" class="form-control" required autofocus>
                <option value="">-- Pilih Produk --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" data-stock="<?= $p['stock_qty'] ?>">
                        <?= sanitize($p['sku']) ?> - <?= sanitize($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label">Stok Tercatat Sistem</label>
                <input type="text" id="system_qty" class="form-control" style="background-color: #F1F5F9; cursor: not-allowed;" value="-" disabled>
            </div>
            
            <div class="form-group">
                <label for="qty" class="form-label">Stok Fisik Sebenarnya <span style="color: red;">*</span></label>
                <input type="number" name="qty" id="qty" class="form-control" placeholder="Masukkan kuantitas fisik riil" min="0" required>
            </div>
        </div>
        
        <div class="form-group">
            <label for="remarks" class="form-label">Keterangan / Alasan Penyesuaian <span style="color: red;">*</span></label>
            <textarea name="remarks" id="remarks" class="form-control" placeholder="Contoh: Selisih stok opname akhir bulan, koreksi kesalahan input" required></textarea>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-warning">
                <i class="bi bi-sliders"></i> Sesuaikan Stok
            </button>
            <a href="<?= base_url('index.php?module=stock') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

<!-- Dynamic current stock display script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productSelect = document.getElementById('product_id');
    const systemQtyInput = document.getElementById('system_qty');
    
    productSelect.addEventListener('change', function() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        if (selectedOption && selectedOption.value !== "") {
            const stock = selectedOption.getAttribute('data-stock');
            systemQtyInput.value = stock;
        } else {
            systemQtyInput.value = "-";
        }
    });
});
</script>
