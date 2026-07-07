<?php
// LT POS Sync Dashboard Page
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

if (!defined('APP_RUNNING')) {
    redirect(base_url('index.php?module=sync'));
}

checkAuth();

$pageTitle = "Sinkronisasi Google Spreadsheet - LT POS";

require_once dirname(dirname(__DIR__)) . '/includes/SyncService.php';
$syncService = new SyncService();

$isOnline = $syncService->isOnline();

try {
    $db = db();
    
    // Count stats
    $pendingCount = $db->query("SELECT COUNT(*) FROM sync_logs WHERE sync_status IN ('pending', 'failed')")->fetchColumn();
    $syncedCount = $db->query("SELECT COUNT(*) FROM sync_logs WHERE sync_status = 'synced'")->fetchColumn();
    $lastSyncTime = $db->query("SELECT MAX(synced_at) FROM sync_logs WHERE sync_status = 'synced'")->fetchColumn();
    
    // Fetch recent sync logs
    $stmt = $db->query("
        SELECT * FROM sync_logs 
        ORDER BY id DESC 
        LIMIT 20
    ");
    $syncLogs = $stmt->fetchAll();
    
} catch (Exception $e) {
    writeLog('Sync', 'ERROR', "Failed to load sync dashboard metrics: " . $e->getMessage());
    $pendingCount = 0;
    $syncedCount = 0;
    $lastSyncTime = null;
    $syncLogs = [];
    $error = "Gagal memuat data monitoring sinkronisasi.";
}

// Google Spreadsheet link
$spreadsheetId = getSetting('spreadsheet_id', '');
$spreadsheetUrl = !empty($spreadsheetId) ? "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/edit" : "#";
?>

<div class="products-header-row">
    <div style="margin-bottom: 16px;">
        <h1>Sinkronisasi Google Spreadsheet</h1>
    </div>
    
    <div class="products-action-buttons">
        <?php if ($isOnline && $pendingCount > 0): ?>
            <a href="<?= base_url('index.php?module=sync&action=run') ?>" class="btn btn-primary">
                <i class="bi bi-arrow-repeat"></i> Sinkronkan Sekarang
            </a>
        <?php else: ?>
            <button class="btn btn-secondary" style="opacity: 0.5; cursor: not-allowed;" disabled>
                <i class="bi bi-arrow-repeat"></i> Sinkronkan Sekarang
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endif; ?>

<!-- Status Row -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px;">
    <!-- Internet connection status -->
    <div class="card" style="padding: 16px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0;">
        <div>
            <div style="font-size: 10px; text-transform: uppercase; font-weight: 600; color: #64748B;">Koneksi Internet</div>
            <div style="font-size: 16px; font-weight: 700; margin-top: 4px; display: flex; align-items: center; gap: 6px;">
                <?php if ($isOnline): ?>
                    <span style="color: #22C55E;"><i class="bi bi-wifi"></i> Online</span>
                <?php else: ?>
                    <span style="color: #EF4444;"><i class="bi bi-wifi-off"></i> Offline</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Pending Sync queue count -->
    <div class="card" style="padding: 16px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0; border-left: 4px solid #F59E0B;">
        <div>
            <div style="font-size: 10px; text-transform: uppercase; font-weight: 600; color: #64748B;">Antrean Tertunda</div>
            <div style="font-size: 20px; font-weight: 700; color: #D97706; margin-top: 4px;"><?= number_format($pendingCount, 0, ',', '.') ?></div>
        </div>
    </div>
    
    <!-- Synced records count -->
    <div class="card" style="padding: 16px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0; border-left: 4px solid #22C55E;">
        <div>
            <div style="font-size: 10px; text-transform: uppercase; font-weight: 600; color: #64748B;">Sukses Sinkron</div>
            <div style="font-size: 20px; font-weight: 700; color: #16A34A; margin-top: 4px;"><?= number_format($syncedCount, 0, ',', '.') ?></div>
        </div>
    </div>
    
    <!-- Last Sync Time -->
    <div class="card" style="padding: 16px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0; border-left: 4px solid #3B82F6;">
        <div>
            <div style="font-size: 10px; text-transform: uppercase; font-weight: 600; color: #64748B;">Waktu Sync Terakhir</div>
            <div style="font-size: 12px; font-weight: 700; color: #1E293B; margin-top: 8px;">
                <?= $lastSyncTime ? sanitize(date('d/m/Y H:i:s', strtotime($lastSyncTime))) : '<span style="color:#adadad;">Belum pernah</span>' ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($spreadsheetId)): ?>
    <div class="card" style="margin-bottom: 24px; padding: 16px; background-color: #E0F2FE; border-color: #BAE6FD;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 8px; color: #0369A1;">
                <i class="bi bi-file-earmark-spreadsheet" style="font-size: 20px;"></i>
                <span>Tautan Backup Google Spreadsheet Anda sudah terhubung.</span>
            </div>
            <a href="<?= $spreadsheetUrl ?>" class="btn btn-primary btn-sm" target="_blank" style="background-color: #0284C7; border-color: #0284C7; height: 32px;">
                <i class="bi bi-box-arrow-up-right"></i> Buka Google Sheet
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- Sync Logs Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">20 Log Aktivitas Sinkronisasi Terakhir</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th style="width: 80px;">Log ID</th>
                    <th>Tabel Data</th>
                    <th>Record ID</th>
                    <th>Aksi</th>
                    <th style="text-align: center; width: 120px;">Status</th>
                    <th style="width: 180px;">Tanggal Sinkronisasi</th>
                    <th>Pesan Kesalahan (Error)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($syncLogs)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #64748B;">Belum ada log antrean sinkronisasi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($syncLogs as $log): ?>
                        <?php
                            $statusText = '';
                            $statusBg = '';
                            $statusColor = '';
                            switch($log['sync_status']) {
                                case 'synced':
                                    $statusText = 'Synced';
                                    $statusBg = '#DCFCE7';
                                    $statusColor = '#166534';
                                    break;
                                case 'pending':
                                    $statusText = 'Pending';
                                    $statusBg = '#FEF3C7';
                                    $statusColor = '#92400E';
                                    break;
                                case 'failed':
                                    $statusText = 'Failed';
                                    $statusBg = '#FEE2E2';
                                    $statusColor = '#991B1B';
                                    break;
                            }
                        ?>
                        <tr>
                            <td><?= sanitize($log['id']) ?></td>
                            <td><code><?= sanitize($log['table_name']) ?></code></td>
                            <td><?= sanitize($log['record_id']) ?></td>
                            <td><span style="text-transform: uppercase; font-weight: 500; font-size: 10px;"><?= sanitize($log['action']) ?></span></td>
                            <td style="text-align: center;">
                                <span style="background-color: <?= $statusBg ?>; color: <?= $statusColor ?>; padding: 2px 6px; border-radius: 2px; font-weight: 600; font-size: 10px;">
                                    <?= sanitize($statusText) ?>
                                </span>
                            </td>
                            <td>
                                <?= $log['synced_at'] ? sanitize(date('d/m/Y H:i:s', strtotime($log['synced_at']))) : '<span style="color:#adadad;">-</span>' ?>
                            </td>
                            <td style="color: #EF4444; font-family: monospace; font-size: 10px;" title="<?= sanitize($log['error_message']) ?>">
                                <?= $log['error_message'] ? sanitize(substr($log['error_message'], 0, 50)) . (strlen($log['error_message']) > 50 ? '...' : '') : '<span style="color:#adadad;">-</span>' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
