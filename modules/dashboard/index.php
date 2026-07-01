<?php
// LT POS Dashboard Module
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

// Set page headers for layout
$pageTitle = "Dashboard - LT POS";
$extraCss = ['assets/css/dashboard.css'];

// Query data for cards
$pendingSyncCount = 0;
$totalProductsCount = 0;
$todaySalesAmount = 0.00;

try {
    $db = db();
    
    // 1. Get Pending Sync Count (Transactions with status 'pending')
    $pendingSyncCount = $db->query("SELECT COUNT(*) FROM transactions WHERE sync_status = 'pending'")->fetchColumn();
    
    // 2. Get Total Products Count
    $totalProductsCount = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    
    // 3. Get Today's Sales Amount (Completed/Paid transactions today)
    // Using SQLite date functions to match local current date
    $todaySalesAmount = $db->query("SELECT COALESCE(SUM(total), 0) FROM transactions WHERE DATE(created_at) = DATE('now', 'localtime') AND payment_status = 'paid'")->fetchColumn();

} catch (Exception $e) {
    writeLog('Dashboard', 'ERROR', "Failed to load dashboard metrics: " . $e->getMessage());
}

$userName = $_SESSION['name'] ?? $_SESSION['username'];
$userRole = ucfirst($_SESSION['role'] ?? 'Kasir');
?>
<div class="dashboard-welcome">
    <h2>Selamat Datang, <?= sanitize($userName) ?>!</h2>
    <p>Anda masuk sebagai <strong><?= sanitize($userRole) ?></strong>. Berikut adalah ringkasan operasional toko hari ini.</p>
</div>

<!-- Dashboard Stats Grid -->
<div class="dashboard-grid">
    <!-- Pending Sync Card -->
    <div class="stat-card stat-card-pending">
        <div class="stat-card-info">
            <span class="stat-card-label">Pending Sync</span>
            <span class="stat-card-value"><?= number_format($pendingSyncCount, 0, ',', '.') ?></span>
        </div>
        <div class="stat-card-icon">
            <i class="bi bi-cloud-arrow-up"></i>
        </div>
    </div>
    
    <!-- Total Products Card -->
    <div class="stat-card stat-card-products">
        <div class="stat-card-info">
            <span class="stat-card-label">Total Produk</span>
            <span class="stat-card-value"><?= number_format($totalProductsCount, 0, ',', '.') ?></span>
        </div>
        <div class="stat-card-icon">
            <i class="bi bi-box-seam"></i>
        </div>
    </div>
    
    <!-- Today's Sales Card -->
    <div class="stat-card stat-card-sales">
        <div class="stat-card-info">
            <span class="stat-card-label">Omset Hari Ini</span>
            <span class="stat-card-value"><?= formatRupiah($todaySalesAmount) ?></span>
        </div>
        <div class="stat-card-icon">
            <i class="bi bi-currency-dollar"></i>
        </div>
    </div>
</div>

<!-- Quick Actions Card (Premium design touch) -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Akses Cepat Menu</h3>
    </div>
    <div style="display: flex; gap: 16px; flex-wrap: wrap;">
        <a href="<?= base_url('index.php?module=transactions') ?>" class="btn btn-primary">
            <i class="bi bi-calculator"></i> Mulai Transaksi Baru
        </a>
        <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary">
            <i class="bi bi-plus-circle"></i> Kelola Produk
        </a>
        <a href="<?= base_url('index.php?module=reports') ?>" class="btn btn-secondary">
            <i class="bi bi-file-earmark-bar-graph"></i> Lihat Laporan
        </a>
        <a href="<?= base_url('index.php?module=sync') ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-repeat"></i> Sinkronisasi GSheet
        </a>
    </div>
</div>
