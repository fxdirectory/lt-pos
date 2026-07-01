<?php
// LT POS Global Helper Functions
// Version: 1.0

// Require configuration to initialize constants and sessions
require_once dirname(__DIR__) . '/config/app.php';

/**
 * Get SQLite PDO Database Connection (Singleton)
 * 
 * @return PDO
 * @throws Exception
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = require dirname(__DIR__) . '/config/database.php';
    }
    return $pdo;
}

/**
 * Escape output to prevent XSS attacks
 * 
 * @param mixed $data
 * @return string
 */
function sanitize(mixed $data): string {
    if ($data === null) {
        return '';
    }
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

/**
 * Send uniform JSON response and end execution
 * 
 * @param bool $success
 * @param string $message
 * @param array $data
 * @return void
 */
function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

/**
 * Write log to storage/logs/app.log
 * Format: YYYY-MM-DD HH:MM:SS | Module | Level | Message
 * 
 * @param string $module
 * @param string $level (INFO, WARNING, ERROR)
 * @param string $message
 * @return void
 */
function writeLog(string $module, string $level, string $message): void {
    $logDir = dirname(__DIR__) . '/storage/logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $date = date('Y-m-d H:i:s');
    $logMessage = "{$date} | {$module} | " . strtoupper($level) . " | {$message}" . PHP_EOL;
    file_put_contents($logDir . '/app.log', $logMessage, FILE_APPEND);
}

/**
 * Format numeric value to Indonesian Rupiah currency format
 * 
 * @param float|int $amount
 * @return string
 */
function formatRupiah(float|int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Get base URL of the application
 * 
 * @param string $path
 * @return string
 */
function base_url(string $path = ''): string {
    static $baseUrl = null;
    if ($baseUrl === null) {
        $config = require dirname(__DIR__) . '/config/app.php';
        $baseUrl = rtrim($config['base_url'], '/');
    }
    return $baseUrl . '/' . ltrim($path, '/');
}

/**
 * Safe redirect to a URL
 * 
 * @param string $url
 * @return void
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

/**
 * Check if the user is authenticated
 * 
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Enforce authentication, redirect to login page if unauthenticated
 * 
 * @return void
 */
function checkAuth(): void {
    if (!is_logged_in()) {
        redirect(base_url('modules/login/index.php'));
    }
}

/**
 * Enforce role authorization, display error or redirect if unauthorized
 * 
 * @param string $role
 * @return void
 */
function checkRole(string $role): void {
    checkAuth();
    if ($_SESSION['role'] !== $role) {
        // Log unauthorized attempt
        writeLog('Auth', 'WARNING', "User " . $_SESSION['username'] . " attempted unauthorized access to a page requiring role: {$role}");
        
        // Show unauthorized message nicely
        http_response_code(403);
        include dirname(__DIR__) . '/includes/header.php';
        include dirname(__DIR__) . '/includes/sidebar.php';
        echo '<div class="main-content"><div class="alert alert-danger"><h3>Akses Ditolak</h3><p>Anda tidak memiliki hak akses untuk halaman ini.</p></div></div>';
        include dirname(__DIR__) . '/includes/footer.php';
        exit;
    }
}

/**
 * Get value of a setting from settings table
 * 
 * @param string $key
 * @param string $default
 * @return string
 */
function getSetting(string $key, string $default = ''): string {
    try {
        $db = db();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();
        return $row ? (string)$row['setting_value'] : $default;
    } catch (Exception $e) {
        writeLog('Settings', 'ERROR', "Failed to get setting {$key}: " . $e->getMessage());
        return $default;
    }
}

/**
 * Set/update value of a setting in settings table
 * 
 * @param string $key
 * @param string $value
 * @return bool
 */
function setSetting(string $key, string $value): bool {
    try {
        $db = db();
        $stmt = $db->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value, updated_at) VALUES (:key, :value, CURRENT_TIMESTAMP)");
        return $stmt->execute([
            ':key' => $key,
            ':value' => $value
        ]);
    } catch (Exception $e) {
        writeLog('Settings', 'ERROR', "Failed to set setting {$key}: " . $e->getMessage());
        return false;
    }
}

/**
 * Set a flash toast notification cookie for the frontend
 * 
 * @param string $message
 * @param string $type
 * @return void
 */
function setFlashToast(string $message, string $type = 'info'): void {
    $data = json_encode(['message' => $message, 'type' => $type]);
    // Set cookie for 10 seconds, accessible by javascript, SameSite=Lax
    setcookie('flash_toast', $data, time() + 10, '/', '', false, false);
}

/**
 * Determine if a module is currently active
 * 
 * @param string $moduleName
 * @return string
 */
function isActiveModule(string $moduleName): string {
    $currentModule = $_GET['module'] ?? 'dashboard';
    return $currentModule === $moduleName ? 'active' : '';
}
