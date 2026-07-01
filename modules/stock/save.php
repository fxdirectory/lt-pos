<?php
// LT POS Save Stock Movement Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('index.php?module=stock'));
}

$productId = intval($_POST['product_id'] ?? 0);
$inputQty = intval($_POST['qty'] ?? 0);
$type = $_POST['type'] ?? '';
$remarks = trim($_POST['remarks'] ?? '');

$currentUserId = $_SESSION['user_id'];

// Validate type
if (!in_array($type, ['in', 'out', 'adjustment'])) {
    setFlashToast("Tipe mutasi stok tidak valid.", "error");
    redirect(base_url('index.php?module=stock'));
}

// Validate input quantity
if ($inputQty < 0 || ($type !== 'adjustment' && $inputQty <= 0)) {
    setFlashToast("Kuantitas input tidak valid.", "error");
    redirect(base_url("index.php?module=stock&action={$type}"));
}

if (empty($remarks)) {
    setFlashToast("Keterangan wajib diisi untuk mendokumentasikan mutasi stok.", "error");
    redirect(base_url("index.php?module=stock&action={$type}"));
}

try {
    $db = db();
    
    // Check if product exists and get current stock
    $productStmt = $db->prepare("SELECT name, stock_qty FROM products WHERE id = :id LIMIT 1");
    $productStmt->execute([':id' => $productId]);
    $product = $productStmt->fetch();
    
    if (!$product) {
        setFlashToast("Produk tidak ditemukan.", "error");
        redirect(base_url('index.php?module=stock'));
    }
    
    $qtyBefore = intval($product['stock_qty']);
    $qtyAfter = 0;
    
    switch ($type) {
        case 'in':
            $qtyAfter = $qtyBefore + $inputQty;
            $diff = $inputQty;
            break;
            
        case 'out':
            $qtyAfter = $qtyBefore - $inputQty;
            $diff = -$inputQty;
            
            if ($qtyAfter < 0) {
                setFlashToast("Kesalahan: Stok tidak boleh bernilai negatif.", "error");
                redirect(base_url("index.php?module=stock&action=out"));
            }
            break;
            
        case 'adjustment':
            $qtyAfter = $inputQty;
            $diff = $qtyAfter - $qtyBefore;
            break;
    }
    
    // If no actual changes to stock, do not write database
    if ($diff === 0) {
        setFlashToast("Koreksi dibatalkan karena kuantitas baru sama dengan stok tercatat.", "info");
        redirect(base_url('index.php?module=stock'));
    }
    
    // Start database transaction
    $db->beginTransaction();
    
    // 1. Update stock_qty in products
    $updateProductStmt = $db->prepare("UPDATE products SET stock_qty = :qty_after, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
    $updateProductStmt->execute([
        ':qty_after' => $qtyAfter,
        ':id' => $productId
    ]);
    
    // 2. Insert into stocks
    $insertStockStmt = $db->prepare("INSERT INTO stocks (product_id, qty, type, remarks) VALUES (:product_id, :qty, :type, :remarks)");
    $insertStockStmt->execute([
        ':product_id' => $productId,
        ':qty' => $diff,
        ':type' => $type,
        ':remarks' => $remarks
    ]);
    
    // 3. Insert into stock_history
    $insertHistoryStmt = $db->prepare("
        INSERT INTO stock_history (product_id, qty_before, qty_after, type, remarks, created_by) 
        VALUES (:product_id, :qty_before, :qty_after, :type, :remarks, :created_by)
    ");
    $insertHistoryStmt->execute([
        ':product_id' => $productId,
        ':qty_before' => $qtyBefore,
        ':qty_after' => $qtyAfter,
        ':type' => $type,
        ':remarks' => $remarks,
        ':created_by' => $currentUserId
    ]);
    
    $db->commit();
    
    writeLog('Stock', 'INFO', "Stock mutated for Product ID {$productId} ('{$product['name']}'). Type: {$type}. Change: {$diff}. Before: {$qtyBefore}. After: {$qtyAfter}.");
    setFlashToast("Perubahan stok berhasil disimpan.", "success");
    redirect(base_url('index.php?module=stock'));

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    writeLog('Stock', 'ERROR', "Failed to mutate stock for Product ID {$productId}: " . $e->getMessage());
    setFlashToast("Gagal menyimpan mutasi stok.", "error");
    redirect(base_url('index.php?module=stock'));
}
