<?php
// LT POS Save Settings Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('index.php?module=settings'));
}

$shopName = trim($_POST['shop_name'] ?? '');
$shopAddress = trim($_POST['shop_address'] ?? '');
$shopTax = trim($_POST['shop_tax'] ?? '0');
$shopPrinter = trim($_POST['shop_printer'] ?? 'Thermal 58mm');
$spreadsheetId = trim($_POST['spreadsheet_id'] ?? '');

// Basic validations
if (empty($shopName) || empty($shopAddress) || empty($shopPrinter)) {
    setFlashToast("Nama Toko, Alamat Toko, dan Printer wajib diisi.", "error");
    redirect(base_url('index.php?module=settings'));
}

try {
    // 1. Update basic settings in SQLite settings table
    setSetting('shop_name', $shopName);
    setSetting('shop_address', $shopAddress);
    setSetting('shop_tax', $shopTax);
    setSetting('shop_printer', $shopPrinter);
    setSetting('spreadsheet_id', $spreadsheetId);
    
    $paymentTransferBank = trim($_POST['payment_transfer_bank'] ?? '');
    setSetting('payment_transfer_bank', $paymentTransferBank);
    
    // Ensure upload directory exists
    $uploadDir = dirname(dirname(__DIR__)) . '/storage/uploads';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // 2. Handle Logo Upload
    if (isset($_FILES['shop_logo']) && $_FILES['shop_logo']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['shop_logo']['tmp_name'];
        $fileName = $_FILES['shop_logo']['name'];
        $fileSize = $_FILES['shop_logo']['size'];
        $fileType = $_FILES['shop_logo']['type'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];
        
        if (in_array($fileExtension, $allowedExtensions) && in_array($fileType, $allowedMimes)) {
            if ($fileSize <= 1048576) { // 1MB Max
                $newFileName = 'logo.' . $fileExtension;
                $destPath = $uploadDir . '/' . $newFileName;
                
                // Remove old logo if extension is different
                $oldLogo = getSetting('shop_logo', '');
                if (!empty($oldLogo) && file_exists(dirname(dirname(__DIR__)) . '/' . $oldLogo) && $oldLogo !== 'storage/uploads/' . $newFileName) {
                    unlink(dirname(dirname(__DIR__)) . '/' . $oldLogo);
                }
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    setSetting('shop_logo', 'storage/uploads/' . $newFileName);
                    writeLog('Settings', 'INFO', "Shop logo updated successfully: storage/uploads/{$newFileName}");
                } else {
                    setFlashToast("Gagal memindahkan berkas logo terunggah.", "error");
                }
            } else {
                setFlashToast("Ukuran logo melebihi batas 1MB.", "warning");
            }
        } else {
            setFlashToast("Format logo tidak didukung. Hanya diperbolehkan format PNG atau JPG.", "warning");
        }
    }
    
    // 2b. Handle QRIS Image Upload
    if (isset($_FILES['payment_qris_image']) && $_FILES['payment_qris_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['payment_qris_image']['tmp_name'];
        $fileName = $_FILES['payment_qris_image']['name'];
        $fileSize = $_FILES['payment_qris_image']['size'];
        $fileType = $_FILES['payment_qris_image']['type'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];
        
        if (in_array($fileExtension, $allowedExtensions) && in_array($fileType, $allowedMimes)) {
            if ($fileSize <= 1048576) { // 1MB Max
                $newFileName = 'qris.' . $fileExtension;
                $destPath = $uploadDir . '/' . $newFileName;
                
                // Remove old QRIS image if extension is different
                $oldQris = getSetting('payment_qris_image', '');
                if (!empty($oldQris) && file_exists(dirname(dirname(__DIR__)) . '/' . $oldQris) && $oldQris !== 'storage/uploads/' . $newFileName) {
                    unlink(dirname(dirname(__DIR__)) . '/' . $oldQris);
                }
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    setSetting('payment_qris_image', 'storage/uploads/' . $newFileName);
                    writeLog('Settings', 'INFO', "QRIS payment image updated successfully: storage/uploads/{$newFileName}");
                } else {
                    setFlashToast("Gagal memindahkan berkas QRIS terunggah.", "error");
                }
            } else {
                setFlashToast("Ukuran berkas QRIS melebihi batas 1MB.", "warning");
            }
        } else {
            setFlashToast("Format QRIS tidak didukung. Hanya diperbolehkan format PNG atau JPG.", "warning");
        }
    }
    
    // 3. Handle Google Service Account JSON Upload
    if (isset($_FILES['google_credentials']) && $_FILES['google_credentials']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['google_credentials']['tmp_name'];
        $fileName = $_FILES['google_credentials']['name'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        if ($fileExtension === 'json') {
            $jsonContent = file_get_contents($fileTmpPath);
            $parsedJson = json_decode($jsonContent, true);
            
            // Validate Google Credentials structure
            if ($parsedJson && isset($parsedJson['type']) && $parsedJson['type'] === 'service_account' && isset($parsedJson['private_key'])) {
                $destPath = $uploadDir . '/google-service-account.json';
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    setSetting('google_service_account', 'storage/uploads/google-service-account.json');
                    writeLog('Settings', 'INFO', "Google Service Account credentials JSON uploaded successfully.");
                } else {
                    setFlashToast("Gagal menyimpan berkas JSON Google.", "error");
                }
            } else {
                setFlashToast("Format berkas JSON bukan Akun Layanan (Service Account) Google yang valid.", "warning");
            }
        } else {
            setFlashToast("Berkas kredensial harus bertipe JSON (.json).", "warning");
        }
    }
    
    writeLog('Settings', 'INFO', "General settings updated successfully by Owner.");
    setFlashToast("Pengaturan berhasil disimpan.", "success");

} catch (Exception $e) {
    writeLog('Settings', 'ERROR', "Failed to save settings: " . $e->getMessage());
    setFlashToast("Gagal menyimpan pengaturan.", "error");
}

redirect(base_url('index.php?module=settings'));
