<?php
// LT POS Login Module
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

// Redirect if already logged in
if (is_logged_in()) {
    redirect(base_url('index.php?module=dashboard'));
}

$error = '';

// Fetch all active users for dropdown
$usersList = [];
try {
    $db = db();
    $usersList = $db->query("SELECT username, name FROM users WHERE status = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    writeLog('Auth', 'ERROR', "Failed to fetch users list for login dropdown: " . $e->getMessage());
}

// Handle POST login request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan Password wajib diisi.';
    } else {
        try {
            $db = db();
            // Fetch active user
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :username AND status = 1 LIMIT 1");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID for security
                session_regenerate_id(true);
                
                // Store user information in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                
                // Write audit log
                writeLog('Auth', 'INFO', "User '{$username}' logged in successfully (Role: {$user['role']}).");
                
                // Set flash toast cookie (valid for 10 seconds, lax SameSite)
                setFlashToast("Selamat datang kembali, " . $user['name'] . "!", "success");
                
                // Redirect to dashboard
                redirect(base_url('index.php?module=dashboard'));
            } else {
                $error = 'Username atau Password salah.';
                writeLog('Auth', 'WARNING', "Failed login attempt for username '{$username}'.");
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem. Silakan hubungi admin.';
            writeLog('Auth', 'ERROR', "Database error during login: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LT POS</title>
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Login Style Sheet -->
    <link rel="stylesheet" href="<?= base_url('assets/css/login.css') ?>">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-shop-window"></i>
                </div>
                <h1 class="login-title">lt-POS</h1>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>
            
            <form action="" method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <select name="username" id="username" class="form-control" required autofocus style="padding: 4px 12px;">
                        <option value="" disabled <?= !isset($_POST['username']) ? 'selected' : '' ?>>Pilih Username</option>
                        <?php foreach ($usersList as $u): ?>
                            <option value="<?= sanitize($u['username']) ?>" <?= (isset($_POST['username']) && $_POST['username'] === $u['username']) ? 'selected' : '' ?>>
                                <?= sanitize($u['name']) ?> (<?= sanitize($u['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk
                </button>
            </form>
        </div>
    </div>
    
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>
    <!-- Global app JS for toast notifications -->
    <script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
