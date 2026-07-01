-- LT POS SQLite Database Schema
-- Version: 1.0

PRAGMA foreign_keys = ON;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    role TEXT CHECK(role IN ('owner', 'kasir')) NOT NULL,
    name TEXT NOT NULL,
    status INTEGER DEFAULT 1 CHECK(status IN (0, 1)), -- 1: Active, 0: Inactive
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. Products Table
CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER,
    sku TEXT UNIQUE NOT NULL,
    barcode TEXT UNIQUE,
    name TEXT NOT NULL,
    cost_price REAL NOT NULL DEFAULT 0.00,
    sell_price REAL NOT NULL DEFAULT 0.00,
    stock_qty INTEGER NOT NULL DEFAULT 0,
    status INTEGER DEFAULT 1 CHECK(status IN (0, 1)), -- 1: Active, 0: Inactive
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 4. Stocks Table (Recording stock entry details)
CREATE TABLE IF NOT EXISTS stocks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    qty INTEGER NOT NULL,
    type TEXT CHECK(type IN ('in', 'out', 'adjustment')) NOT NULL,
    remarks TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- 5. Stock History Table (Auditable ledger of stock balance changes)
CREATE TABLE IF NOT EXISTS stock_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    qty_before INTEGER NOT NULL,
    qty_after INTEGER NOT NULL,
    type TEXT CHECK(type IN ('in', 'out', 'adjustment')) NOT NULL,
    remarks TEXT,
    created_by INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 6. Transactions Table
CREATE TABLE IF NOT EXISTS transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_no TEXT UNIQUE NOT NULL,
    subtotal REAL NOT NULL DEFAULT 0.00,
    discount REAL NOT NULL DEFAULT 0.00,
    tax REAL NOT NULL DEFAULT 0.00,
    total REAL NOT NULL DEFAULT 0.00,
    payment_method TEXT CHECK(payment_method IN ('cash', 'qris', 'transfer')) NOT NULL,
    payment_status TEXT CHECK(payment_status IN ('pending', 'paid', 'cancel')) NOT NULL,
    notes TEXT,
    created_by INTEGER NOT NULL,
    sync_status TEXT DEFAULT 'pending' CHECK(sync_status IN ('pending', 'synced', 'failed')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- 7. Transaction Items Table
CREATE TABLE IF NOT EXISTS transaction_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaction_id INTEGER NOT NULL,
    product_id INTEGER,
    sku TEXT NOT NULL,
    name TEXT NOT NULL,
    qty INTEGER NOT NULL CHECK(qty > 0),
    cost_price REAL NOT NULL DEFAULT 0.00,
    sell_price REAL NOT NULL DEFAULT 0.00,
    subtotal REAL NOT NULL DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- 8. Payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaction_id INTEGER NOT NULL,
    amount_paid REAL NOT NULL DEFAULT 0.00,
    change_amount REAL NOT NULL DEFAULT 0.00,
    payment_method TEXT CHECK(payment_method IN ('cash', 'qris', 'transfer')) NOT NULL,
    payment_status TEXT CHECK(payment_status IN ('pending', 'paid', 'cancel')) NOT NULL,
    transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);

-- 9. Settings Table
CREATE TABLE IF NOT EXISTS settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    setting_key TEXT UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 10. Sync Logs Table
CREATE TABLE IF NOT EXISTS sync_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    table_name TEXT NOT NULL,
    record_id INTEGER NOT NULL,
    action TEXT CHECK(action IN ('insert', 'update', 'delete')) NOT NULL,
    sync_status TEXT DEFAULT 'pending' CHECK(sync_status IN ('pending', 'synced', 'failed')),
    error_message TEXT,
    synced_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for performance
CREATE INDEX IF NOT EXISTS idx_products_sku ON products(sku);
CREATE INDEX IF NOT EXISTS idx_products_barcode ON products(barcode);
CREATE INDEX IF NOT EXISTS idx_transactions_invoice_no ON transactions(invoice_no);
CREATE INDEX IF NOT EXISTS idx_transactions_sync_status ON transactions(sync_status);
CREATE INDEX IF NOT EXISTS idx_sync_logs_status ON sync_logs(sync_status);

-- Seed Default Data
-- Default Users:
-- Username: admin | Password: admin123 (Role: owner)
-- Username: kasir | Password: kasir123 (Role: kasir)
INSERT OR IGNORE INTO users (id, username, password, role, name, status) VALUES 
(1, 'admin', '$2y$10$SP3ie0CXQnpTSJpXZAPSVOOTdziFi/BKmdxeYPGu9o6IV/iTX.eJi', 'owner', 'Owner Toko', 1),
(2, 'kasir', '$2y$10$TKyW7dFzaPiCBSoXftOHCOioCNBLDxPAx4t6fkPFG3FS8vfQwauju', 'kasir', 'Kasir Toko', 1);

-- Default Settings
INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES 
('shop_name', 'LT POS Toko'),
('shop_logo', ''),
('shop_address', 'Jl. Raya UMKM No. 123, Indonesia'),
('shop_tax', '0'), -- in percentage (e.g. 10 for 10%)
('shop_printer', 'Thermal 58mm'),
('spreadsheet_id', ''),
('google_service_account', '');
