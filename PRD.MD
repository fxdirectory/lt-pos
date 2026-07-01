# Product Requirements Document (PRD)

## 1. Ringkasan Proyek
* *Nama Proyek:* LT POS
* *Deskripsi:* LT POS adalah aplikasi Point of Sale (POS) berbasis PHP Native yang dirancang khusus untuk UMKM. Aplikasi mengutamakan konsep Offline First, di mana seluruh transaksi disimpan terlebih dahulu di SQLite dan akan disinkronkan ke Google Spreadsheet ketika koneksi internet tersedia. Aplikasi Point Of Sales sederhana dan simple yang berjalan lokal berbasis desktop/mobile untuk UMKM, toko kecil dan usaha kecil. Aplikasi ini sangat ringan dijalankan.
* *Target Pengguna:* UMKM, toko kecil dan usaha kecil yang menggunakan komputer atau laptop spesifikasi rendah maupun perangkat mobile yang rendah

## 2. Tujuan & Solusi
* *Masalah:* kebanyakan aplikasi point of sale menggunakan database diluar service tidak dalam satu perangkat dan bahkan harus online untuk mengaksesnya (berbasis web ataupun databasenya online) serta pembuatan aplikasi harus menggunakan bahasa pemrograman yang tinggi dan struktur project yang kompleks. Belum juga biasanya aplikasi POS kebanyakan menu terlalu kompleks sehingga pengguna UMKM atau pedagang kecil menjadi bingung menggunakanya dan beberapa fitur tidak digunakan karena tidak membutuhkan
* *Solusi Aplikasi:* aplikasi ini dibuat dengan bahasa pemrograman yg familiar yaitu PHP dan database SQLite, serta bisa sinkronisasi data ke google spreadsheet sehingga data transaksi dan laporan bisa dilihat secara online tanpa harus menyewa server atau membuat server pribadi. Selain itu aplikasi ini berjalan dengan ringan dan simple digunakan oleh user

## 3. Fitur Utama (Scope)
* *Fitur Utama 1:* sistem authentikasi login kasir dan superuser
* *Fitur Utama 2:* manajemen produk dan stok
* *Fitur Utama 3:* transaksi 
* *Fitur Utama 4:* laporan harian, mingguan dan bulanan
* *Fitur Utama 5:* pembayaran(cash, qris, transfer)
* *Fitur Utama 6:* sync data ke google spreadsheet
* *Fitur Utama 7:* manajemen user
* *Fitur Utama 8:* Setting

## 4. Alur Pengguna (User Flow)
1. Pengguna membuka aplikasi dan login aplikasi
2. Pengguna memasukan produk dan stok
3. Pengguna melakukan transaksi produk dan pembayaran
4. Semua data yang masuk dan di proses dan disimpan di database lokal SQLite
4. Jika ada koneksi internet data di sinkronisasikan ke google spreadsheet(diatur dengan fitur cron sehingga tidak mengganggu performa aplikasi)
5. Pengguna bisa melihat laporan harian, mingguan maupun bulanan. Serta bisa export ke pdf dan excel

## 5. Batasan Teknis (Out of Scope)
* Tidak menggunakan database eksternal hanya menggunakan database SQLite.
* Sinkronisasi data ke google spreadsheet jika ada koneksi internet diatur dengan fitur cron
* project tidak menggunakan model MVC namun menggunakan struktur project native
* project dibangun menggunakan php versi 8.0

## 6. Technology Stack
### Backend
* PHP 8.0
* Composer
* Google Spreadsheet API
### Database
* SQLite (Offline Database)
* Google Spreadsheet (Cloud Sync & Backup)
### Frontend
* HTML5
* Vanilla CSS
* Vanilla JavaScript
### Library
* Google API PHP Client
* DomPDF
* PhpSpreadsheet

## 7. Konsep Arsitektur
                LT POS

            PHP Native
                 │
        ┌────────┴────────┐
        │                 │
    SQLite           Google Spreadsheet
   (Offline)          (Online Backup)
        │                 ▲
        └──── Sync Service ┘
