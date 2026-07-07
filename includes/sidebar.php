<?php
// LT POS Sidebar Navigation
// Version: 1.0

if (!function_exists('is_logged_in')) {
    require_once dirname(__DIR__) . '/includes/functions.php';
}

$currentModule = $_GET['module'] ?? 'dashboard';
$userRole = $_SESSION['role'] ?? '';

// Helper to determine if a menu item is active
$isActive = function($moduleName) use ($currentModule) {
    return $currentModule === $moduleName ? 'active' : '';
};
?>
<aside class="sidebar">
    <ul class="sidebar-menu">
        <!-- Dashboard -->
        <li class="sidebar-item <?= $isActive('dashboard') ?>">
            <a href="<?= base_url('index.php?module=dashboard') ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <!-- POS Transaction (Cashier & Owner) -->
        <li class="sidebar-item <?= $isActive('transactions') ?>">
            <a href="<?= base_url('index.php?module=transactions') ?>">
                <i class="bi bi-calculator"></i>
                <span>Transaksi</span>
            </a>
        </li>

        <!-- Products Master Data (Owner & Kasir read-only or Owner only? Let's give Kasir read, but CRUD is Owner. We check role per module action. Let's show menu for appropriate roles) -->
        <li class="sidebar-item <?= $isActive('products') ?>">
            <a href="<?= base_url('index.php?module=products') ?>">
                <i class="bi bi-box-seam"></i>
                <span>Produk</span>
            </a>
        </li>

        <!-- Stock History / Entry (Owner & Kasir) -->
        <li class="sidebar-item <?= $isActive('stock') ?>">
            <a href="<?= base_url('index.php?module=stock') ?>">
                <i class="bi bi-arrow-left-right"></i>
                <span>Stok</span>
            </a>
        </li>

        <!-- Users Management (Owner Only) -->
        <?php if ($userRole === 'owner'): ?>
            <li class="sidebar-item <?= $isActive('users') ?>">
                <a href="<?= base_url('index.php?module=users') ?>">
                    <i class="bi bi-people"></i>
                    <span>User</span>
                </a>
            </li>
        <?php endif; ?>

        <!-- Reports (Owner Only or Both? PRD says Reports can be accessed, usually by Owner. Let's show for Owner or Kasir, but Owner has full reports access) -->
        <li class="sidebar-item <?= $isActive('reports') ?>">
            <a href="<?= base_url('index.php?module=reports') ?>">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Laporan</span>
            </a>
        </li>

        <!-- Google Sheet Sync -->
        <li class="sidebar-item <?= $isActive('sync') ?>">
            <a href="<?= base_url('index.php?module=sync') ?>">
                <i class="bi bi-arrow-repeat"></i>
                <span>Sync</span>
            </a>
        </li>

        <!-- Settings (Owner Only) -->
        <?php if ($userRole === 'owner'): ?>
            <li class="sidebar-item <?= $isActive('settings') ?>">
                <a href="<?= base_url('index.php?module=settings') ?>">
                    <i class="bi bi-gear"></i>
                    <span>Setelan</span>
                </a>
            </li>
        <?php endif; ?>
        
        <!-- Separator & Logout Button for Mobile/Tablet only -->
        <li class="sidebar-item sidebar-logout-item" style="border-top: 1px solid #E2E8F0; margin-top: auto; padding-top: 8px;">
            <a href="<?= base_url('modules/login/logout.php') ?>" onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                <i class="bi bi-box-arrow-right" style="color: #EF4444;"></i>
                <span style="color: #EF4444; font-weight: 600;">Keluar</span>
            </a>
        </li>
    </ul>
</aside>

<!-- Open Main Content Wrapper -->
<div class="content-wrapper">
    <main class="main-content">
