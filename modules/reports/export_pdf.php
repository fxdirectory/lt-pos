<?php
// LT POS Export Report to PDF (DomPDF)
// Version: 1.0

use Dompdf\Dompdf;
use Dompdf\Options;

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$type = $_GET['type'] ?? 'transactions';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

try {
    $db = db();
    
    // Retrieve data based on type
    $htmlContent = '';
    $title = '';
    
    switch ($type) {
        // ==============================================
        // TRANSACTIONS HISTORY
        // ==============================================
        case 'transactions':
            $title = 'Laporan Riwayat Transaksi';
            $stmt = $db->prepare("
                SELECT t.invoice_no, t.created_at, u.name as cashier_name, t.total, t.payment_method, t.sync_status 
                FROM transactions t 
                JOIN users u ON t.created_by = u.id 
                WHERE DATE(t.created_at) BETWEEN :start AND :end 
                ORDER BY t.id DESC
            ");
            $stmt->execute([':start' => $startDate, ':end' => $endDate]);
            $rows = $stmt->fetchAll();
            
            $tbody = '';
            $grandTotal = 0;
            if (empty($rows)) {
                $tbody = '<tr><td colspan="6" style="text-align:center;">Tidak ada data transaksi.</td></tr>';
            } else {
                foreach ($rows as $row) {
                    $grandTotal += $row['total'];
                    $tbody .= '<tr>';
                    $tbody .= '<td>' . sanitize($row['invoice_no']) . '</td>';
                    $tbody .= '<td>' . sanitize(date('d-m-Y H:i', strtotime($row['created_at']))) . '</td>';
                    $tbody .= '<td>' . sanitize($row['cashier_name']) . '</td>';
                    $tbody .= '<td class="text-right">' . formatRupiah($row['total']) . '</td>';
                    $tbody .= '<td class="text-center">' . strtoupper(sanitize($row['payment_method'])) . '</td>';
                    $tbody .= '<td class="text-center">' . ($row['sync_status'] === 'synced' ? 'Synced' : 'Pending') . '</td>';
                    $tbody .= '</tr>';
                }
                $tbody .= '<tr class="bold bg-light">';
                $tbody .= '<td colspan="3" class="text-right">TOTAL PENDAPATAN</td>';
                $tbody .= '<td class="text-right">' . formatRupiah($grandTotal) . '</td>';
                $tbody .= '<td colspan="2"></td>';
                $tbody .= '</tr>';
            }
            
            $htmlContent = '
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Waktu</th>
                            <th>Kasir</th>
                            <th class="text-right">Total Belanja</th>
                            <th class="text-center">Pembayaran</th>
                            <th class="text-center">Sync Status</th>
                        </tr>
                    </thead>
                    <tbody>' . $tbody . '</tbody>
                </table>
            ';
            break;
            
        // ==============================================
        // SALES SUMMARY (OMSET & LABA)
        // ==============================================
        case 'sales':
            $title = 'Laporan Omset & Estimasi Laba';
            
            $summaryStmt = $db->prepare("
                SELECT COUNT(*) as total_sales, COALESCE(SUM(total), 0) as total_revenue, 
                       COALESCE(SUM(subtotal), 0) as total_subtotal, COALESCE(SUM(discount), 0) as total_discount, COALESCE(SUM(tax), 0) as total_tax
                FROM transactions 
                WHERE DATE(created_at) BETWEEN :start AND :end AND payment_status = 'paid'
            ");
            $summaryStmt->execute([':start' => $startDate, ':end' => $endDate]);
            $summary = $summaryStmt->fetch();
            
            $cogsStmt = $db->prepare("
                SELECT COALESCE(SUM(ti.cost_price * ti.qty), 0) as total_cogs
                FROM transaction_items ti
                JOIN transactions t ON ti.transaction_id = t.id
                WHERE DATE(t.created_at) BETWEEN :start AND :end AND t.payment_status = 'paid'
            ");
            $cogsStmt->execute([':start' => $startDate, ':end' => $endDate]);
            $cogs = $cogsStmt->fetchColumn();
            $profit = $summary['total_revenue'] - $cogs;
            
            $htmlContent = '
                <table class="table table-bordered">
                    <thead>
                        <tr class="bg-primary text-white">
                            <th>Parameter Laporan</th>
                            <th class="text-right" style="width:250px;">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Jumlah Transaksi Sukses</td>
                            <td class="text-right">' . number_format($summary['total_sales'], 0, ',', '.') . '</td>
                        </tr>
                        <tr>
                            <td>Subtotal Kuantitas Item Terjual</td>
                            <td class="text-right">' . formatRupiah($summary['total_subtotal']) . '</td>
                        </tr>
                        <tr>
                            <td>(-) Potongan Diskon Pelanggan</td>
                            <td class="text-right text-red">- ' . formatRupiah($summary['total_discount']) . '</td>
                        </tr>
                        <tr>
                            <td>(+) PPN/Pajak Toko Terkumpul</td>
                            <td class="text-right text-green">+ ' . formatRupiah($summary['total_tax']) . '</td>
                        </tr>
                        <tr class="bold bg-light">
                            <td>TOTAL OMSET (PENDAPATAN BERSIH)</td>
                            <td class="text-right">' . formatRupiah($summary['total_revenue']) . '</td>
                        </tr>
                        <tr class="text-muted">
                            <td>(-) Harga Pokok Penjualan (HPP / Modal Barang)</td>
                            <td class="text-right text-red">- ' . formatRupiah($cogs) . '</td>
                        </tr>
                        <tr class="bold bg-green-light" style="font-size:14px;">
                            <td style="color:#166534;">ESTIMASI LABA KOTOR</td>
                            <td class="text-right" style="color:#166534;">' . formatRupiah($profit) . '</td>
                        </tr>
                    </tbody>
                </table>
            ';
            break;
            
        // ==============================================
        // TOP PRODUCTS
        // ==============================================
        case 'top_products':
            $title = 'Laporan 10 Produk Terlaris';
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
            $rows = $topStmt->fetchAll();
            
            $tbody = '';
            if (empty($rows)) {
                $tbody = '<tr><td colspan="5" style="text-align:center;">Tidak ada data penjualan.</td></tr>';
            } else {
                $rank = 1;
                foreach ($rows as $row) {
                    $tbody .= '<tr>';
                    $tbody .= '<td class="text-center bold">#' . $rank++ . '</td>';
                    $tbody .= '<td><code>' . sanitize($row['sku']) . '</code></td>';
                    $tbody .= '<td>' . sanitize($row['name']) . '</td>';
                    $tbody .= '<td class="text-center">' . sanitize($row['total_qty']) . '</td>';
                    $tbody .= '<td class="text-right">' . formatRupiah($row['total_revenue']) . '</td>';
                    $tbody .= '</tr>';
                }
            }
            
            $htmlContent = '
                <table class="table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:70px;">Rank</th>
                            <th style="width:100px;">SKU</th>
                            <th>Nama Produk</th>
                            <th class="text-center" style="width:120px;">Qty Terjual</th>
                            <th class="text-right" style="width:180px;">Total Omset</th>
                        </tr>
                    </thead>
                    <tbody>' . $tbody . '</tbody>
                </table>
            ';
            break;
            
        // ==============================================
        // STOCK VALUE
        // ==============================================
        case 'stock_value':
            $title = 'Laporan Estimasi Aset & Nilai Stok';
            $rows = $db->query("
                SELECT sku, name, cost_price, sell_price, stock_qty, 
                       (cost_price * stock_qty) as total_cost, 
                       (sell_price * stock_qty) as total_retail
                FROM products 
                ORDER BY stock_qty DESC
            ")->fetchAll();
            
            $tbody = '';
            $totalCost = 0;
            $totalRetail = 0;
            if (empty($rows)) {
                $tbody = '<tr><td colspan="7" style="text-align:center;">Tidak ada data produk.</td></tr>';
            } else {
                foreach ($rows as $row) {
                    $totalCost += $row['total_cost'];
                    $totalRetail += $row['total_retail'];
                    $tbody .= '<tr>';
                    $tbody .= '<td><code>' . sanitize($row['sku']) . '</code></td>';
                    $tbody .= '<td>' . sanitize($row['name']) . '</td>';
                    $tbody .= '<td class="text-center">' . sanitize($row['stock_qty']) . '</td>';
                    $tbody .= '<td class="text-right">' . formatRupiah($row['cost_price']) . '</td>';
                    $tbody .= '<td class="text-right">' . formatRupiah($row['sell_price']) . '</td>';
                    $tbody .= '<td class="text-right">' . formatRupiah($row['total_cost']) . '</td>';
                    $tbody .= '<td class="text-right bold">' . formatRupiah($row['total_retail']) . '</td>';
                    $tbody .= '</tr>';
                }
                
                $tbody .= '<tr class="bold bg-light">';
                $tbody .= '<td colspan="2" class="text-right">TOTAL ESTIMASI ASET</td>';
                $tbody .= '<td class="text-center"></td>';
                $tbody .= '<td colspan="2"></td>';
                $tbody .= '<td class="text-right">' . formatRupiah($totalCost) . '</td>';
                $tbody .= '<td class="text-right">' . formatRupiah($totalRetail) . '</td>';
                $tbody .= '</tr>';
                
                $tbody .= '<tr class="bold bg-green-light" style="font-size:12px;">';
                $tbody .= '<td colspan="2" style="color:#166534;">POTENSI LABA BERSIH GUDANG</td>';
                $tbody .= '<td colspan="4"></td>';
                $tbody .= '<td class="text-right" style="color:#166534;">' . formatRupiah($totalRetail - $totalCost) . '</td>';
                $tbody .= '</tr>';
            }
            
            $htmlContent = '
                <table class="table" style="font-size: 9px;">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Nama Produk</th>
                            <th class="text-center">Stok</th>
                            <th class="text-right">Harga Beli</th>
                            <th class="text-right">Harga Jual</th>
                            <th class="text-right">Aset Modal</th>
                            <th class="text-right">Aset Jual</th>
                        </tr>
                    </thead>
                    <tbody>' . $tbody . '</tbody>
                </table>
            ';
            break;
    }
    
    // Build full PDF template html
    $shopName = getSetting('shop_name', 'LT POS Toko');
    $shopAddress = getSetting('shop_address', 'Jl. Raya UMKM No. 123, Indonesia');
    
    $fullHtml = '
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <style>
            body {
                font-family: Arial, sans-serif;
                font-size: 11px;
                line-height: 1.4;
                color: #1E293B;
            }
            .header-table {
                width: 100%;
                margin-bottom: 24px;
                border-bottom: 2px solid #64748B;
                padding-bottom: 12px;
            }
            .shop-title {
                font-size: 16px;
                font-weight: bold;
                text-transform: uppercase;
                color: #1E293B;
            }
            .report-title {
                font-size: 14px;
                font-weight: bold;
                color: #64748B;
                margin-top: 4px;
            }
            .meta-text {
                font-size: 9px;
                color: #64748B;
                text-align: right;
            }
            .table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 16px;
            }
            .table th, .table td {
                padding: 8px 10px;
                border-bottom: 1px solid #E2E8F0;
                text-align: left;
            }
            .table th {
                background-color: #64748B;
                color: #FFFFFF;
                font-weight: bold;
            }
            .table-bordered th, .table-bordered td {
                border: 1px solid #CBD5E1;
            }
            .bg-light { background-color: #F8FAFC; }
            .bg-primary { background-color: #64748B; }
            .bg-green-light { background-color: #DCFCE7; }
            .text-white { color: #FFFFFF; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .bold { font-weight: bold; }
            .text-red { color: #EF4444; }
            .text-green { color: #22C55E; }
            .text-muted { color: #64748B; }
            code {
                font-family: monospace;
                background-color: #F1F5F9;
                padding: 2px 4px;
                border-radius: 2px;
            }
        </style>
    </head>
    <body>
        <table class="header-table">
            <tr>
                <td>
                    <div class="shop-title">' . sanitize($shopName) . '</div>
                    <div style="font-size: 9px; color:#475569; margin-top:2px;">' . sanitize($shopAddress) . '</div>
                    <div class="report-title">' . $title . '</div>
                </td>
                <td class="meta-text" style="vertical-align: top;">
                    <div>Tanggal Cetak: ' . date('d-m-Y H:i:s') . '</div>
                    ' . ($type !== 'stock_value' ? '<div>Periode: ' . date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate)) . '</div>' : '') . '
                </td>
            </tr>
        </table>
        
        ' . $htmlContent . '
        
    </body>
    </html>
    ';
    
    // Inisialisasi DomPDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isPhpEnabled', false);
    $options->set('defaultFont', 'Arial');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($fullHtml);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    // Stream PDF file download
    $dompdf->stream('laporan_' . $type . '_' . date('Ymd_His') . '.pdf', ['Attachment' => true]);
    exit;

} catch (Exception $e) {
    writeLog('Reports', 'ERROR', "Failed to export report {$type} to PDF: " . $e->getMessage());
    die("Terjadi kesalahan sistem saat mengekspor ke PDF: " . $e->getMessage());
}
