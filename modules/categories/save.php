<?php
// LT POS Save Category Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('index.php?module=categories'));
}

$id = intval($_GET['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($name)) {
    setFlashToast("Nama kategori wajib diisi.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=categories&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=categories&action=create"));
    }
}

try {
    $db = db();
    
    // Check if category name is already taken by another category
    if ($id > 0) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE name = :name AND id != :id");
        $stmt->execute([':name' => $name, ':id' => $id]);
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE name = :name");
        $stmt->execute([':name' => $name]);
    }
    
    if ($stmt->fetchColumn() > 0) {
        setFlashToast("Kategori dengan nama tersebut sudah terdaftar.", "warning");
        if ($id > 0) {
            redirect(base_url("index.php?module=categories&action=edit&id={$id}"));
        } else {
            redirect(base_url("index.php?module=categories&action=create"));
        }
    }
    
    if ($id > 0) {
        // Update existing category
        $stmt = $db->prepare("UPDATE categories SET name = :name, description = :description, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':id' => $id
        ]);
        
        writeLog('Categories', 'INFO', "Category ID {$id} updated successfully. Name: {$name}.");
        setFlashToast("Kategori berhasil diperbarui.", "success");
    } else {
        // Insert new category
        $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (:name, :description)");
        $stmt->execute([
            ':name' => $name,
            ':description' => $description
        ]);
        
        $newId = $db->lastInsertId();
        writeLog('Categories', 'INFO', "Category ID {$newId} created successfully. Name: {$name}.");
        setFlashToast("Kategori baru berhasil ditambahkan.", "success");
    }
    
    redirect(base_url('index.php?module=categories'));

} catch (Exception $e) {
    writeLog('Categories', 'ERROR', "Failed to save category (ID: {$id}): " . $e->getMessage());
    setFlashToast("Terjadi kesalahan database.", "error");
    if ($id > 0) {
        redirect(base_url("index.php?module=categories&action=edit&id={$id}"));
    } else {
        redirect(base_url("index.php?module=categories&action=create"));
    }
}
