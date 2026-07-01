<?php
// LT POS Reports Dashboard
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Laporan Penjualan & Stok - LT POS";
$extraCss = ['assets/css/reports.css'];
$extraJs = ['assets/js/reports.js'];

// Setup Date Range Filters
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Default to start of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d');

try {
    $db = db();
    
    // ==========================================
    // TAB 1: TRANSACTIONS HISTORY
    // ==========================================
    $txStmt = $db->prepare("
        SELECT t.*, u.name as cashier_name 
        FROM transactions t 
        JOIN users u ON t.created_by = u.id 
        WHERE DATE(t.created_at) BETWEEN :start AND :end 
        ORDER BY t.id DESC
    ");
    $txStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $transactions = $txStmt->fetchAll();
    
    // ==========================================
    // TAB 2: SALES SUMMARY & PROFIT
    // ==========================================
    // Total Sales count & total revenue
    $summaryStmt = $db->prepare("
        SELECT COUNT(*) as total_sales, COALESCE(SUM(total), 0) as total_revenue, 
               COALESCE(SUM(subtotal), 0) as total_subtotal, COALESCE(SUM(discount), 0) as total_discount, COALESCE(SUM(tax), 0) as total_tax
        FROM transactions 
        WHERE DATE(created_at) BETWEEN :start AND :end AND payment_status = 'paid'
    ");
    $summaryStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $salesSummary = $summaryStmt->fetch();
    
    // Cost of Goods Sold (COGS) to calculate profit
    $cogsStmt = $db->prepare("
        SELECT COALESCE(SUM(ti.cost_price * ti.qty), 0) as total_cogs
        FROM transaction_items ti
        JOIN transactions t ON ti.transaction_id = t.id
        WHERE DATE(t.created_at) BETWEEN :start AND :end AND t.payment_status = 'paid'
    ");
    $cogsStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $totalCogs = $cogsStmt->fetchColumn();
    $grossProfit = $salesSummary['total_revenue'] - $totalCogs;
    
    // ==========================================
    // TAB 3: TOP PRODUCTS
    // ==========================================
    $topStmt = $db->prepare("
        SELECT ti.sku, ti.name, SUM(ti.qty) as total_qty, SUM(ti.subtotal) as total_revenue 
        FROM transaction_items ti
        JOIN transactions t ON ti.transaction_id = t.id
        WHERE DATE(t.created_at) BETWEEN :start AND :end AND t.payment_status = 'paid'
        GROUP BY ti.product_id, ti.sku, ti.name 
        ORDER BY total_qty DESC 
        LIMIT 10
    ");
    $topStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $topProducts = $topStmt->fetchAll();
    
    // ==========================================
    // TAB 4: STOCK VALUE REPORT
    // ==========================================
    $stockList = $db->query("
        SELECT sku, name, cost_price, sell_price, stock_qty, 
               (cost_price * stock_qty) as total_cost, 
               (sell_price * stock_qty) as total_retail,
               ((sell_price - cost_price) * stock_qty) as potential_profit
        FROM products 
        ORDER BY stock_qty DESC
    ")->fetchAll();
    
    $totalAssetCost = 0;
    $totalAssetRetail = 0;
    foreach ($stockList as $stockItem) {
        $totalAssetCost += $stockItem['total_cost'];
        $totalAssetRetail += $stockItem['total_retail'];
    }
    $totalPotentialProfit = $totalAssetRetail - $totalAssetCost;

} catch (Exception $e) {
    writeLog('Reports', 'ERROR', "Failed to compile reports: " . $e->getMessage());
    $error = "Gagal memproses data laporan.";
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <h1>Laporan Aset & Penjualan</h1>
    
    <div style="display: flex; gap: 8px;">
        <a href="<?= base_url('index.php?module=reports&action=export_pdf&start_date=' . $startDate . '&end_date=' . $endDate . '&type=transactions') ?>" class="btn btn-danger btn-sm" id="exportPdfBtn" target="_blank">
            <i class="bi bi-file-pdf"></i> Export PDF
        </a>
        <a href="<?= base_url('index.php?module=reports&action=export_excel&start_date=' . $startDate . '&end_date=' . $endDate . '&type=transactions') ?>" class="btn btn-success btn-sm" id="exportExcelBtn">
            <i class="bi bi-file-excel"></i> Export Excel
        </a>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<!-- Filter Card -->
<div class="report-filters-card">
    <form action="" method="GET" style="display: flex; align-items: center; gap: 16px; width: 100%; flex-wrap: wrap;">
        <input type="hidden" name="module" value="reports">
        
        <div class="filter-inputs-group">
            <label for="start_date" class="form-label" style="margin-bottom: 0; font-weight: 600;">Dari Tanggal:</label>
            <input type="date" name="start_date" id="start_date" class="form-control" style="width: 140px; height: 32px; padding: 4px 8px;" value="<?= sanitize($startDate) ?>" required>
        </div>
        
        <div class="filter-inputs-group">
            <label for="end_date" class="form-label" style="margin-bottom: 0; font-weight: 600;">Sampai Tanggal:</label>
            <input type="date" name="end_date" id="end_date" class="form-control" style="width: 140px; height: 32px; padding: 4px 8px;" value="<?= sanitize($endDate) ?>" required>
        </div>
        
        <button type="submit" class="btn btn-primary btn-sm" style="height: 32px;">
            <i class="bi bi-filter"></i> Terapkan Filter
        </button>
    </form>
</div>

<!-- Tabs Navigation -->
<div class="reports-tabs">
    <button type="button" class="report-tab-btn active" data-tab="transactions">Riwayat Transaksi</button>
    <button type="button" class="report-tab-btn" data-tab="sales">Ringkasan Omset & Laba</button>
    <button type="button" class="report-tab-btn" data-tab="top_products">Produk Terlaris</button>
    <button type="button" class="report-tab-btn" data-tab="stock_value">Aset & Nilai Stok</button>
</div>

<!-- ======================================================= -->
<!-- TAB PANEL: TRANSACTIONS HISTORY -->
<!-- ======================================================= -->
<div class="report-panel active" id="panel-transactions">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Transaksi Kasir</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Waktu Transaksi</th>
                        <th>Kasir</th>
                        <th style="text-align: right;">Total Belanja</th>
                        <th>Metode Bayar</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Sync</th>
                        <th style="text-align: center; width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #64748B;">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><strong><?= sanitize($t['invoice_no']) ?></strong></td>
                                <td><?= sanitize(date('d/m/Y H:i:s', strtotime($t['created_at']))) ?></td>
                                <td><?= sanitize($t['cashier_name']) ?></td>
                                <td style="text-align: right; font-weight: bold;"><?= formatRupiah($t['total']) ?></td>
                                <td><?= strtoupper(sanitize($t['payment_method'])) ?></td>
                                <td style="text-align: center;">
                                    <span style="color: #166534; background-color: #DCFCE7; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;">Lunas</span>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($t['sync_status'] === 'synced'): ?>
                                        <span style="color: #166534; background-color: #DCFCE7; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;"><i class="bi bi-cloud-check"></i> OK</span>
                                    <?php else: ?>
                                        <span style="color: #92400E; background-color: #FEF3C7; padding: 2px 6px; border-radius: 2px; font-weight: 500; font-size: 10px;"><i class="bi bi-cloud-arrow-up"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="window.open('<?= base_url('index.php?module=transactions&action=receipt&id=' . $t['id']) ?>', 'ReceiptPrint', 'width=380,height=600,menubar=no,toolbar=no,location=no,status=no')">
                                        <i class="bi bi-printer"></i> Struk
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- TAB PANEL: SALES SUMMARY -->
<!-- ======================================================= -->
<div class="report-panel" id="panel-sales">
    <div class="summary-widgets-row">
        <div class="summary-widget-card">
            <span class="widget-title">Jumlah Transaksi</span>
            <span class="widget-value"><?= number_format($salesSummary['total_sales'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-widget-card" style="border-left: 4px solid #3B82F6;">
            <span class="widget-title">Total Pendapatan (Omset)</span>
            <span class="widget-value" style="color: #2563EB;"><?= formatRupiah($salesSummary['total_revenue']) ?></span>
        </div>
        <div class="summary-widget-card" style="border-left: 4px solid #EF4444;">
            <span class="widget-title">Harga Pokok Penjualan (HPP)</span>
            <span class="widget-value" style="color: #DC2626;"><?= formatRupiah($totalCogs) ?></span>
        </div>
        <div class="summary-widget-card" style="border-left: 4px solid #22C55E;">
            <span class="widget-title">Laba Kotor</span>
            <span class="widget-value" style="color: #16A34A;"><?= formatRupiah($grossProfit) ?></span>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Rincian Perhitungan Laba</h3>
        </div>
        <table class="table">
            <tbody>
                <tr>
                    <td>Total Subtotal Item (Sebelum Diskon/Pajak)</td>
                    <td style="text-align: right;"><?= formatRupiah($salesSummary['total_subtotal']) ?></td>
                </tr>
                <tr>
                    <td>(-) Total Diskon Diberikan</td>
                    <td style="text-align: right; color: #DC2626;">-<?= formatRupiah($salesSummary['total_discount']) ?></td>
                </tr>
                <tr>
                    <td>(+) Total Pajak Terkumpul</td>
                    <td style="text-align: right; color: #16A34A;">+<?= formatRupiah($salesSummary['total_tax']) ?></td>
                </tr>
                <tr style="font-weight: 700; border-top: 2px solid #E2E8F0; font-size: 13px;">
                    <td>TOTAL PENDAPATAN (OMSET BERSIH)</td>
                    <td style="text-align: right;"><?= formatRupiah($salesSummary['total_revenue']) ?></td>
                </tr>
                <tr style="color: #64748B;">
                    <td>(-) Total Modal Barang Terjual (HPP / COGS)</td>
                    <td style="text-align: right; color: #DC2626;">-<?= formatRupiah($totalCogs) ?></td>
                </tr>
                <tr style="font-weight: 700; border-top: 2px solid #E2E8F0; font-size: 14px; background-color: #F8FAFC;">
                    <td style="color: #166534;">ESTIMASI LABA KOTOR</td>
                    <td style="text-align: right; color: #166534;"><?= formatRupiah($grossProfit) ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================= -->
<!-- TAB PANEL: TOP PRODUCTS -->
<!-- ======================================================= -->
<div class="report-panel" id="panel-top_products">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">10 Produk dengan Penjualan Terbanyak</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th style="width: 80px; text-align: center;">Peringkat</th>
                        <th>SKU</th>
                        <th>Nama Produk</th>
                        <th style="text-align: center; width: 150px;">Kuantitas Terjual</th>
                        <th style="text-align: right; width: 200px;">Total Penjualan Kotor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topProducts)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #64748B;">Belum ada penjualan barang pada periode ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php $rank = 1; foreach ($topProducts as $top): ?>
                            <tr>
                                <td style="text-align: center; font-weight: bold;">#<?= $rank++ ?></td>
                                <td><code><?= sanitize($top['sku']) ?></code></td>
                                <td><strong><?= sanitize($top['name']) ?></strong></td>
                                <td style="text-align: center; font-weight: 600;"><?= sanitize($top['total_qty']) ?></td>
                                <td style="text-align: right; font-weight: bold;"><?= formatRupiah($top['total_revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- TAB PANEL: STOCK VALUE REPORT -->
<!-- ======================================================= -->
<div class="report-panel" id="panel-stock_value">
    <div class="summary-widgets-row">
        <div class="summary-widget-card" style="border-left: 4px solid #64748B;">
            <span class="widget-title">Aset Modal (HPP Gudang)</span>
            <span class="widget-value" style="color: #475569;"><?= formatRupiah($totalAssetCost) ?></span>
        </div>
        <div class="summary-widget-card" style="border-left: 4px solid #3B82F6;">
            <span class="widget-title">Nilai Jual (Retail Gudang)</span>
            <span class="widget-value" style="color: #2563EB;"><?= formatRupiah($totalAssetRetail) ?></span>
        </div>
        <div class="summary-widget-card" style="border-left: 4px solid #22C55E;">
            <span class="widget-title">Potensi Laba Bersih</span>
            <span class="widget-value" style="color: #16A34A;"><?= formatRupiah($totalPotentialProfit) ?></span>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Nilai Aset Stok per Produk</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Nama Produk</th>
                        <th style="text-align: center;">Jumlah Stok</th>
                        <th style="text-align: right;">Harga Modal</th>
                        <th style="text-align: right;">Harga Jual</th>
                        <th style="text-align: right;">Total Nilai Modal</th>
                        <th style="text-align: right;">Total Nilai Jual</th>
                        <th style="text-align: right;">Potensi Keuntungan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stockList)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #64748B;">Belum ada data produk terdaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stockList as $item): ?>
                            <tr>
                                <td><code><?= sanitize($item['sku']) ?></code></td>
                                <td><strong><?= sanitize($item['name']) ?></strong></td>
                                <td style="text-align: center; font-weight: bold;"><?= sanitize($item['stock_qty']) ?></td>
                                <td style="text-align: right;"><?= formatRupiah($item['cost_price']) ?></td>
                                <td style="text-align: right;"><?= formatRupiah($item['sell_price']) ?></td>
                                <td style="text-align: right; color: #475569;"><?= formatRupiah($item['total_cost']) ?></td>
                                <td style="text-align: right; color: #2563EB; font-weight: 500;"><?= formatRupiah($item['total_retail']) ?></td>
                                <td style="text-align: right; color: #16A34A; font-weight: bold;"><?= formatRupiah($item['potential_profit']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
