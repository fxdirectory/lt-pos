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
    $qrisImageSetting = getSetting('payment_qris_image', '');
    $transferBankSetting = getSetting('payment_transfer_bank', '');
    
} catch (Exception $e) {
    writeLog('POS', 'ERROR', "Failed to load POS data: " . $e->getMessage());
    $activeProducts = [];
    $taxRateSetting = '0';
    $qrisImageSetting = '';
    $transferBankSetting = '';
    $error = "Gagal memuat data kasir.";
}
?>

<!-- Pass DB variables directly to Javascript -->
<script>
    window.posProductsData = <?= json_encode($activeProducts) ?>;
    window.posTaxRate = <?= json_encode($taxRateSetting) ?>;
    window.posSaveUrl = <?= json_encode(base_url('index.php?module=transactions&action=save')) ?>;
    window.posReceiptUrl = <?= json_encode(base_url('index.php?module=transactions&action=receipt')) ?>;
    window.posQrisImage = <?= json_encode(!empty($qrisImageSetting) ? base_url($qrisImageSetting) : '') ?>;
    window.posTransferBank = <?= json_encode($transferBankSetting) ?>;
</script>

<div style="margin-bottom: 16px;">
    <h1>Transaksi POS</h1>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<!-- VIEW 1: POS MAIN SCREEN (Cari Produk & Keranjang) -->
<div id="posMainView" class="pos-view">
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
        
        <!-- Right Column: Cart List & Next Button -->
        <div class="pos-cart-column">
            <div class="pos-cart-header">
                <span class="pos-cart-title"><i class="bi bi-cart3"></i> Keranjang Belanja</span>
                <span style="color: #64748B; font-weight: 500;">Kasir: <?= sanitize($_SESSION['name'] ?? $_SESSION['username']) ?></span>
            </div>
            
            <div class="pos-cart-list" id="cartList">
                <!-- Rendered by JS -->
            </div>
            
            <!-- POS Summary panel (Brief) -->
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
                    <span style="color: #64748B;">Potongan Diskon</span>
                    <span id="summaryDiscount" style="font-weight: 500; color: #EF4444;">Rp 0</span>
                </div>
                
                <div class="summary-row" style="margin-top: 4px;">
                    <span style="color: #64748B;">Pajak (<?= sanitize($taxRateSetting) ?>%)</span>
                    <span id="summaryTax" style="font-weight: 500;">Rp 0</span>
                </div>
                
                <div class="summary-row summary-total">
                    <span>TOTAL AKHIR</span>
                    <span id="summaryTotal">Rp 0</span>
                </div>
            </div>
            
            <button type="button" class="checkout-btn" id="nextToPayBtn" disabled style="background-color: #3B82F6;">
                Lanjutkan ke Pembayaran <i class="bi bi-arrow-right-short" style="font-size: 16px;"></i>
            </button>
        </div>
    </div>
</div>

<!-- VIEW 2: SUMMARY & PAYMENT SELECTION -->
<div id="posPaymentView" class="pos-view" style="display: none;">
    <div class="pos-container">
        <!-- Left Column: Checkout Cart Summary -->
        <div class="pos-cart-column" style="flex: 1;">
            <div class="pos-cart-header" style="border-bottom: 1px solid #E2E8F0; padding-bottom: 12px; margin-bottom: 12px;">
                <span class="pos-cart-title"><i class="bi bi-receipt"></i> Rincian Belanja</span>
            </div>
            
            <div id="paymentSummaryList" style="flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; margin-bottom: 16px; padding-right: 4px;">
                <!-- Rendered by JS -->
            </div>
            
            <div class="pos-summary-panel" style="background-color: #F8FAFC; padding: 12px; border-radius: 2px;">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span id="paySubtotal">Rp 0</span>
                </div>
                <div class="summary-row" style="color: #EF4444;">
                    <span>Potongan Diskon</span>
                    <span id="payDiscount">-Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Pajak (<?= sanitize($taxRateSetting) ?>%)</span>
                    <span id="payTax">Rp 0</span>
                </div>
                <div class="summary-row summary-total" style="font-size: 16px; border-top: 1px dashed #CBD5E1; padding-top: 12px;">
                    <span>TOTAL AKHIR</span>
                    <span id="payTotal" style="color: #1E293B;">Rp 0</span>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Select Payment Method & Process -->
        <div class="pos-cart-column" style="flex: 1.2;">
            <div class="pos-cart-header" style="border-bottom: 1px solid #E2E8F0; padding-bottom: 12px; margin-bottom: 12px;">
                <span class="pos-cart-title"><i class="bi bi-wallet2"></i> Pembayaran</span>
            </div>
            
            <div class="payment-section" style="border-top: none; padding-top: 0; display: flex; flex-direction: column; gap: 12px;">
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
                
                <!-- QRIS info block -->
                <div id="qrisInputGroup" class="form-group" style="display: none; background: #F8FAFC; border: 1px solid #E2E8F0; padding: 12px; border-radius: 2px;">
                    <label class="form-label" style="color: #0369A1; font-weight: 600; margin-bottom: 4px;"><i class="bi bi-qr-code-scan"></i> Pembayaran QRIS</label>
                    <div style="text-align: center; margin-top: 8px;">
                        <img id="qrisImageEl" src="" alt="QRIS QR Code" style="max-height: 180px; display: none; margin: 0 auto; border: 1px solid #CBD5E1; border-radius: 4px; padding: 4px; background: #FFF;">
                        <div id="qrisImageEmpty" style="font-size: 11px; color: #EF4444; font-weight: 600; display: none; padding: 12px 0;">
                            <i class="bi bi-exclamation-triangle-fill"></i> Gambar QRIS belum diunggah.
                        </div>
                        <p style="font-size: 10px; color: #64748B; margin-top: 8px; margin-bottom: 0;">Scan QR Code di atas menggunakan dompet digital Anda.</p>
                    </div>
                </div>
                
                <!-- Transfer info block -->
                <div id="transferInputGroup" class="form-group" style="display: none; background: #F8FAFC; border: 1px solid #E2E8F0; padding: 12px; border-radius: 2px;">
                    <label class="form-label" style="color: #0F766E; font-weight: 600; margin-bottom: 4px;"><i class="bi bi-bank"></i> Transfer Bank</label>
                    <div style="margin-top: 8px;">
                        <div id="transferBankText" style="font-weight: 600; font-size: 11px; color: #1E293B; background: #FFF; border: 1px solid #CBD5E1; padding: 8px; border-radius: 2px; text-align: center; white-space: pre-wrap;"></div>
                        <div id="transferBankEmpty" style="font-size: 11px; color: #EF4444; font-weight: 600; display: none; padding: 4px 0; text-align: center;">
                            <i class="bi bi-exclamation-triangle-fill"></i> Rekening bank belum diatur.
                        </div>
                        <p style="font-size: 10px; color: #64748B; margin-top: 8px; margin-bottom: 0;">Silakan transfer pembayaran ke rekening di atas.</p>
                    </div>
                </div>
                
                <!-- Cash Change Row -->
                <div class="summary-row" id="changeRow" style="display: none; border-top: 1px dashed #CBD5E1; padding-top: 8px; margin-top: 4px;">
                    <span style="color: #64748B; font-weight: 600;">Kembalian</span>
                    <span id="summaryChange" style="font-weight: 700; color: #166534; font-size: 14px;">Rp 0</span>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="notes" class="form-label">Catatan Transaksi</label>
                    <input type="text" id="notes" class="form-control" placeholder="Catatan opsional (misal: bungkus kresek)">
                </div>
                
                <div style="display: flex; gap: 8px; margin-top: 16px;">
                    <button type="button" class="btn btn-secondary" id="backToCartBtn" style="flex: 1; height: 44px;">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </button>
                    <button type="button" class="checkout-btn" id="checkoutBtn" disabled style="flex: 2; height: 44px; margin-top: 0;">
                        <i class="bi bi-check-circle-fill"></i> Proses & Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- VIEW 3: TRANSACTION SUCCESS DETAILS -->
