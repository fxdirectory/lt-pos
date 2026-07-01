<?php
// LT POS Edit Category Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$id = intval($_GET['id'] ?? 0);

try {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setFlashToast("Kategori tidak ditemukan.", "error");
        redirect(base_url('index.php?module=categories'));
    }
} catch (Exception $e) {
    writeLog('Categories', 'ERROR', "Failed to fetch category id {$id}: " . $e->getMessage());
    setFlashToast("Gagal memproses permintaan.", "error");
    redirect(base_url('index.php?module=categories'));
}

$pageTitle = "Edit Kategori - LT POS";
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Edit Kategori</h1>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=categories&action=save&id=' . $category['id']) ?>" method="POST" autocomplete="off">
        <div class="form-group">
            <label for="name" class="form-label">Nama Kategori <span style="color: red;">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama kategori" value="<?= sanitize($category['name']) ?>" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="description" class="form-label">Deskripsi</label>
            <textarea name="description" id="description" class="form-control" placeholder="Masukkan deskripsi singkat kategori"><?= sanitize($category['description']) ?></textarea>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Perbarui Kategori
            </button>
            <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
