<?php
// LT POS Logout Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

// Log out user if session exists
if (is_logged_in()) {
    $username = $_SESSION['username'];
    
    // Log audit trail
    writeLog('Auth', 'INFO', "User '{$username}' logged out successfully.");
    
    // Clear session variables
    $_SESSION = [];
    
    // Destroy session cookie if set
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), 
            '', 
            time() - 42000,
            $params["path"], 
            $params["domain"],
            $params["secure"], 
            $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

// Set success flash toast and redirect
setFlashToast("Anda berhasil keluar dari sistem.", "success");
redirect(base_url('index.php?module=login'));
