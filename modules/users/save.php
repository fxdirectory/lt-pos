<?php
// LT POS Save User Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('index.php?module=users'));
}

$id = intval($_GET['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$username = strtolower(trim($_POST['username'] ?? ''));
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'kasir';
$status = intval($_POST['status'] ?? 1);

$currentUserId = $_SESSION['user_id'];

// Safety checks for self-editing
if ($id === $currentUserId) {
    $role = 'owner';
    $status = 1;
}

// Basic validation
if (empty($name) || empty($username)) {
    setFlashToast("Nama Lengkap dan Username wajib diisi.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=users&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=users&action=create"));
    }
}

if ($id === 0 && empty($password)) {
    setFlashToast("Password wajib diisi untuk user baru.", "error");
    redirect(base_url("index.php?module=users&action=create"));
}

try {
    $db = db();
    
    // Check username uniqueness
    if ($id > 0) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username AND id != :id");
        $stmt->execute([':username' => $username, ':id' => $id]);
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
    }
    
    if ($stmt->fetchColumn() > 0) {
        setFlashToast("Username '{$username}' sudah terdaftar.", "warning");
        if ($id > 0) {
            redirect(base_url("index.php?module=users&action=edit&id={$id}"));
        } else {
            redirect(base_url("index.php?module=users&action=create"));
        }
    }
    
    if ($id > 0) {
        // Edit User
        if (!empty($password)) {
            // Update details and password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("
                UPDATE users 
                SET name = :name, username = :username, password = :password, role = :role, status = :status, updated_at = CURRENT_TIMESTAMP 
                WHERE id = :id
            ");
            $stmt->execute([
                ':name' => $name,
                ':username' => $username,
                ':password' => $hashedPassword,
                ':role' => $role,
                ':status' => $status,
                ':id' => $id
            ]);
            writeLog('Users', 'INFO', "User ID {$id} details and password updated successfully.");
        } else {
            // Update details only (no password change)
            $stmt = $db->prepare("
                UPDATE users 
                SET name = :name, username = :username, role = :role, status = :status, updated_at = CURRENT_TIMESTAMP 
                WHERE id = :id
            ");
            $stmt->execute([
                ':name' => $name,
                ':username' => $username,
                ':role' => $role,
                ':status' => $status,
                ':id' => $id
            ]);
            writeLog('Users', 'INFO', "User ID {$id} details updated successfully.");
        }
        
        // If we updated our own info, update session name immediately
        if ($id === $currentUserId) {
            $_SESSION['name'] = $name;
            $_SESSION['username'] = $username;
        }
        
        setFlashToast("User berhasil diperbarui.", "success");
    } else {
        // Create User
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            INSERT INTO users (name, username, password, role, status) 
            VALUES (:name, :username, :password, :role, :status)
        ");
        $stmt->execute([
            ':name' => $name,
            ':username' => $username,
            ':password' => $hashedPassword,
            ':role' => $role,
            ':status' => $status
        ]);
        
        $newUserId = $db->lastInsertId();
        writeLog('Users', 'INFO', "User ID {$newUserId} ('{$username}') created successfully. Role: {$role}.");
        setFlashToast("User baru berhasil ditambahkan.", "success");
    }
    
    redirect(base_url('index.php?module=users'));

} catch (Exception $e) {
    writeLog('Users', 'ERROR', "Failed to save user (ID: {$id}): " . $e->getMessage());
    setFlashToast("Terjadi kesalahan database.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=users&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=users&action=create"));
    }
}
