<?php
// LT POS Transaction Page (POS UI)
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkAuth();

$pageTitle = "Transaksi POS - LT POS";
$extraCss = ['assets/css/transaction.css'];
$extraJs = ['assets/js/transaction.js'];

try {
    $db = db();
    
    // Fetch all active products
    $stmt = $db->query("
        SELECT id, sku, barcode, name, cost_price, sell_price, stock_qty, status 
        FROM products 
        WHERE status = 1 
        ORDER BY name ASC
    ");
    $activeProducts = $stmt->fetchAll();
    
    // Fetch tax settings (e.g. 10%)
    $taxRateSetting = getSetting('shop_tax', '0');
    
} catch (Exception $e) {
    writeLog('POS', 'ERROR', "Failed to load POS data: " . $e->getMessage());
    $activeProducts = [];
    $taxRateSetting = '0';
    $error = "Gagal memuat data kasir.";
}
?>

<!-- Pass DB variables directly to Javascript -->
<script>
    window.posProductsData = <?= json_encode($activeProducts) ?>;
    window.posTaxRate = <?= json_encode($taxRateSetting) ?>;
    window.posSaveUrl = <?= json_encode(base_url('index.php?module=transactions&action=save')) ?>;
    window.posReceiptUrl = <?= json_encode(base_url('index.php?module=transactions&action=receipt')) ?>;
</script>

<div style="margin-bottom: 16px;">
    <h1>Transaksi POS</h1>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<div class="pos-container">
    <!-- Left Column: Product Grid -->
    <div class="pos-products-column">
        <div class="pos-search-bar">
            <div style="position: relative; flex: 1; display: flex; gap: 8px;">
                <input type="text" id="posSearch" class="pos-search-input" placeholder="Cari nama barang, SKU, atau scan barcode..." autofocus autocomplete="off">
                <div id="posSuggestions" class="pos-suggestions-box"></div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" style="height: 40px; margin: 0;"><i class="bi bi-upc-scan"></i> Scan</button>
        </div>
        
        <div class="pos-products-grid" id="productsGrid">
            <!-- Rendered by JS -->
        </div>
    </div>
    
    <!-- Right Column: Cart & Checkout -->
    <div class="pos-cart-column">
        <div class="pos-cart-header">
            <span class="pos-cart-title"><i class="bi bi-cart3"></i> Keranjang Belanja</span>
            <span style="color: #64748B; font-weight: 500;">Kasir: <?= sanitize($_SESSION['name'] ?? $_SESSION['username']) ?></span>
        </div>
        
        <div class="pos-cart-list" id="cartList">
            <!-- Rendered by JS -->
        </div>
        
        <!-- POS Summary Calculator Panel -->
        <div class="pos-summary-panel">
            <div class="summary-row">
                <span style="color: #64748B;">Subtotal</span>
                <span id="summarySubtotal" style="font-weight: 500;">Rp 0</span>
            </div>
            
            <div class="summary-row" style="align-items: center; margin-top: 4px;">
                <span style="color: #64748B;">Diskon (Nominal)</span>
                <input type="number" id="discountInput" class="form-control" placeholder="0" style="width: 120px; height: 28px; padding: 4px; font-size: 11px; text-align: right;" min="0">
            </div>
            
            <div class="summary-row" style="margin-top: 4px;">
                <span style="color: #64748B;">Pajak (<?= sanitize($taxRateSetting) ?>%)</span>
                <span id="summaryTax" style="font-weight: 500;">Rp 0</span>
            </div>
            
            <div class="summary-row summary-total">
                <span>TOTAL AKHIR</span>
                <span id="summaryTotal">Rp 0</span>
            </div>
            
            <!-- Cash Change Row -->
            <div class="summary-row" id="changeRow" style="display: none; border-top: 1px dashed #CBD5E1; padding-top: 8px; margin-top: 4px;">
                <span style="color: #64748B; font-weight: 600;">Kembalian</span>
                <span id="summaryChange" style="font-weight: 700; color: #166534;">Rp 0</span>
            </div>
        </div>
        
        <!-- POS Payment Method Section -->
        <div class="payment-section">
            <label class="form-label" style="margin-bottom: 4px;">Metode Pembayaran</label>
            <div class="payment-methods">
                <button type="button" class="pay-method-btn active" data-method="cash">
                    <i class="bi bi-cash"></i> Cash
                </button>
                <button type="button" class="pay-method-btn" data-method="qris">
                    <i class="bi bi-qr-code"></i> QRIS
                </button>
                <button type="button" class="pay-method-btn" data-method="transfer">
                    <i class="bi bi-bank"></i> Transfer
                </button>
            </div>
            
            <!-- Cash paid input -->
            <div id="cashInputGroup" class="form-group" style="margin-bottom: 0;">
                <label for="amountPaid" class="form-label">Uang Bayar (Rp) <span style="color: red;">*</span></label>
                <input type="number" id="amountPaid" class="form-control" placeholder="Masukkan jumlah uang tunai" min="0">
                <small id="cashWarning" style="color: #EF4444; display: none; margin-top: 4px; font-weight: 500;">
                    <i class="bi bi-exclamation-triangle-fill"></i> Uang bayar kurang!
                </small>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="notes" class="form-label">Catatan Transaksi</label>
                <input type="text" id="notes" class="form-control" placeholder="Catatan opsional (misal: bungkus kresek)">
            </div>
            
            <button type="button" class="checkout-btn" id="checkoutBtn" disabled>
                <i class="bi bi-check-circle-fill"></i> Simpan Transaksi
            </button>
        </div>
    </div>
</div>
