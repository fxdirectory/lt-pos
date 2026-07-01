<?php
// LT POS Delete User Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$id = intval($_GET['id'] ?? 0);
$currentUserId = $_SESSION['user_id'];

if ($id <= 0) {
    setFlashToast("ID user tidak valid.", "error");
    redirect(base_url('index.php?module=users'));
}

if ($id === $currentUserId) {
    setFlashToast("Anda tidak dapat menghapus akun Anda sendiri.", "error");
    redirect(base_url('index.php?module=users'));
}

try {
    $db = db();
    
    // Fetch user username for log
    $stmt = $db->prepare("SELECT username FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $username = $stmt->fetchColumn();
    
    if (!$username) {
        setFlashToast("User tidak ditemukan.", "error");
        redirect(base_url('index.php?module=users'));
    }
    
    // Execute delete
    $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    
    writeLog('Users', 'INFO', "User ID {$id} ('{$username}') deleted successfully.");
    setFlashToast("User '{$username}' berhasil dihapus.", "success");

} catch (Exception $e) {
    writeLog('Users', 'ERROR', "Failed to delete user ID {$id}: " . $e->getMessage());
    setFlashToast("Gagal menghapus user. User kemungkinan memiliki riwayat transaksi.", "error");
}

redirect(base_url('index.php?module=users'));
