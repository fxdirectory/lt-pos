<?php
// LT POS Google Spreadsheet Synchronization Service
// Version: 1.0

class SyncService {
    private PDO $db;
    private ?string $spreadsheetId = null;
    private ?string $credentialsPath = null;
    private ?\Google\Client $client = null;
    private ?\Google\Service\Sheets $service = null;
    
    public function __construct() {
        $this->db = db();
        $this->spreadsheetId = getSetting('spreadsheet_id', '');
        $this->credentialsPath = dirname(__DIR__) . '/storage/uploads/google-service-account.json';
    }
    
    /**
     * Check if Internet / Google connection is available
     * 
     * @return bool
     */
    public function isOnline(): bool {
        $connected = @fsockopen("www.google.com", 80, $errno, $errstr, 2);
        if ($connected) {
            fclose($connected);
            return true;
        }
        return false;
    }
    
    /**
     * Initialize Google Sheets Client
     * 
     * @throws Exception
     */
    private function initGoogleClient(): void {
        if ($this->client !== null) {
            return;
        }
        
        if (empty($this->spreadsheetId)) {
            throw new Exception("Spreadsheet ID belum dikonfigurasi di Pengaturan.");
        }
        
        if (!file_exists($this->credentialsPath)) {
            throw new Exception("Berkas Kredensial Akun Layanan JSON Google tidak ditemukan.");
        }
        
        try {
            $this->client = new \Google\Client();
            $this->client->setAuthConfig($this->credentialsPath);
            $this->client->setScopes([\Google\Service\Sheets::SPREADSHEETS]);
            $this->client->setAccessType('offline');
            
            $this->service = new \Google\Service\Sheets($this->client);
        } catch (Exception $e) {
            throw new Exception("Gagal inisialisasi Client Google API: " . $e->getMessage());
        }
    }
    
    /**
     * Verify and automatically create required sheets in Spreadsheet
     * 
     * @throws Exception
     */
    private function prepareSheets(): void {
        $this->initGoogleClient();
        
        try {
            $spreadsheet = $this->service->spreadsheets->get($this->spreadsheetId);
            $sheets = $spreadsheet->getSheets();
            $sheetTitles = [];
            
            foreach ($sheets as $s) {
                $sheetTitles[] = $s->getProperties()->getTitle();
            }
            
            $requests = [];
            
            // 1. Check & Create "Transaksi" sheet
            if (!in_array('Transaksi', $sheetTitles)) {
                $requests[] = new \Google\Service\Sheets\Request([
                    'addSheet' => [
                        'properties' => ['title' => 'Transaksi']
                    ]
                ]);
            }
            
            // 2. Check & Create "Item Transaksi" sheet
            if (!in_array('Item Transaksi', $sheetTitles)) {
                $requests[] = new \Google\Service\Sheets\Request([
                    'addSheet' => [
                        'properties' => ['title' => 'Item Transaksi']
                    ]
                ]);
            }
            
            // Execute batch update if any sheet needs to be created
            if (!empty($requests)) {
                $batchUpdate = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest(['requests' => $requests]);
                $this->service->spreadsheets->batchUpdate($this->spreadsheetId, $batchUpdate);
                
                // Write headers to "Transaksi"
                if (!in_array('Transaksi', $sheetTitles)) {
                    $txHeaders = ['ID Transaksi', 'Invoice', 'Tanggal Transaksi', 'Kasir', 'Subtotal', 'Diskon', 'Pajak', 'Total', 'Metode Bayar', 'Catatan', 'Tanggal Sinkronisasi'];
                    $this->appendValues('Transaksi!A1:K1', [$txHeaders]);
                }
                
                // Write headers to "Item Transaksi"
                if (!in_array('Item Transaksi', $sheetTitles)) {
                    $itemHeaders = ['ID Item', 'ID Transaksi', 'Invoice', 'SKU', 'Nama Produk', 'Qty', 'Harga Modal', 'Harga Jual', 'Subtotal'];
                    $this->appendValues('Item Transaksi!A1:I1', [$itemHeaders]);
                }
            }
        } catch (Exception $e) {
            throw new Exception("Gagal mempersiapkan sheet/tab Spreadsheet: " . $e->getMessage());
        }
    }
    
    /**
     * Helper to append array values to spreadsheet
     */
    private function appendValues(string $range, array $values): void {
        $body = new \Google\Service\Sheets\ValueRange(['values' => $values]);
        $params = ['valueInputOption' => 'USER_ENTERED'];
        $this->service->spreadsheets_values->append($this->spreadsheetId, $range, $body, $params);
    }
    
