<?php
// LT POS Create Category Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Tambah Kategori - LT POS";
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Tambah Kategori Baru</h1>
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
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan Kategori
            </button>
            <a href="<?= base_url('index.php?module=categories') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
