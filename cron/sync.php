<?php
// LT POS Standalone Cron Sync Script (CLI or HTTP)
// Version: 1.0

// Make sure output is plain text if run via browser/HTTP
if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain');
}

$rootDir = dirname(__DIR__);

// Load Composer Autoloader
if (file_exists($rootDir . '/vendor/autoload.php')) {
    require_once $rootDir . '/vendor/autoload.php';
}

// Load Global Helpers (config, database, etc.)
require_once $rootDir . '/includes/functions.php';

// Load SyncService Class
require_once $rootDir . '/includes/SyncService.php';

echo "[" . date('Y-m-d H:i:s') . "] Starting Google Spreadsheet background synchronization...\n";

try {
    $syncService = new SyncService();
    
    // Check connection
    if (!$syncService->isOnline()) {
        echo "[" . date('Y-m-d H:i:s') . "] Aborted: Offline. Google connection is unreachable.\n";
        exit(0);
    }
    
    // Execute synchronization queue
    list($successCount, $failCount, $errors) = $syncService->syncPending();
    
    echo "[" . date('Y-m-d H:i:s') . "] Sync finished summary:\n";
    echo "  - Synced successfully: {$successCount} records\n";
    echo "  - Failed to sync: {$failCount} records\n";
    
    if (!empty($errors)) {
        echo "  - Errors encountered:\n";
        foreach ($errors as $err) {
            echo "    * " . $err . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "[" . date('Y-m-d H:i:s') . "] Fatal Error: " . $e->getMessage() . "\n";
    writeLog('Cron', 'ERROR', "Background sync failed: " . $e->getMessage());
    exit(1);
}

exit(0);
