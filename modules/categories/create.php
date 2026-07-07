<?php
// LT POS Create Category Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Tambah Kategori - LT POS";
?>

<div style="margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin-top: 10px;">Tambah Kategori Baru</h1>
    <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=categories&action=save') ?>" method="POST" autocomplete="off">
        <div class="form-group">
            <label for="name" class="form-label">Nama Kategori <span style="color: red;">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama kategori (contoh: Makanan)" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="description" class="form-label">Deskripsi</label>
            <textarea name="description" id="description" class="form-control" placeholder="Masukkan deskripsi singkat kategori (opsional)"></textarea>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px; justify-content:space-between;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan Kategori
            </button>
            <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
