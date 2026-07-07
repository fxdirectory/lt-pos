<?php
// LT POS Product Excel Import Handler
// Version: 1.0

if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

checkRole('owner');

// 1. Handle Template Download Request
if (isset($_GET['download_template'])) {
    try {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import');
        
        // Write headers
        $headers = [
            'SKU', 
            'Barcode', 
            'Nama Produk', 
            'Kategori', 
            'Harga Modal', 
            'Harga Jual', 
            'Stok Awal', 
            'Status (1=Aktif, 0=Nonaktif)'
        ];
        
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
        
        // Header styling
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        
        // Sample data rows
        $samples = [
            ['PRD-001', '89999991111', 'Kecap Manis ABC 135ml', 'Bumbu Dapur', 7500, 9000, 25, 1],
            ['PRD-002', '89999992222', 'Sabun Mandi Lifebuoy 85g', 'Kebutuhan Mandi', 3200, 4000, 50, 1]
        ];
        
        foreach ($samples as $rowIndex => $rowVal) {
            $rowNum = $rowIndex + 2;
            foreach ($rowVal as $colIndex => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValue($colLetter . $rowNum, $val);
            }
        }
        
        // Download headers
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="template_import_produk.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    } catch (Exception $e) {
        writeLog('ProductsImport', 'ERROR', "Gagal membuat template excel: " . $e->getMessage());
        die("Gagal mengunduh template: " . $e->getMessage());
    }
}

$pageTitle = "Import Produk dari Excel - LT POS";

$message = null;
$messageType = 'info';

