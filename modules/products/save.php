<?php
// LT POS Save Product Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('index.php?module=products'));
}

$id = intval($_GET['id'] ?? 0);
$sku = strtoupper(trim($_POST['sku'] ?? ''));
$barcode = trim($_POST['barcode'] ?? '');
$name = trim($_POST['name'] ?? '');
$categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
$costPrice = floatval($_POST['cost_price'] ?? 0);
$sellPrice = floatval($_POST['sell_price'] ?? 0);
$status = intval($_POST['status'] ?? 1);

// Only read stock_qty on creation
$stockQty = $id === 0 ? intval($_POST['stock_qty'] ?? 0) : 0;

// Basic Validations
if (empty($sku) || empty($name)) {
    setFlashToast("SKU dan Nama Produk wajib diisi.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=products&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=products&action=create"));
    }
}

if ($costPrice < 0 || $sellPrice < 0) {
    setFlashToast("Harga tidak boleh bernilai negatif.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=products&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=products&action=create"));
    }
}

try {
    $db = db();
    
    // Check SKU uniqueness
    if ($id > 0) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE sku = :sku AND id != :id");
        $stmt->execute([':sku' => $sku, ':id' => $id]);
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE sku = :sku");
        $stmt->execute([':sku' => $sku]);
    }
    
    if ($stmt->fetchColumn() > 0) {
        setFlashToast("SKU '{$sku}' sudah digunakan oleh produk lain.", "warning");
        if ($id > 0) {
            redirect(base_url("index.php?module=products&action=edit&id={$id}"));
        } else {
            redirect(base_url("index.php?module=products&action=create"));
        }
    }
    
    // Check Barcode uniqueness (only if barcode is provided)
    if (!empty($barcode)) {
        if ($id > 0) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE barcode = :barcode AND id != :id");
            $stmt->execute([':barcode' => $barcode, ':id' => $id]);
        } else {
            $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE barcode = :barcode");
            $stmt->execute([':barcode' => $barcode]);
        }
        
        if ($stmt->fetchColumn() > 0) {
            setFlashToast("Barcode '{$barcode}' sudah terdaftar untuk produk lain.", "warning");
            if ($id > 0) {
                redirect(base_url("index.php?module=products&action=edit&id={$id}"));
            } else {
                redirect(base_url("index.php?module=products&action=create"));
            }
        }
    }
    
    // Start Transaction
    $db->beginTransaction();
    
    if ($id > 0) {
        // Update product
        $stmt = $db->prepare("
            UPDATE products 
            SET sku = :sku, barcode = :barcode, name = :name, category_id = :category_id, 
                cost_price = :cost_price, sell_price = :sell_price, status = :status, updated_at = CURRENT_TIMESTAMP 
            WHERE id = :id
        ");
        $stmt->execute([
            ':sku' => $sku,
            ':barcode' => !empty($barcode) ? $barcode : null,
            ':name' => $name,
            ':category_id' => $categoryId,
            ':cost_price' => $costPrice,
            ':sell_price' => $sellPrice,
            ':status' => $status,
            ':id' => $id
        ]);
        
        $db->commit();
        writeLog('Products', 'INFO', "Product ID {$id} updated successfully. Name: {$name}.");
        setFlashToast("Produk berhasil diperbarui.", "success");
    } else {
        // Insert product
        $stmt = $db->prepare("
            INSERT INTO products (sku, barcode, name, category_id, cost_price, sell_price, stock_qty, status) 
            VALUES (:sku, :barcode, :name, :category_id, :cost_price, :sell_price, :stock_qty, :status)
        ");
        $stmt->execute([
            ':sku' => $sku,
            ':barcode' => !empty($barcode) ? $barcode : null,
            ':name' => $name,
            ':category_id' => $categoryId,
            ':cost_price' => $costPrice,
            ':sell_price' => $sellPrice,
            ':stock_qty' => $stockQty,
            ':status' => $status
        ]);
        
        $newProductId = $db->lastInsertId();
        
        // Log stock movement if initial stock was provided
        if ($stockQty > 0) {
            // 1. Log to stocks table
            $stockStmt = $db->prepare("
                INSERT INTO stocks (product_id, qty, type, remarks) 
                VALUES (:product_id, :qty, 'in', 'Stok awal produk')
            ");
            $stockStmt->execute([
                ':product_id' => $newProductId,
                ':qty' => $stockQty
            ]);
            
            // 2. Log to stock_history table
            $historyStmt = $db->prepare("
                INSERT INTO stock_history (product_id, qty_before, qty_after, type, remarks, created_by) 
                VALUES (:product_id, 0, :qty_after, 'in', 'Stok awal produk', :created_by)
            ");
            $historyStmt->execute([
                ':product_id' => $newProductId,
                ':qty_after' => $stockQty,
                ':created_by' => $_SESSION['user_id']
            ]);
        }
        
        $db->commit();
        writeLog('Products', 'INFO', "Product ID {$newProductId} created successfully. Name: {$name}. Initial Stock: {$stockQty}.");
        setFlashToast("Produk baru berhasil ditambahkan.", "success");
    }
    
    redirect(base_url('index.php?module=products'));

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    writeLog('Products', 'ERROR', "Failed to save product (ID: {$id}): " . $e->getMessage());
    setFlashToast("Terjadi kesalahan database.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=products&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=products&action=create"));
    }
}
