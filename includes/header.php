<?php
// LT POS Main Layout Header
// Version: 1.0

// Load config if needed, or assume functions.php is already loaded
if (!function_exists('base_url')) {
    require_once dirname(__DIR__) . '/includes/functions.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle ?? 'LT POS') ?></title>
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Main Style Guide CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <?php if (isset($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $cssFile): ?>
            <link rel="stylesheet" href="<?= base_url($cssFile) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <div class="app-container">
        <!-- Top Navbar -->
        <header class="navbar">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div class="navback">
                    <?php if (is_logged_in() && ($_GET['module'] ?? 'dashboard') !== 'dashboard'): ?>
                        <button class="back-btn" onclick="window.history.length > 1 ? window.history.back() : window.location.href='<?= base_url('index.php') ?>';" aria-label="Go Back">
                            <i class="bi bi-chevron-left" style="font-size: 18px;"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                <div class="navbar-brand">
                    <i class="bi bi-shop-window"></i>
                    <span><?= sanitize(getSetting('shop_name', 'LT POS')) ?></span>
                </div>
            </div>
            
            <?php if (is_logged_in()): ?>
                <?php $userRole = $_SESSION['role'] ?? ''; ?>
                <nav class="navbar-menu-desktop">
                    <a href="<?= base_url('index.php?module=dashboard') ?>" class="nav-link <?= isActiveModule('dashboard') ?>">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a href="<?= base_url('index.php?module=transactions') ?>" class="nav-link <?= isActiveModule('transactions') ?>">
                        <i class="bi bi-calculator"></i> POS
                    </a>
                    <a href="<?= base_url('index.php?module=products') ?>" class="nav-link <?= isActiveModule('products') ?>">
                        <i class="bi bi-box-seam"></i> Produk
                    </a>
                    <a href="<?= base_url('index.php?module=stock') ?>" class="nav-link <?= isActiveModule('stock') ?>">
                        <i class="bi bi-arrow-down-up"></i> Stok
                    </a>
                    <?php if ($userRole === 'owner'): ?>
                        <a href="<?= base_url('index.php?module=users') ?>" class="nav-link <?= isActiveModule('users') ?>">
                            <i class="bi bi-people"></i> User
                        </a>
                    <?php endif; ?>
                    <a href="<?= base_url('index.php?module=reports') ?>" class="nav-link <?= isActiveModule('reports') ?>">
                        <i class="bi bi-file-earmark-bar-graph"></i> Laporan
                    </a>
                    <a href="<?= base_url('index.php?module=sync') ?>" class="nav-link <?= isActiveModule('sync') ?>">
                        <i class="bi bi-arrow-repeat"></i> Sync
                    </a>
                    <?php if ($userRole === 'owner'): ?>
                        <a href="<?= base_url('index.php?module=settings') ?>" class="nav-link <?= isActiveModule('settings') ?>">
                            <i class="bi bi-gear"></i> Setelan
                        </a>
                    <?php endif; ?>
                </nav>
                
                <div style="display: flex; align-items: center; gap: 16px;">
                    <div class="navbar-user">
                        <div class="user-info">
                            <div class="user-name"><?= sanitize($_SESSION['name'] ?? $_SESSION['username']) ?></div>
                            <div class="user-role"><?= sanitize(ucfirst($_SESSION['role'] ?? 'Kasir')) ?></div>
                        </div>
                        <!-- Logout form or link -->
                        <a href="<?= base_url('modules/login/logout.php') ?>" class="logout-btn" onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </a>
                    </div>
                    
                    <button class="menu-toggle-btn" id="menuToggle" aria-label="Toggle Menu">
                        <i class="bi bi-list" style="font-size: 20px;"></i>
                    </button>
                </div>
            <?php endif; ?>
        </header>

        <div style="display: flex; flex: 1;">
            <!-- Sidebar will be included next -->