// 2. Handle File Upload & Processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['import_file']['tmp_name'];
        $fileName = $_FILES['import_file']['name'];
        
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['xlsx', 'xls'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            try {
                $db = db();
                
                // Load Spreadsheet
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fileTmpPath);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray(null, true, true, true);
                
                // Basic validation of header row
                if (count($rows) < 2) {
                    throw new Exception("Berkas Excel kosong atau tidak memiliki baris data.");
                }
                
                $inserted = 0;
                $updated = 0;
                $skipped = 0;
                $errors = [];
                
                // Begin SQLite transaction
                $db->beginTransaction();
                
                // Read rows starting from row 2
                foreach ($rows as $rowIndex => $row) {
                    if ($rowIndex === 1) {
                        continue; // Skip header
                    }
                    
                    $sku = strtoupper(trim($row['A'] ?? ''));
                    $barcode = trim($row['B'] ?? '');
                    $name = trim($row['C'] ?? '');
                    $categoryName = trim($row['D'] ?? '');
                    $costPrice = floatval($row['E'] ?? 0);
                    $sellPrice = floatval($row['F'] ?? 0);
                    $stockQty = intval($row['G'] ?? 0);
                    $status = intval($row['H'] ?? 1);
                    
                    // Validation
                    if (empty($sku) || empty($name)) {
                        $skipped++;
                        $errors[] = "Baris {$rowIndex}: SKU atau Nama Produk kosong (Dilewati).";
                        continue;
                    }
                    
                    if ($costPrice < 0 || $sellPrice < 0) {
                        $skipped++;
                        $errors[] = "Baris {$rowIndex}: Harga modal/jual negatif (Dilewati).";
                        continue;
                    }
                    
                    // 1. Process Category
                    $categoryId = null;
                    if (!empty($categoryName)) {
                        $catStmt = $db->prepare("SELECT id FROM categories WHERE name = :name LIMIT 1");
                        $catStmt->execute([':name' => $categoryName]);
                        $cat = $catStmt->fetch();
                        
                        if ($cat) {
                            $categoryId = intval($cat['id']);
                        } else {
                            // Create new category
                            $insCatStmt = $db->prepare("INSERT INTO categories (name) VALUES (:name)");
                            $insCatStmt->execute([':name' => $categoryName]);
                            $categoryId = intval($db->lastInsertId());
                            writeLog('ProductsImport', 'INFO', "Created category '{$categoryName}' on the fly.");
                        }
                    }
                    
                    // 2. Check if product SKU exists
                    $prodStmt = $db->prepare("SELECT id, stock_qty FROM products WHERE sku = :sku LIMIT 1");
                    $prodStmt->execute([':sku' => $sku]);
                    $product = $prodStmt->fetch();
                    
                    if ($product) {
                        // Product exists, update it!
                        $productId = intval($product['id']);
                        $oldStock = intval($product['stock_qty']);
                        
                        $updStmt = $db->prepare("
                            UPDATE products 
                            SET barcode = :barcode, name = :name, category_id = :category_id,
                                cost_price = :cost_price, sell_price = :sell_price, status = :status, updated_at = CURRENT_TIMESTAMP
                            WHERE id = :id
                        ");
                        $updStmt->execute([
                            ':barcode' => !empty($barcode) ? $barcode : null,
                            ':name' => $name,
                            ':category_id' => $categoryId,
                            ':cost_price' => $costPrice,
                            ':sell_price' => $sellPrice,
                            ':status' => $status,
                            ':id' => $productId
                        ]);
                        
                        // Calculate stock diff
                        $diff = $stockQty - $oldStock;
                        if ($diff !== 0) {
                            // Update stock_qty
                            $db->prepare("UPDATE products SET stock_qty = :stock WHERE id = :id")->execute([
                                ':stock' => $stockQty,
                                ':id' => $productId
                            ]);
                            
                            $moveType = $diff > 0 ? 'in' : 'out';
                            $moveQty = abs($diff);
                            $remarks = 'Import Excel (Penyesuaian stok)';
                            
                            // Log movement
                            $db->prepare("
                                INSERT INTO stocks (product_id, qty, type, remarks) 
                                VALUES (:product_id, :qty, :type, :remarks)
                            ")->execute([
                                ':product_id' => $productId,
                                ':qty' => $moveQty,
                                ':type' => $moveType,
                                ':remarks' => $remarks
                            ]);
                            
                            $db->prepare("
                                INSERT INTO stock_history (product_id, qty_before, qty_after, type, remarks, created_by) 
                                VALUES (:product_id, :before, :after, :type, :remarks, :created_by)
                            ")->execute([
                                ':product_id' => $productId,
                                ':before' => $oldStock,
                                ':after' => $stockQty,
                                ':type' => $moveType,
                                ':remarks' => $remarks,
                                ':created_by' => $_SESSION['user_id']
                            ]);
                        }
                        
                        $updated++;
                    } else {
                        // Product does not exist, insert it!
                        $insStmt = $db->prepare("
                            INSERT INTO products (sku, barcode, name, category_id, cost_price, sell_price, stock_qty, status)
                            VALUES (:sku, :barcode, :name, :category_id, :cost_price, :sell_price, :stock_qty, :status)
                        ");
                        $insStmt->execute([
                            ':sku' => $sku,
                            ':barcode' => !empty($barcode) ? $barcode : null,
                            ':name' => $name,
                            ':category_id' => $categoryId,
                            ':cost_price' => $costPrice,
                            ':sell_price' => $sellPrice,
                            ':stock_qty' => $stockQty,
                            ':status' => $status
                        ]);
                        
                        $newProductId = intval($db->lastInsertId());
                        
                        // Log stock movement if initial stock was provided
                        if ($stockQty > 0) {
                            $remarks = 'Import Excel (Stok awal)';
                            $db->prepare("
                                INSERT INTO stocks (product_id, qty, type, remarks) 
                                VALUES (:product_id, :qty, 'in', :remarks)
                            ")->execute([
                                ':product_id' => $newProductId,
                                ':qty' => $stockQty,
                                ':remarks' => $remarks
                            ]);
                            
                            $db->prepare("
                                INSERT INTO stock_history (product_id, qty_before, qty_after, type, remarks, created_by) 
                                VALUES (:product_id, 0, :qty_after, 'in', :remarks, :created_by)
                            ")->execute([
                                ':product_id' => $newProductId,
                                ':qty_after' => $stockQty,
                                ':remarks' => $remarks,
                                ':created_by' => $_SESSION['user_id']
                            ]);
                        }
                        
                        $inserted++;
                    }
                }
                
                $db->commit();
                
                writeLog('ProductsImport', 'INFO', "Import Excel completed: {$inserted} inserted, {$updated} updated, {$skipped} skipped.");
                
                $successMsg = "Import berhasil! {$inserted} produk baru ditambahkan, {$updated} produk diperbarui.";
                if ($skipped > 0) {
                    $successMsg .= " Sebanyak {$skipped} baris dilewati karena tidak valid.";
                }
                
                setFlashToast($successMsg, "success");
                
                if (!empty($errors)) {
                    $_SESSION['import_errors'] = $errors;
                }
                
                redirect(base_url('index.php?module=products'));
                
            } catch (Exception $e) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                writeLog('ProductsImport', 'ERROR', "Gagal import excel: " . $e->getMessage());
                $message = "Gagal memproses berkas Excel: " . $e->getMessage();
                $messageType = "error";
            }
        } else {
            $message = "Format berkas tidak didukung. Harap unggah berkas .xlsx atau .xls.";
            $messageType = "warning";
        }
    } else {
        $message = "Gagal mengunggah berkas. Pastikan ukuran tidak terlalu besar.";
        $messageType = "error";
    }
}
?>

