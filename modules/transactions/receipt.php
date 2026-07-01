<?php
// LT POS Print Receipt Page (Thermal layout)
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkAuth();

$id = intval($_GET['id'] ?? 0);

try {
    $db = db();
    
    // Fetch transaction
    $txStmt = $db->prepare("
        SELECT t.*, u.name as cashier_name 
        FROM transactions t 
        JOIN users u ON t.created_by = u.id 
        WHERE t.id = :id LIMIT 1
    ");
    $txStmt->execute([':id' => $id]);
    $tx = $txStmt->fetch();
    
    if (!$tx) {
        die("Transaksi tidak ditemukan.");
    }
    
    // Fetch items
    $itemsStmt = $db->prepare("SELECT * FROM transaction_items WHERE transaction_id = :id");
    $itemsStmt->execute([':id' => $id]);
    $items = $itemsStmt->fetchAll();
    
    // Fetch payment details
    $payStmt = $db->prepare("SELECT * FROM payments WHERE transaction_id = :id LIMIT 1");
    $payStmt->execute([':id' => $id]);
    $payment = $payStmt->fetch();
    
} catch (Exception $e) {
    writeLog('POS', 'ERROR', "Failed to load receipt for print (ID: {$id}): " . $e->getMessage());
    die("Kesalahan database saat memuat struk belanja.");
}

// Retrieve shop settings for header
$shopName = getSetting('shop_name', 'LT POS Toko');
$shopAddress = getSetting('shop_address', 'Jl. Raya UMKM No. 123, Indonesia');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struk - <?= sanitize($tx['invoice_no']) ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #000000;
            margin: 0;
            padding: 8px;
            width: 280px; /* Standard 58mm printer width equivalent in pixels */
            background-color: #FFFFFF;
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
        }
        .shop-name {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .shop-address {
            font-size: 9px;
            margin-top: 2px;
        }
        .separator {
            border-bottom: 1px dashed #000000;
            margin: 8px 0;
        }
        .info-table, .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            font-size: 10px;
            padding: 1px 0;
        }
        .items-table td {
            padding: 3px 0;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .bold {
            font-weight: bold;
        }
        .footer {
            text-align: center;
            margin-top: 16px;
            font-size: 10px;
        }
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            @page {
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <div class="header">
        <div class="shop-name"><?= sanitize($shopName) ?></div>
        <div class="shop-address"><?= sanitize($shopAddress) ?></div>
    </div>
    
    <div class="separator"></div>
    
    <!-- Info Section -->
    <table class="info-table">
        <tr>
            <td>No. Nota : <?= sanitize($tx['invoice_no']) ?></td>
        </tr>
        <tr>
            <td>Tanggal  : <?= sanitize(date('d-m-Y H:i', strtotime($tx['created_at']))) ?></td>
        </tr>
        <tr>
            <td>Kasir    : <?= sanitize($tx['cashier_name']) ?></td>
        </tr>
    </table>
    
    <div class="separator"></div>
    
    <!-- Items Table -->
    <table class="items-table">
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td colspan="2"><?= sanitize($item['name']) ?></td>
                </tr>
                <tr>
                    <td style="font-size: 10px; color: #333;">
                        <?= sanitize($item['qty']) ?> x <?= number_format($item['sell_price'], 0, ',', '.') ?>
                    </td>
                    <td class="text-right">
                        <?= number_format($item['subtotal'], 0, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="separator"></div>
    
    <!-- Totals Table -->
    <table class="info-table">
        <tr>
            <td>Subtotal</td>
            <td class="text-right"><?= number_format($tx['subtotal'], 0, ',', '.') ?></td>
        </tr>
        <?php if ($tx['discount'] > 0): ?>
            <tr>
                <td>Diskon</td>
                <td class="text-right">-<?= number_format($tx['discount'], 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
        <?php if ($tx['tax'] > 0): ?>
            <tr>
                <td>Pajak</td>
                <td class="text-right"><?= number_format($tx['tax'], 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
        <tr class="bold">
            <td>Total Akhir</td>
            <td class="text-right"><?= number_format($tx['total'], 0, ',', '.') ?></td>
        </tr>
        
        <tr><td colspan="2"><div style="margin-top: 4px; border-bottom: 1px dotted #000;"></div></td></tr>
        
        <tr>
            <td>Bayar (<?= strtoupper(sanitize($tx['payment_method'])) ?>)</td>
            <td class="text-right"><?= number_format($payment ? $payment['amount_paid'] : $tx['total'], 0, ',', '.') ?></td>
        </tr>
        <?php if ($tx['payment_method'] === 'cash' && $payment): ?>
            <tr>
                <td>Kembali</td>
                <td class="text-right"><?= number_format($payment['change_amount'], 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
    </table>
    
    <?php if (!empty($tx['notes'])): ?>
        <div class="separator"></div>
        <div style="font-size: 9px; font-style: italic;">
            Catatan: <?= sanitize($tx['notes']) ?>
        </div>
    <?php endif; ?>
    
    <div class="separator"></div>
    
    <!-- Footer Section -->
    <div class="footer">
        <div>* Terima Kasih *</div>
        <div>Barang yang sudah dibeli</div>
        <div>tidak dapat ditukar/dikembalikan</div>
    </div>
    
    <!-- Autoprint trigger -->
    <script>
        window.onload = function() {
            window.print();
            // Automatically close the popup window after print dialog is closed (optional, but standard for POS)
            // setTimeout(() => window.close(), 1000);
        }
    </script>
</body>
</html>
