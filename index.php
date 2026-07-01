<?php
// LT POS Front Controller & Router
// Version: 1.0

// Define application running constant to protect direct access to modules
define('APP_RUNNING', true);

// Load Composer Autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Load Global Helpers (which also loads config/app.php and starts session)
require_once __DIR__ . '/includes/functions.php';

// Get current module and action
$module = $_GET['module'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';

// Sanitize inputs
$module = preg_replace('/[^a-zA-Z0-9_-]/', '', $module);
$action = preg_replace('/[^a-zA-Z0-9_-]/', '', $action);

// Enforce authentication (except for login module)
if ($module !== 'login') {
    checkAuth();
}

// Build target path
$modulePath = __DIR__ . "/modules/{$module}/{$action}.php";

// If module is dashboard and doesn't exist yet, we can fall back to a simple view in Phase 1
if ($module === 'dashboard' && $action === 'index' && !file_exists($modulePath)) {
    // Create default dashboard dir and index file if not exists
    $dashDir = __DIR__ . "/modules/dashboard";
    if (!file_exists($dashDir)) {
        mkdir($dashDir, 0777, true);
    }
    file_put_contents($dashDir . '/index.php', '<?php $pageTitle = "Dashboard - LT POS"; ?><h1>Dashboard</h1><p>Selamat datang di aplikasi LT POS!</p>');
}

// Check if target file exists
if (!file_exists($modulePath)) {
    // Log error
    writeLog('Router', 'WARNING', "Requested route not found: modules/{$module}/{$action}.php");
    
    // Show 404
    http_response_code(404);
    $pageTitle = "Halaman Tidak Ditemukan";
    include __DIR__ . '/includes/header.php';
    include __DIR__ . '/includes/sidebar.php';
    echo '<div class="main-content"><h1>404 - Halaman Tidak Ditemukan</h1><p>Maaf, halaman yang Anda cari tidak tersedia.</p></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Determine if we need to include layout (Header, Sidebar, Footer)
// Do not use layout if:
// 1. Module is login (login has its own clean page structure)
// 2. Action starts with 'api_' or is 'api'
// 3. Action is 'save', 'delete', or 'post' (form submissions / actions)
// 4. Request is explicitly AJAX
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
$isApi = (str_starts_with($action, 'api') || in_array($action, ['save', 'delete', 'post']));
$useLayout = ($module !== 'login' && !$isApi && !$isAjax);

if ($useLayout) {
    // Set default page title if not set in module (but we include header.php *after* loading module data, 
    // or we can buffer output to let module set the title dynamically)
    ob_start();
    include $modulePath;
    $moduleContent = ob_get_clean();
    
    // Set default page title if not defined
    if (!isset($pageTitle)) {
        $pageTitle = ucfirst($module) . ' - ' . getSetting('shop_name', 'LT POS');
    }
    
    // Render layout with buffered content
    include __DIR__ . '/includes/header.php';
    include __DIR__ . '/includes/sidebar.php';
    echo $moduleContent;
    include __DIR__ . '/includes/footer.php';
} else {
    // API/Action response, load direct
    include $modulePath;
}
