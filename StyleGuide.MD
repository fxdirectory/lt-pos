# LT POS Style Guide
Version: 1.0
---

# 1. Tujuan
Dokumen ini menjadi standar implementasi seluruh source code LT POS.
Seluruh AI Agent maupun developer wajib mengikuti panduan ini agar struktur project tetap konsisten.
---

# 2. Prinsip Pengembangan
Gunakan prinsip berikut selama pengembangan.
- Keep It Simple
- Readability First
- Modular
- Reusable
- Offline First
- Native PHP Only
Hindari over engineering.
---

# 3. Coding Standard
Mengikuti standar PSR-12 sejauh masih sesuai dengan project Native PHP.
## Indent
- 4 Spaces
- Tidak menggunakan Tab
Contoh
if ($user) {
    echo "Login";
}
---

## Encoding
UTF-8
Line Ending
LF
---

# 4. Naming Convention
## Variable
camelCase
Contoh
$productName
$totalPrice
$stockQty
---

## Function
camelCase
Contoh
saveTransaction()
createInvoice()
syncGoogleSheet()
---

## Class
PascalCase
ProductModel
SyncService
GoogleSheet
---

## Constant
UPPER_CASE
APP_NAME
DB_PATH
SYNC_INTERVAL
---

## Database
snake_case
products
transaction_items
stock_history
created_at
updated_at
---

## File PHP
Gunakan lowercase.
products.php
edit.php
save.php
delete.php
---

# 5. Folder Convention
modules/
Setiap modul memiliki struktur yang sama.
modules/
products/
index.php
create.php
edit.php
delete.php
save.php
api.php
---

Jangan mencampur kode modul lain.
Misalnya
Transaction tidak boleh berada di folder Product.
---

# 6. Database Convention
Gunakan SQLite.
Semua query menggunakan Prepared Statement.
Contoh
SELECT
INSERT
UPDATE
DELETE
harus menggunakan binding parameter.
Dilarang membuat query dengan string concatenation.
SALAH
$sql = "SELECT * FROM users WHERE username='$username'";
BENAR
$stmt = $db->prepare(...)
---

# 7. UI Style
Tema:
- Simple
- gradasi desain
- Tidak menggunakan efek berlebihan.
---

Border Radius
2px
---

Shadow
Soft Shadow
---

Spacing
8
16
24
32
---

Button
Primary
Grey

Success
Green

Danger
Red

Warning
Orange
---

Icon
Gunakan Bootstrap Icons.
---

# 8. Layout
Seluruh halaman menggunakan layout yang sama.
- Header + Navbar
- Content
- Footer
---

Header + Navbar
- Tinggi: 50px
- Fixed Position
---

# 9. Warna
Primary
#64748B

Secondary
#adadad

Success
#22C55E

Danger
#EF4444

Warning
#F59E0B

Background
#F8FAFC

Text
#1E293B
---

# 10. Typography

Font
Inter
- Fallback
- Segoe UI
- Arial
- Sans-serif

Ukuran
H1: 28px
H2: 20px
H3: 16px
Body: 12px
Small: 10px
---

# 11. Form Style

- Seluruh form menggunakan style yang sama.
- Label berada di atas.
- Field memiliki tinggi 40px.
- Gunakan placeholder.
- Field wajib diberi validasi.
---

# 12. Table Style

Gunakan
- Hover
- Striped
- Responsive
- Sticky Header
- Pagination
- Search
---

# 13. Notification

Gunakan Popup Notification.
Jenis:
- Success
- Error
- Warning
- Info
Tidak menggunakan alert browser.

---

# 14. JavaScript

Gunakan Vanilla JavaScript.
Pisahkan setiap modul.
Contoh
assets/js/
products.js
transaction.js
reports.js
sync.js
---

Hindari inline JavaScript.
SALAH
<button onclick="save()">

BENAR
document.querySelector(...)
---

# 15. CSS
Pisahkan berdasarkan modul.
assets/css/
app.css
products.css
transaction.css
login.css
---

Jangan menuliskan style langsung di HTML.
---

# 16. Security Standard
Password
password_hash()
password_verify()
Session
Regenerate Session ID setelah login.
Escape Output
htmlspecialchars()
Database
Prepared Statement
Upload
Validasi MIME Type
Validasi ukuran file
---

# 17. Error Handling
Jangan menggunakan
die()
exit()
untuk menampilkan error.
Gunakan
try
catch
dan simpan log ke
storage/logs/

---

# 18. Logging
Seluruh error dicatat.
Format
Tanggal
Module
Level
Message
Contoh
2026-07-01 10:30:11
Transaction
ERROR
Stock not found
---

# 19. Google Spreadsheet
Seluruh proses sinkronisasi berada pada
modules/sync/
Tidak boleh dipanggil langsung dari halaman transaksi.
Transaksi hanya membuat data Pending.
Cron bertugas melakukan sinkronisasi.
---

# 20. Performance
Jangan melakukan query berulang.
Gunakan LIMIT jika diperlukan.
Hindari SELECT *
Gunakan index pada kolom yang sering dicari.
---

# 21. Code Comment
Gunakan komentar seperlunya.
Komentar menjelaskan alasan, bukan menjelaskan syntax.
SALAH
// increment i
$i++;
BENAR
// Update stok setelah transaksi selesai
---

# 22. Git Convention
Branch
main
develop
feature/nama-fitur
fix/nama-bug
Commit
feat:
fix:
refactor:
style:
docs:
---

# 23. AI Development Rules
AI Agent wajib:
✓ Mengikuti struktur folder pada PRD
✓ Tidak membuat framework sendiri
✓ Tidak mengubah arsitektur project
✓ Tidak menggunakan MVC
✓ Tidak menambahkan dependency tanpa persetujuan
✓ Menghasilkan kode yang sederhana dan mudah dipahami
✓ Selalu menggunakan Prepared Statement
✓ Selalu membuat kode modular
✓ Menghindari duplikasi kode
