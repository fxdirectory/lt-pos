<?php
// LT POS Delete Category Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashToast("ID kategori tidak valid.", "error");
    redirect(base_url('index.php?module=categories'));
}

try {
    $db = db();
    
    // Check if category exists
    $stmt = $db->prepare("SELECT name FROM categories WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $catName = $stmt->fetchColumn();
    
    if (!$catName) {
        setFlashToast("Kategori tidak ditemukan.", "error");
        redirect(base_url('index.php?module=categories'));
    }
    
    // Execute delete
    $stmt = $db->prepare("DELETE FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);
    
    writeLog('Categories', 'INFO', "Category ID {$id} ('{$catName}') deleted successfully.");
    setFlashToast("Kategori '{$catName}' berhasil dihapus.", "success");

} catch (Exception $e) {
    writeLog('Categories', 'ERROR', "Failed to delete category ID {$id}: " . $e->getMessage());
    setFlashToast("Gagal menghapus kategori.", "error");
}

redirect(base_url('index.php?module=categories'));