    /**
     * Sync all pending/failed records in SQLite to Google Sheets
     * 
     * @return array [success_count, fail_count, errors]
     */
    public function syncPending(): array {
        $successCount = 0;
        $failCount = 0;
        $errors = [];
        
        // 1. Validate internet connection
        if (!$this->isOnline()) {
            writeLog('Sync', 'WARNING', "Google Sync aborted: Internet connection offline.");
            return [0, 0, ["Koneksi internet tidak tersedia. Sinkronisasi dibatalkan."]];
        }
        
        try {
            // 2. Prepare sheets and verify Google credentials
            $this->prepareSheets();
        } catch (Exception $e) {
            writeLog('Sync', 'ERROR', "Google Sync init failed: " . $e->getMessage());
            return [0, 0, [$e->getMessage()]];
        }
        
        // 3. Query all pending sync logs
        try {
            $stmt = $this->db->query("
                SELECT * FROM sync_logs 
                WHERE sync_status IN ('pending', 'failed') 
                ORDER BY id ASC
            ");
            $logs = $stmt->fetchAll();
        } catch (PDOException $e) {
            writeLog('Sync', 'ERROR', "SQLite sync queue query failed: " . $e->getMessage());
            return [0, 0, ["Ggal membaca antrean database SQLite."]];
        }
        
        if (empty($logs)) {
            return [0, 0, []];
        }
        
        // 4. Loop logs and process sync
        foreach ($logs as $log) {
            $logId = intval($log['id']);
            $recordId = intval($log['record_id']);
            $tableName = $log['table_name'];
            
            if ($tableName === 'transactions') {
                try {
                    // Fetch transaction details
                    $txStmt = $this->db->prepare("
                        SELECT t.*, u.name as cashier_name 
                        FROM transactions t 
                        JOIN users u ON t.created_by = u.id 
                        WHERE t.id = :id LIMIT 1
                    ");
                    $txStmt->execute([':id' => $recordId]);
                    $tx = $txStmt->fetch();
                    
                    if (!$tx) {
                        // Record deleted locally, skip sync log
                        $this->db->prepare("DELETE FROM sync_logs WHERE id = :id")->execute([':id' => $logId]);
                        continue;
                    }
                    
                    // Fetch transaction items
                    $itemsStmt = $this->db->prepare("SELECT * FROM transaction_items WHERE transaction_id = :id");
                    $itemsStmt->execute([':id' => $recordId]);
                    $items = $itemsStmt->fetchAll();
                    
                    // Sync: Append to Google Sheet
                    // 1. Transaction row values
                    $txRow = [
                        $tx['id'],
                        $tx['invoice_no'],
                        date('d-m-Y H:i:s', strtotime($tx['created_at'])),
                        $tx['cashier_name'],
                        $tx['subtotal'],
                        $tx['discount'],
                        $tx['tax'],
                        $tx['total'],
                        strtoupper($tx['payment_method']),
                        $tx['notes'] ?? '',
                        date('d-m-Y H:i:s')
                    ];
                    $this->appendValues('Transaksi!A:K', [$txRow]);
                    
                    // 2. Transaction items rows values
                    $itemRows = [];
                    foreach ($items as $item) {
                        $itemRows[] = [
                            $item['id'],
                            $item['transaction_id'],
                            $tx['invoice_no'],
                            $item['sku'],
                            $item['name'],
                            $item['qty'],
                            $item['cost_price'],
                            $item['sell_price'],
                            $item['subtotal']
                        ];
                    }
                    if (!empty($itemRows)) {
                        $this->appendValues('Item Transaksi!A:I', $itemRows);
                    }
                    
                    // Transaction sync succeeded: Update status in database
                    $this->db->beginTransaction();
                    
                    // Update sync log
                    $upLog = $this->db->prepare("
                        UPDATE sync_logs 
                        SET sync_status = 'synced', error_message = NULL, synced_at = CURRENT_TIMESTAMP 
                        WHERE id = :id
                    ");
                    $upLog->execute([':id' => $logId]);
                    
                    // Update transaction sync_status
                    $upTx = $this->db->prepare("UPDATE transactions SET sync_status = 'synced', updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                    $upTx->execute([':id' => $recordId]);
                    
                    $this->db->commit();
                    $successCount++;
                    
                } catch (Exception $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    
                    $failCount++;
                    $errorMsg = $e->getMessage();
                    $errors[] = "Invoice {$tx['invoice_no']}: {$errorMsg}";
                    
                    // Update sync log status to failed
                    $upFailLog = $this->db->prepare("
                        UPDATE sync_logs 
                        SET sync_status = 'failed', error_message = :err, updated_at = CURRENT_TIMESTAMP 
                        WHERE id = :id
                    ");
                    $upFailLog->execute([':err' => $errorMsg, ':id' => $logId]);
                    
                    // Update transaction status to failed
                    $upFailTx = $this->db->prepare("UPDATE transactions SET sync_status = 'failed', updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                    $upFailTx->execute([':id' => $recordId]);
                    
                    writeLog('Sync', 'ERROR', "Failed to sync transaction ID {$recordId} ('{$tx['invoice_no']}'): {$errorMsg}");
                    
                    // Stop processing further items as connection or auth failed
                    break;
                }
            }
        }
        
        if ($successCount > 0) {
            writeLog('Sync', 'INFO', "Spreadsheet Sync completed. Synced: {$successCount} records. Failed: {$failCount} records.");
        }
        
        return [$successCount, $failCount, $errors];
    }
}
