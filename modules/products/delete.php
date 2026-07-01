<?php
// LT POS Delete Product Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashToast("ID produk tidak valid.", "error");
    redirect(base_url('index.php?module=products'));
}

try {
    $db = db();
    
    // Check if product exists
    $stmt = $db->prepare("SELECT name FROM products WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $prodName = $stmt->fetchColumn();
    
    if (!$prodName) {
        setFlashToast("Produk tidak ditemukan.", "error");
        redirect(base_url('index.php?module=products'));
    }
    
    // Delete product
    $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    
    writeLog('Products', 'INFO', "Product ID {$id} ('{$prodName}') deleted successfully.");
    setFlashToast("Produk '{$prodName}' berhasil dihapus.", "success");

} catch (Exception $e) {
    writeLog('Products', 'ERROR', "Failed to delete product ID {$id}: " . $e->getMessage());
    setFlashToast("Gagal menghapus produk. Kemungkinan produk ini sudah terikat pada data transaksi.", "error");
}

redirect(base_url('index.php?module=products'));
