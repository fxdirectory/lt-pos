<?php
// LT POS Run Sync Handler (AJAX or direct redirect)
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkAuth();

require_once dirname(dirname(__DIR__)) . '/includes/SyncService.php';

try {
    $syncService = new SyncService();
    
    // Check if online
    if (!$syncService->isOnline()) {
        setFlashToast("Gagal: Koneksi internet tidak tersedia. Periksa jaringan Anda.", "error");
        redirect(base_url('index.php?module=sync'));
    }
    
    // Execute sync
    list($successCount, $failCount, $errors) = $syncService->syncPending();
    
    if ($successCount > 0 && $failCount === 0) {
        setFlashToast("Sinkronisasi berhasil! {$successCount} data transaksi telah dicadangkan ke Google Sheets.", "success");
    } elseif ($successCount > 0 && $failCount > 0) {
        setFlashToast("Sinkronisasi sebagian berhasil. {$successCount} sukses, {$failCount} gagal. Kesalahan pertama: " . ($errors[0] ?? 'tidak dikenal'), "warning");
    } elseif ($successCount === 0 && $failCount > 0) {
        setFlashToast("Sinkronisasi gagal. Periksa log. Kesalahan: " . ($errors[0] ?? 'tidak dikenal'), "error");
    } else {
        setFlashToast("Antrean kosong. Tidak ada data transaksi baru untuk disinkronkan.", "info");
    }
    
} catch (Exception $e) {
    writeLog('Sync', 'ERROR', "Manual sync execution crash: " . $e->getMessage());
    setFlashToast("Terjadi kesalahan sistem saat sinkronisasi: " . $e->getMessage(), "error");
}

redirect(base_url('index.php?module=sync'));
