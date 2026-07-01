<?php
// LT POS Create User Form
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Tambah User - LT POS";
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=users') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Tambah User Baru</h1>
</div>

<div class="card" style="max-width: 600px;">
    <form action="<?= base_url('index.php?module=users&action=save') ?>" method="POST" autocomplete="off">
        <div class="form-group">
            <label for="name" class="form-label">Nama Lengkap <span style="color: red;">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama lengkap user" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="username" class="form-label">Username <span style="color: red;">*</span></label>
            <input type="text" name="username" id="username" class="form-control" placeholder="Contoh: kasirbaru" required>
        </div>
        
        <div class="form-group">
            <label for="password" class="form-label">Password <span style="color: red;">*</span></label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password (min 6 karakter)" required>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label for="role" class="form-label">Hak Akses / Role</label>
                <select name="role" id="role" class="form-control">
                    <option value="kasir">Kasir</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="status" class="form-label">Status Akun</label>
                <select name="status" id="status" class="form-control">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan User
            </button>
            <a href="<?= base_url('index.php?module=users') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
