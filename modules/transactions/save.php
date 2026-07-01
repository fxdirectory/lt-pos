<?php
// LT POS Save Transaction API (JSON)
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

// Ensure the user is logged in
if (!is_logged_in()) {
    http_response_code(401);
    jsonResponse(false, "Sesi Anda telah berakhir. Silakan login kembali.");
}

// Handle only AJAX POST requests
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$isAjax) {
    http_response_code(400);
    jsonResponse(false, "Permintaan tidak valid.");
}

// Read raw JSON input
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    jsonResponse(false, "Payload transaksi kosong atau tidak valid.");
}

$subtotal = floatval($data['subtotal'] ?? 0);
$discount = floatval($data['discount'] ?? 0);
$tax = floatval($data['tax'] ?? 0);
$total = floatval($data['total'] ?? 0);
$paymentMethod = $data['payment_method'] ?? 'cash';
$amountPaid = floatval($data['amount_paid'] ?? 0);
$changeAmount = floatval($data['change_amount'] ?? 0);
$notes = trim($data['notes'] ?? '');
$items = $data['items'] ?? [];

$userId = $_SESSION['user_id'];

// Basic validations
if (empty($items)) {
    jsonResponse(false, "Keranjang belanja kosong.");
}

if (!in_array($paymentMethod, ['cash', 'qris', 'transfer'])) {
    jsonResponse(false, "Metode pembayaran tidak valid.");
}

if ($paymentMethod === 'cash' && $amountPaid < $total) {
    jsonResponse(false, "Jumlah uang bayar tunai kurang.");
}

try {
    $db = db();
    
    // Generate Invoice Number: INV-YYYYMMDD-XXXX (4 character random hex)
    $datePart = date('Ymd');
    $randPart = strtoupper(substr(md5(uniqid(rand(), true)), 0, 4));
    $invoiceNo = "INV-{$datePart}-{$randPart}";
    
    // Start Transaction
    $db->beginTransaction();
    
    // 1. Insert Transaction
    $stmt = $db->prepare("
        INSERT INTO transactions (invoice_no, subtotal, discount, tax, total, payment_method, payment_status, notes, created_by, sync_status) 
        VALUES (:invoice_no, :subtotal, :discount, :tax, :total, :payment_method, 'paid', :notes, :created_by, 'pending')
    ");
    $stmt->execute([
        ':invoice_no' => $invoiceNo,
        ':subtotal' => $subtotal,
        ':discount' => $discount,
        ':tax' => $tax,
        ':total' => $total,
        ':payment_method' => $paymentMethod,
        ':notes' => !empty($notes) ? $notes : null,
        ':created_by' => $userId
    ]);
    
    $transactionId = $db->lastInsertId();
    
    // 2. Loop items, validate stock, update stock, and insert transaction items
    foreach ($items as $item) {
        $productId = intval($item['product_id']);
        $qty = intval($item['qty']);
        
        // Fetch current product stock
        $prodStmt = $db->prepare("SELECT name, sku, stock_qty, sell_price, cost_price FROM products WHERE id = :id LIMIT 1");
        $prodStmt->execute([':id' => $productId]);
        $product = $prodStmt->fetch();
        
        if (!$product) {
            throw new Exception("Produk ID {$productId} tidak ditemukan di database.");
        }
        
        $currentStock = intval($product['stock_qty']);
        if ($qty > $currentStock) {
            throw new Exception("Stok untuk produk '{$product['name']}' tidak mencukupi (Tersedia: {$currentStock}, Diminta: {$qty}).");
        }
        
        $newStock = $currentStock - $qty;
        
        // Update product stock qty
        $updateProdStmt = $db->prepare("UPDATE products SET stock_qty = :new_qty, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        $updateProdStmt->execute([
            ':new_qty' => $newStock,
            ':id' => $productId
        ]);
        
        // Log to stocks
        $insertStockStmt = $db->prepare("INSERT INTO stocks (product_id, qty, type, remarks) VALUES (:product_id, :qty, 'out', :remarks)");
        $insertStockStmt->execute([
            ':product_id' => $productId,
            ':qty' => -$qty,
            ':remarks' => "Transaksi {$invoiceNo}"
        ]);
        
        // Log to stock_history
        $insertHistoryStmt = $db->prepare("
            INSERT INTO stock_history (product_id, qty_before, qty_after, type, remarks, created_by) 
            VALUES (:product_id, :qty_before, :qty_after, 'out', :remarks, :created_by)
        ");
        $insertHistoryStmt->execute([
            ':product_id' => $productId,
            ':qty_before' => $currentStock,
            ':qty_after' => $newStock,
            ':remarks' => "Transaksi {$invoiceNo}",
            ':created_by' => $userId
        ]);
        
        // Insert transaction item
        $insertItemStmt = $db->prepare("
            INSERT INTO transaction_items (transaction_id, product_id, sku, name, qty, cost_price, sell_price, subtotal) 
            VALUES (:transaction_id, :product_id, :sku, :name, :qty, :cost_price, :sell_price, :subtotal)
        ");
        $insertItemStmt->execute([
            ':transaction_id' => $transactionId,
            ':product_id' => $productId,
            ':sku' => $product['sku'],
            ':name' => $product['name'],
            ':qty' => $qty,
            ':cost_price' => $product['cost_price'],
            ':sell_price' => $product['sell_price'],
            ':subtotal' => floatval($item['subtotal'])
        ]);
    }
    
    // 3. Insert Payment Details
    $paymentStmt = $db->prepare("
        INSERT INTO payments (transaction_id, amount_paid, change_amount, payment_method, payment_status) 
        VALUES (:transaction_id, :amount_paid, :change_amount, :payment_method, 'paid')
    ");
    $paymentStmt->execute([
        ':transaction_id' => $transactionId,
        ':amount_paid' => $amountPaid,
        ':change_amount' => $changeAmount,
        ':payment_method' => $paymentMethod
    ]);
    
    // 4. Insert into sync_logs for Google Spreadsheet sync backup
    $syncStmt = $db->prepare("
        INSERT INTO sync_logs (table_name, record_id, action, sync_status) 
        VALUES ('transactions', :record_id, 'insert', 'pending')
    ");
    $syncStmt->execute([':record_id' => $transactionId]);
    
    // Commit transaction
    $db->commit();
    
    writeLog('POS', 'INFO', "Transaction {$invoiceNo} (ID: {$transactionId}) successfully completed by user {$userId}. Grand Total: {$total}.");
    
    jsonResponse(true, "Transaksi berhasil disimpan.", [
        'transaction_id' => $transactionId,
        'invoice_no' => $invoiceNo
    ]);
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    writeLog('POS', 'ERROR', "Failed to save transaction: " . $e->getMessage());
    jsonResponse(false, "Gagal memproses transaksi: " . $e->getMessage());
}