<div style="margin-bottom: 24px;">
    <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <h1 style="margin-top: 16px;">Import Produk dari Excel</h1>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'warning' ? 'warning' : 'info') ?>" style="margin-bottom: 20px;">
        <i class="bi bi-exclamation-circle-fill"></i> <?= sanitize($message) ?>
    </div>
<?php endif; ?>

<div class="card" style="max-width: 650px;">
    <h3 style="border-bottom: 1px solid #E2E8F0; padding-bottom: 8px; margin-bottom: 16px; color: #64748B;">
        <i class="bi bi-upload"></i> Unggah File Excel
    </h3>
    
    <div style="background-color: #F8FAFC; border: 1px solid #E2E8F0; padding: 16px; border-radius: 2px; margin-bottom: 24px;">
        <h4 style="margin-top: 0; color: #1E293B;"><i class="bi bi-info-circle-fill" style="color: #3B82F6;"></i> Petunjuk Pengisian</h4>
        <ol style="margin-bottom: 0; padding-left: 20px; font-size: 12px; color: #475569; line-height: 1.6;">
            <li>Unduh berkas template Excel yang disediakan di bawah ini sebagai acuan format kolom.</li>
            <li>Kolom <strong>SKU</strong> dan <strong>Nama Produk</strong> wajib diisi dan tidak boleh kosong.</li>
            <li>Kolom <strong>Kategori</strong> bersifat opsional. Jika nama kategori baru ditulis, sistem otomatis akan menambah kategori baru tersebut.</li>
            <li>Jika <strong>SKU</strong> yang diunggah sudah ada di database, data produk lama akan <strong>diperbarui (update)</strong> dan stok disesuaikan secara dinamis.</li>
            <li>Pastikan penulisan nominal harga modal, harga jual, dan stok awal menggunakan angka murni (tanpa format titik/Rp).</li>
        </ol>
        
        <div style="margin-top: 16px;">
            <a href="<?= base_url('index.php?module=products&action=import&download_template=1') ?>" class="btn" style="background-color: #10B981; color: white; font-size: 11px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="bi bi-download"></i> Unduh Template Excel (.xlsx)
            </a>
        </div>
    </div>
    
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="import_file" class="form-label" style="font-weight: 600;">Pilih Berkas Excel (.xlsx / .xls) <span style="color: red;">*</span></label>
            <input type="file" name="import_file" id="import_file" class="form-control" accept=".xlsx, .xls" required style="padding-top: 6px;">
            <small style="color: #64748B;">Batas ukuran berkas maksimal 5MB.</small>
        </div>
        
        <div style="margin-top: 24px; display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary" style="background-color: #16A34A; border-color: #16A34A;">
                <i class="bi bi-check-circle"></i> Mulai Proses Import
            </button>
            <a href="<?= base_url('index.php?module=products') ?>" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
