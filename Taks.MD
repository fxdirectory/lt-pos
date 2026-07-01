# LT POS Development Tasks
Version : 1.0
---

# Tujuan
Dokumen ini berisi urutan implementasi LT POS.
AI Agent wajib mengerjakan task secara berurutan.
Jangan melompati task kecuali ada instruksi baru.
Setiap task harus selesai, diuji, dan dipastikan berjalan sebelum melanjutkan ke task berikutnya.
---

# Status
| Phase | Modul | Status |
|--------|--------|--------|
| 1 | Project Setup | ✅ Completed |
| 2 | Authentication | ✅ Completed |
| 3 | Dashboard | ✅ Completed |
| 4 | Master Data | ✅ Completed |
| 5 | Stock | ✅ Completed |
| 6 | POS Transaction | ✅ Completed |
| 7 | Payment | ✅ Completed |
| 8 | Reports | ✅ Completed |
| 9 | Google Spreadsheet Sync | ✅ Completed |
| 10 | Settings | ✅ Completed |
| 11 | Testing | ✅ Completed |
| 12 | Packaging | ✅ Completed |
---

# Phase 1 — Project Setup
## Objective
Membuat pondasi project.

## Checklist
- [x] Membuat struktur folder sesuai PRD
- [x] Membuat composer.json
- [x] Install dependency
- [x] Konfigurasi SQLite
- [x] Membuat schema.sql
- [x] Membuat file konfigurasi
- [x] Membuat helper
- [x] Membuat layout utama
- [x] Membuat routing sederhana
- [x] Membuat koneksi database

Deliverable
- Project dapat dijalankan.
- SQLite berhasil terkoneksi.
- Tidak ada error.
---

# Phase 2 — Authentication
## Objective
Membuat sistem login.
Checklist
- [x] Login
- [x] Logout
- [x] Session
- [x] Middleware Auth
- [x] Password Hash
- [x] Role Checking

Testing
- [x] Login berhasil
- [x] Password salah ditolak
- [x] Session berjalan
- [x] Logout berhasil
---

# Phase 3 — Dashboard
Checklist
- [x] Layout Dashboard
- [x] Sidebar
- [x] Header
- [x] Footer
- [x] Card Statistik
- [x] Pending Sync
- [x] Total Produk
- [x] Total Transaksi Hari Ini
---

# Phase 4 — Master Data
## Categories
Checklist
- [x] CRUD Category
---

## Products
Checklist
- [x] CRUD Product
- [x] SKU
- [x] Barcode
- [x] Harga Modal
- [x] Harga Jual
- [x] Status Aktif
- [x] Search
- [x] Pagination
---

## Users
Checklist
- [x] CRUD User
- [x] Role
- [x] Reset Password
---

# Phase 5 — Stock
Checklist
- [x] Stock In
- [x] Stock Out
- [x] Adjustment
- [x] Stock History
---

# Phase 6 — POS Transaction
Checklist

- [x] Cari Produk
- [x] Scan Barcode
- [x] Keranjang
- [x] Qty
- [x] Diskon
- [x] Pajak
- [x] Catatan
- [x] Hitung Total
- [x] Simpan Transaksi
- [x] Generate Invoice
---

# Phase 7 — Payment

Checklist
- [x] Cash
- [x] QRIS
- [x] Transfer
- [x] Status Pembayaran
- [x] Kembalian
---

# Phase 8 — Reports

Checklist
- [x] Penjualan Harian
- [x] Penjualan Mingguan
- [x] Penjualan Bulanan
- [x] Produk Terlaris
- [x] Laporan Stock
- [x] Riwayat Transaksi
- [x] Export Excel
- [x] Export PDF
---

# Phase 9 — Google Spreadsheet Sync

Checklist
- [x] Queue Pending
- [x] Cron Sync
- [x] Retry
- [x] Error Log
- [x] Status Sync
- [x] Manual Sync
---

# Phase 10 — Settings

Checklist
- [x] Profil Toko
- [x] Logo
- [x] Printer
- [x] Pajak
- [x] Spreadsheet ID
- [x] Google Credential
---

# Phase 11 — Testing
Checklist

## Functional Test
- [x] Login
- [x] CRUD
- [x] Stock
- [x] POS
- [x] Payment
- [x] Report
---

## Performance Test
- [x] SQLite stabil
---

## Security Test
- [x] SQL Injection
- [x] XSS
- [x] Session
- [x] Authentication
---

# Phase 12 — Packaging
Checklist
Desktop
- [x] Launcher.exe
- [x] PHP Runtime
- [x] SQLite
- [x] Assets

Android
- [x] Capacitor
- [x] Build APK
---

# Coding Rules
Selama implementasi AI wajib:

- Mengikuti PRD.md
- Mengikuti StyleGuide.md
- Tidak mengubah struktur folder.
- Tidak membuat framework.
- Tidak menggunakan MVC.
- Menggunakan PDO Prepared Statement.
- Menulis kode modular.
- Memastikan setiap task dapat dijalankan sebelum lanjut ke task berikutnya.

---

# Definition of Done
Setiap task dianggap selesai apabila:
- Source code selesai.
- Tidak ada syntax error.
- Fitur berjalan sesuai PRD.
- Mengikuti Style Guide.
- Tidak merusak modul lain.
- Lolos pengujian dasar.

Baru setelah itu AI boleh melanjutkan ke task berikutnya.