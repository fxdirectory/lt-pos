<?php
// LT POS Export Report to Excel (PhpSpreadsheet)
// Version: 1.0

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$type = $_GET['type'] ?? 'transactions';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

try {
    $db = db();
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Style arrays
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '64748B']], // Primary color
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
    ];
    
    $titleStyle = [
        'font' => ['bold' => true, 'size' => 14],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]
    ];
    
    switch ($type) {
        // ==============================================
        // TYPE: TRANSACTIONS
        // ==============================================
        case 'transactions':
            $sheet->setTitle('Riwayat Transaksi');
            
            // Query
            $stmt = $db->prepare("
                SELECT t.invoice_no, t.created_at, u.name as cashier_name, t.subtotal, t.discount, t.tax, t.total, t.payment_method 
                FROM transactions t 
                JOIN users u ON t.created_by = u.id 
                WHERE DATE(t.created_at) BETWEEN :start AND :end 
                ORDER BY t.id DESC
            ");
            $stmt->execute([':start' => $startDate, ':end' => $endDate]);
            $rows = $stmt->fetchAll();
            
            // Set Titles
            $sheet->setCellValue('A1', 'LAPORAN RIWAYAT TRANSAKSI');
            $sheet->setCellValue('A2', "Periode: " . date('d/m/Y', strtotime($startDate)) . " s/d " . date('d/m/Y', strtotime($endDate)));
            $sheet->getStyle('A1:A2')->applyFromArray($titleStyle);
            
            // Headers
            $headers = ['No. Invoice', 'Tanggal & Waktu', 'Kasir', 'Subtotal', 'Diskon', 'Pajak', 'Total Akhir', 'Metode Bayar'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '4', $header);
                $col++;
            }
            $sheet->getStyle('A4:H4')->applyFromArray($headerStyle);
            $sheet->getRowDimension('4')->setRowHeight(25);
            
            // Data
            $i = 5;
            foreach ($rows as $row) {
                $sheet->setCellValue('A' . $i, $row['invoice_no']);
                $sheet->setCellValue('B' . $i, date('d-m-Y H:i:s', strtotime($row['created_at'])));
                $sheet->setCellValue('C' . $i, $row['cashier_name']);
                $sheet->setCellValue('D' . $i, $row['subtotal']);
                $sheet->setCellValue('E' . $i, $row['discount']);
                $sheet->setCellValue('F' . $i, $row['tax']);
                $sheet->setCellValue('G' . $i, $row['total']);
                $sheet->setCellValue('H' . $i, strtoupper($row['payment_method']));
                
                // Number Formatting
                $sheet->getStyle("D{$i}:G{$i}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                $i++;
            }
            
            // Total Sum row
            $sheet->setCellValue('C' . $i, 'TOTAL SUM');
            $sheet->setCellValue('D' . $i, "=SUM(D5:D" . ($i - 1) . ")");
            $sheet->setCellValue('E' . $i, "=SUM(E5:E" . ($i - 1) . ")");
            $sheet->setCellValue('F' . $i, "=SUM(F5:F" . ($i - 1) . ")");
            $sheet->setCellValue('G' . $i, "=SUM(G5:G" . ($i - 1) . ")");
            $sheet->getStyle("C{$i}:H{$i}")->getFont()->setBold(true);
            $sheet->getStyle("D{$i}:G{$i}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            
            // Set widths
            foreach (range('A', 'H') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            break;
            
        // ==============================================
        // TYPE: SALES (OMSET & LABA)
        // ==============================================
        case 'sales':
            $sheet->setTitle('Ringkasan Omset & Laba');
            
            // Fetch calculations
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
            
            // Set Titles
            $sheet->setCellValue('A1', 'LAPORAN RINGKASAN OMSET & LABA');
            $sheet->setCellValue('A2', "Periode: " . date('d/m/Y', strtotime($startDate)) . " s/d " . date('d/m/Y', strtotime($endDate)));
            $sheet->getStyle('A1:A2')->applyFromArray($titleStyle);
            
            // Headers
            $sheet->setCellValue('A4', 'Parameter Laporan');
            $sheet->setCellValue('B4', 'Nilai / Nominal');
            $sheet->getStyle('A4:B4')->applyFromArray($headerStyle);
            $sheet->getRowDimension('4')->setRowHeight(25);
            
            // Data Rows
            $sheet->setCellValue('A5', 'Jumlah Transaksi Terjadi');
            $sheet->setCellValue('B5', $summary['total_sales']);
            
            $sheet->setCellValue('A6', 'Subtotal Transaksi (Sebelum Diskon/Pajak)');
            $sheet->setCellValue('B6', $summary['total_subtotal']);
            
            $sheet->setCellValue('A7', '(-) Total Potongan Diskon');
            $sheet->setCellValue('B7', $summary['total_discount']);
            
            $sheet->setCellValue('A8', '(+) Total PPN/Pajak Terkumpul');
            $sheet->setCellValue('B8', $summary['total_tax']);
            
            $sheet->setCellValue('A9', 'TOTAL OMSET (PENDAPATAN BERSIH)');
            $sheet->setCellValue('B9', $summary['total_revenue']);
            
            $sheet->setCellValue('A10', '(-) Modal Awal Barang Terjual (HPP / COGS)');
            $sheet->setCellValue('B10', $cogs);
            
            $sheet->setCellValue('A11', 'ESTIMASI LABA KOTOR');
            $sheet->setCellValue('B11', $profit);
            
            // Formattings
            $sheet->getStyle('B5')->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('B6:B11')->getNumberFormat()->setFormatCode('"Rp "#,##0');
            
            $sheet->getStyle('A9:B9')->getFont()->setBold(true);
            $sheet->getStyle('A11:B11')->getFont()->setBold(true);
            $sheet->getStyle('A11:B11')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCFCE7'); // Green hint
            
            $sheet->getColumnDimension('A')->setWidth(50);
            $sheet->getColumnDimension('B')->setWidth(25);
            break;
            
        // ==============================================
        // TYPE: TOP PRODUCTS
        // ==============================================
        case 'top_products':
            $sheet->setTitle('Produk Terlaris');
            
            // Query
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
            
            // Set Titles
            $sheet->setCellValue('A1', 'LAPORAN 10 PRODUK TERLARIS');
            $sheet->setCellValue('A2', "Periode: " . date('d/m/Y', strtotime($startDate)) . " s/d " . date('d/m/Y', strtotime($endDate)));
            $sheet->getStyle('A1:A2')->applyFromArray($titleStyle);
            
            // Headers
            $headers = ['Peringkat', 'SKU', 'Nama Produk', 'Jumlah Terjual', 'Total Omset'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '4', $header);
                $col++;
            }
            $sheet->getStyle('A4:E4')->applyFromArray($headerStyle);
            $sheet->getRowDimension('4')->setRowHeight(25);
            
            // Data
            $i = 5;
            $rank = 1;
            foreach ($rows as $row) {
                $sheet->setCellValue('A' . $i, "#" . $rank++);
                $sheet->setCellValue('B' . $i, $row['sku']);
                $sheet->setCellValue('C' . $i, $row['name']);
                $sheet->setCellValue('D' . $i, $row['total_qty']);
                $sheet->setCellValue('E' . $i, $row['total_revenue']);
                
                $sheet->getStyle("A{$i}:B{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$i}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                $i++;
            }
            
            foreach (range('A', 'E') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            break;
            
        // ==============================================
        // TYPE: STOCK VALUE
        // ==============================================
        case 'stock_value':
            $sheet->setTitle('Aset & Nilai Stok');
            
            // Query
            $rows = $db->query("
                SELECT sku, name, cost_price, sell_price, stock_qty, 
                       (cost_price * stock_qty) as total_cost, 
                       (sell_price * stock_qty) as total_retail,
                       ((sell_price - cost_price) * stock_qty) as potential_profit
                FROM products 
                ORDER BY stock_qty DESC
            ")->fetchAll();
            
            // Set Titles
            $sheet->setCellValue('A1', 'LAPORAN ESTIMASI ASET & NILAI STOK GUDANG');
            $sheet->setCellValue('A2', "Tanggal Generate: " . date('d-m-Y H:i:s'));
            $sheet->getStyle('A1:A2')->applyFromArray($titleStyle);
            
            // Headers
            $headers = ['SKU', 'Nama Produk', 'Stok', 'Harga Modal', 'Harga Jual', 'Total Nilai Modal', 'Total Nilai Jual', 'Potensi Laba'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '4', $header);
                $col++;
            }
            $sheet->getStyle('A4:H4')->applyFromArray($headerStyle);
            $sheet->getRowDimension('4')->setRowHeight(25);
            
            // Data
            $i = 5;
            foreach ($rows as $row) {
                $sheet->setCellValue('A' . $i, $row['sku']);
                $sheet->setCellValue('B' . $i, $row['name']);
                $sheet->setCellValue('C' . $i, $row['stock_qty']);
                $sheet->setCellValue('D' . $i, $row['cost_price']);
                $sheet->setCellValue('E' . $i, $row['sell_price']);
                $sheet->setCellValue('F' . $i, $row['total_cost']);
                $sheet->setCellValue('G' . $i, $row['total_retail']);
                $sheet->setCellValue('H' . $i, $row['potential_profit']);
                
                $sheet->getStyle("A{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$i}:H{$i}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                $i++;
            }
            
            // Sums
            $sheet->setCellValue('B' . $i, 'TOTAL ESTIMASI ASET');
            $sheet->setCellValue('C' . $i, "=SUM(C5:C" . ($i - 1) . ")");
            $sheet->setCellValue('F' . $i, "=SUM(F5:F" . ($i - 1) . ")");
            $sheet->setCellValue('G' . $i, "=SUM(G5:G" . ($i - 1) . ")");
            $sheet->setCellValue('H' . $i, "=SUM(H5:H" . ($i - 1) . ")");
            
            $sheet->getStyle("B{$i}:H{$i}")->getFont()->setBold(true);
            $sheet->getStyle("F{$i}:H{$i}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $sheet->getStyle("B{$i}:H{$i}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            
            foreach (range('A', 'H') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            break;
    }
    
    // Output file as download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="laporan_' . $type . '_' . date('Ymd_His') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} catch (Exception $e) {
    writeLog('Reports', 'ERROR', "Failed to export report {$type} to Excel: " . $e->getMessage());
    die("Terjadi kesalahan sistem saat mengekspor ke Excel: " . $e->getMessage());
}