<div id="posSuccessView" class="pos-view" style="display: none;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div class="card" style="text-align: center; padding: 32px 24px; border: 1px solid #DCFCE7; background-color: #F8FAFC;">
            <div style="color: #22C55E; font-size: 48px; margin-bottom: 12px;">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <h2 style="color: #166534; margin-bottom: 4px;">Transaksi Berhasil!</h2>
            <p style="color: #475569; margin-bottom: 24px;">Transaksi telah disimpan di database dan siap untuk disinkronkan.</p>
            
            <div style="text-align: left; background-color: #FFFFFF; border: 1px solid #E2E8F0; padding: 16px; border-radius: 2px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 8px; margin-bottom: 12px; font-size: 11px;">
                    <div>
                        <strong>No. Nota:</strong> <span id="successInvoiceNo">-</span><br>
                        <strong>Tanggal:</strong> <span id="successDateTime">-</span>
                    </div>
                    <div style="text-align: right;">
                        <strong>Kasir:</strong> <span id="successCashierName">-</span><br>
                        <strong>Metode:</strong> <span id="successPaymentMethod" style="text-transform: uppercase;">-</span>
                    </div>
                </div>
                
                <!-- Success items table -->
                <div style="font-size: 11px; margin-bottom: 12px; max-height: 150px; overflow-y: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 1px solid #CBD5E1; color: #475569; font-weight: 600;">
                                <th style="text-align: left; padding: 4px 0;">Item</th>
                                <th style="text-align: center; padding: 4px 0; width: 60px;">Qty</th>
                                <th style="text-align: right; padding: 4px 0; width: 100px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="successItemsList">
                            <!-- Injected by JS -->
                        </tbody>
                    </table>
                </div>
                
                <div style="border-top: 1px dashed #CBD5E1; padding-top: 8px; font-size: 11px; display: flex; flex-direction: column; gap: 4px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">Subtotal</span>
                        <span id="successSubtotal">Rp 0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: #EF4444;">
                        <span>Diskon</span>
                        <span id="successDiscount">-Rp 0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748B;">Pajak</span>
                        <span id="successTax">Rp 0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 13px; border-top: 1px solid #E2E8F0; padding-top: 4px;">
                        <span>TOTAL AKHIR</span>
                        <span id="successTotal">Rp 0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: 500; margin-top: 4px;">
                        <span style="color: #64748B;">Bayar</span>
                        <span id="successAmountPaid">Rp 0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: 600; color: #166534;">
                        <span>Kembali</span>
                        <span id="successChange">Rp 0</span>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 12px; justify-content: center;">
                <button type="button" class="btn btn-secondary" id="successPrintBtn" style="height: 44px; padding: 0 24px;">
                    <i class="bi bi-printer"></i> Cetak Struk
                </button>
                <button type="button" class="btn btn-primary" id="successNewTxBtn" style="height: 44px; padding: 0 24px; background-color: #22C55E; border-color: #22C55E;">
                    <i class="bi bi-plus-circle"></i> Transaksi Kembali
                </button>
            </div>
        </div>
    </div>
</div>
