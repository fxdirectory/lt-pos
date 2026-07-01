<?php
// LT POS Application Configuration
// Version: 1.0

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Define basic path constants
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
    define('CONFIG_PATH', ROOT_PATH . '/config');
    define('DATABASE_PATH', ROOT_PATH . '/database');
    define('INCLUDES_PATH', ROOT_PATH . '/includes');
    define('MODULES_PATH', ROOT_PATH . '/modules');
    define('STORAGE_PATH', ROOT_PATH . '/storage');
    define('LOG_PATH', STORAGE_PATH . '/logs');
    define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
}

// Start session if not started yet
if (session_status() === PHP_SESSION_NONE) {
    // Set secure session cookie parameters if HTTPS is used
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => $secure,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true
    ]);
}

// Calculate base_url dynamically by matching project root with document root
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
$relativeUrl = '';
if (!empty($docRoot) && stripos($projectRoot, $docRoot) === 0) {
    $relativeUrl = substr($projectRoot, strlen($docRoot));
}
$relativeUrl = str_replace('\\', '/', $relativeUrl);
$relativeUrl = rtrim($relativeUrl, '/');

$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http');
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host . $relativeUrl;

// Return config array
return [
    'app_name' => 'LT POS',
    'app_version' => '1.0',
    'base_url' => $baseUrl,
    'timezone' => 'Asia/Jakarta',
    'session_prefix' => 'lt_pos_',
];
