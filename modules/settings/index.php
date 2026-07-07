<?php
// LT POS Settings Page
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

$pageTitle = "Pengaturan Toko - LT POS";

// Load settings from database
$shopName = getSetting('shop_name', 'LT POS Toko');
$shopAddress = getSetting('shop_address', '');
$shopTax = getSetting('shop_tax', '0');
$shopPrinter = getSetting('shop_printer', 'Thermal 58mm');
$spreadsheetId = getSetting('spreadsheet_id', '');
$logoPath = getSetting('shop_logo', '');
$transferBank = getSetting('payment_transfer_bank', '');
$qrisImagePath = getSetting('payment_qris_image', '');

// Check if credentials JSON exists
$credentialsPath = dirname(dirname(__DIR__)) . '/storage/uploads/google-service-account.json';
$credentialsUploaded = file_exists($credentialsPath);
?>

<div style="margin-bottom: 24px;">
    <h1>Pengaturan Toko & Google Sync</h1>
</div>

<div class="card" style="max-width: 800px;">
    <form action="<?= base_url('index.php?module=settings&action=save') ?>" method="POST" enctype="multipart/form-data" autocomplete="off">
        
        <!-- Section 1: Profil Toko -->
        <h3 style="border-bottom: 1px solid #E2E8F0; padding-bottom: 8px; margin-bottom: 16px; color: #64748B;">
            <i class="bi bi-shop"></i> Profil & Identitas Toko
        </h3>
        
        <div class="settings-form-grid">
            <div class="form-group">
                <label for="shop_name" class="form-label">Nama Toko <span style="color: red;">*</span></label>
                <input type="text" name="shop_name" id="shop_name" class="form-control" placeholder="Nama toko Anda" value="<?= sanitize($shopName) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="shop_logo" class="form-label">Logo Toko (.png / .jpg, maks 1MB)</label>
                <input type="file" name="shop_logo" id="shop_logo" class="form-control" accept="image/png, image/jpeg" style="padding-top: 6px;">
                <?php if (!empty($logoPath) && file_exists(dirname(dirname(__DIR__)) . '/' . $logoPath)): ?>
                    <div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
                        <img src="<?= base_url($logoPath) ?>" alt="Logo Toko" style="max-height: 40px; border: 1px solid #CBD5E1; border-radius: 2px;">
                        <span style="font-size: 10px; color: #64748B;">Logo Aktif</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="form-group">
            <label for="shop_address" class="form-label">Alamat Toko <span style="color: red;">*</span></label>
            <textarea name="shop_address" id="shop_address" class="form-control" placeholder="Masukkan alamat lengkap toko" required><?= sanitize($shopAddress) ?></textarea>
        </div>
        
        <div class="settings-form-grid">
            <div class="form-group">
                <label for="shop_tax" class="form-label">Pajak Transaksi Kasir (%) <span style="color: red;">*</span></label>
                <input type="number" name="shop_tax" id="shop_tax" class="form-control" placeholder="0" min="0" max="100" value="<?= sanitize($shopTax) ?>" required>
                <small style="color: #64748B;">Gunakan angka 0 jika tidak ada pengenaan PPN/pajak pada transaksi belanja.</small>
            </div>
            
            <div class="form-group">
                <label for="shop_printer" class="form-label">Nama / Model Printer Struk <span style="color: red;">*</span></label>
                <input type="text" name="shop_printer" id="shop_printer" class="form-control" placeholder="Contoh: Thermal 58mm" value="<?= sanitize($shopPrinter) ?>" required>
            </div>
        </div>
        
        <!-- Section 2: Integrasi Google Spreadsheet -->
        <h3 style="border-bottom: 1px solid #E2E8F0; padding-bottom: 8px; margin-top: 32px; margin-bottom: 16px; color: #64748B;">
            <i class="bi bi-cloud-arrow-up"></i> Sinkronisasi Google Spreadsheet
        </h3>
        
        <div class="form-group">
            <label for="spreadsheet_id" class="form-label">Google Spreadsheet ID</label>
            <input type="text" name="spreadsheet_id" id="spreadsheet_id" class="form-control" placeholder="Masukkan ID spreadsheet dari url spreadsheet" value="<?= sanitize($spreadsheetId) ?>">
            <small style="color: #64748B;">Dapat disalin dari URL Spreadsheet: <code>https://docs.google.com/spreadsheets/d/<strong>[SPREADSHEET_ID]</strong>/edit</code></small>
        </div>
        
        <div class="form-group">
            <label for="google_credentials" class="form-label">Google Service Account Credentials JSON</label>
            <input type="file" name="google_credentials" id="google_credentials" class="form-control" accept=".json" style="padding-top: 6px;">
            
            <div style="margin-top: 8px;">
                <?php if ($credentialsUploaded): ?>
                    <span style="color: #166534; background-color: #DCFCE7; padding: 4px 8px; border-radius: 2px; font-weight: 600; font-size: 10px; display: inline-flex; align-items: center; gap: 4px;">
                        <i class="bi bi-check-circle-fill"></i> Credentials JSON Terunggah & Aktif
                    </span>
                    <div style="margin-top: 4px; font-size: 10px; color: #64748B;">
                        Pastikan Anda telah membagikan akses edit (*Editor*) Spreadsheet Anda ke alamat email service account yang tercantum dalam berkas JSON kredensial tersebut.
                    </div>
                <?php else: ?>
                    <span style="color: #991B1B; background-color: #FEE2E2; padding: 4px 8px; border-radius: 2px; font-weight: 600; font-size: 10px; display: inline-flex; align-items: center; gap: 4px;">
                        <i class="bi bi-exclamation-triangle-fill"></i> Credentials JSON Belum Terunggah
                    </span>
                    <div style="margin-top: 4px; font-size: 10px; color: #64748B;">
                        Unggah berkas konfigurasi JSON Service Account Google Cloud Console untuk mengaktifkan sinkronisasi otomatis.
                    </div>
                <?php endif; ?>
        </div>
        
        <!-- Section 3: Metode Pembayaran Digital (QRIS & Transfer) -->
        <h3 style="border-bottom: 1px solid #E2E8F0; padding-bottom: 8px; margin-top: 32px; margin-bottom: 16px; color: #64748B;">
            <i class="bi bi-credit-card"></i> Metode Pembayaran Digital
        </h3>
        
        <div class="settings-form-grid">
            <div class="form-group">
                <label for="payment_qris_image" class="form-label">Upload QR Code QRIS (.png / .jpg, maks 1MB)</label>
                <input type="file" name="payment_qris_image" id="payment_qris_image" class="form-control" accept="image/png, image/jpeg" style="padding-top: 6px;">
                <?php if (!empty($qrisImagePath) && file_exists(dirname(dirname(__DIR__)) . '/' . $qrisImagePath)): ?>
                    <div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
                        <img src="<?= base_url($qrisImagePath) ?>" alt="QRIS QR" style="max-height: 80px; border: 1px solid #CBD5E1; border-radius: 2px;">
                        <span style="font-size: 10px; color: #64748B;">QRIS Terpasang</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="payment_transfer_bank" class="form-label">Detail Rekening Bank (Transfer)</label>
                <textarea name="payment_transfer_bank" id="payment_transfer_bank" class="form-control" placeholder="Contoh: Bank BCA 123-456-7890 a/n Toko Jayadi" style="height: 80px;"><?= sanitize($transferBank) ?></textarea>
                <small style="color: #64748B;">Informasi rekening akan ditampilkan kepada kasir/pelanggan ketika metode pembayaran 'Transfer' dipilih.</small>
            </div>
        </div>
        
        <div style="margin-top: 32px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