Seluruh aktivitas aplikasi akan membaca dan menulis data ke SQLite.
Google Spreadsheet hanya digunakan sebagai:
* Backup
* Sinkronisasi online
* Laporan sederhana
* Integrasi dengan Google Workspace jika diperlukan

## 8. Struktur Project
lt-pos/
│
├── assets/
│   ├── css/
│   ├── js/
│   ├── img/
│   └── icons/
│
├── config/
│   app.php
│   database.php
│   google.php
│
├── database/
│   pos.db
│   schema.sql
│
├── includes/
│   auth.php
│   header.php
│   footer.php
│   sidebar.php
│   functions.php
│
├── modules/
│
│   ├── login/
│   │
│   ├── products/
│   │
│   ├── stock/
│   │
│   ├── users/
│   │
│   ├── transactions/
│   │
│   ├── payments/
│   │
│   ├── reports/
│   │
│   ├── sync/
│   │
│   └── settings/
│
├── storage/
│   logs/
│   uploads/
│
├── vendor/
│
├── cron/
│   sync.php
│
├── index.php
└── composer.json

## 8. Modul Aplikasi
### Login
* Login
* Logout
* Session

### Produk
* Daftar Produk
* Tambah Produk
* Edit Produk
* Hapus Produk
* Kategori
* Barcode
* SKU
* Harga Modal
* Harga Jual

### Stok
* Stock In
* Stock Out
* Penyesuaian Stok
* Riwayat Stok

### User Kasir
* Tambah User
* Edit User
* Hak Akses
Role awal:
* Owner
* Kasir

### Transaksi
Halaman POS
Fitur:
* Cari Produk
* Keranjang
* Diskon
* Pajak (opsional)
* Catatan
* Simpan Transaksi
* Cetak Struk

### Pembayaran
Metode:
* Cash
* Transfer
* QRIS
Status:
* Pending
* Paid
* Cancel 

### Laporan
Tanpa grafik.
Hanya berupa tabel.
Laporan:
* Penjualan Harian
* Penjualan Mingguan
* Penjualan Bulanan
* Produk Terlaris
* Riwayat Transaksi
* Laporan Stok
Export:
* Excel
* PDF

### Sinkronisasi
Menu khusus untuk Google Spreadsheet.
Menampilkan:
* Status Internet
* Jumlah Data Pending
* Jumlah Data Berhasil Sync
* Waktu Sync Terakhir

Tombol:
Sync Now

### Setting
* Nama Toko
* Logo
* Alamat
* Pajak
* Printer
* Spreadsheet ID
* Google Service Account

## 9. Database
struktur database
* users
* products
* categories
* stocks
* stock_history
* transactions
* transaction_items
* payments
* settings
* sync_logs

## 10. Mekanisme Sinkronisasi
Kasir
↓
SQLite
↓
Pending
↓
Internet tersedia
↓
Sync Service
↓
Google Spreadsheet
↓
Update Status = Synced

## 11. Target Paltform
### Target Desktop
Platform:
* Windows
Teknologi:
Launcher.exe
↓
Menjalankan php -S 127.0.0.1:8000
↓
WebView2
↓
LT POS

Keuntungan:
* Tidak memerlukan instalasi Apache atau Nginx.
* Performa ringan.
* Distribusi cukup dengan satu folder aplikasi.
* Memanfaatkan Microsoft Edge WebView2 yang sudah tersedia di sebagian besar Windows modern.

### Target Android APK
Teknologi:
Capacitor
↓
WebView
↓
PHP Runtime
↓
SQLite

Codebase tetap sama.
Hanya antarmukanya yang dijalankan di Android melalui Capacitor.

## 12. Filosofi Pengembangan
LT POS akan dikembangkan dengan prinsip:
* Simple — mudah dipahami bahkan oleh pemula PHP.
* Offline First — tetap berfungsi tanpa internet.
* Single Codebase — satu basis kode untuk desktop dan mobile.
* Native PHP — tanpa framework agar ringan dan mudah dipelajari.
* Modular — setiap fitur berada pada folder modul masing-masing tanpa pola MVC yang kompleks.

## 13. Coding Convention
* PHP Native
* camelCase
* snake_case database
* Prepared Statement
* No Framework
* No MVC