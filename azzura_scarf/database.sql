-- ============================================
-- Azzura Scarf - Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS azzura_scarf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE azzura_scarf;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    province VARCHAR(100),
    postal_code VARCHAR(10),
    role ENUM('customer','admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    description TEXT,
    price DECIMAL(12,2) NOT NULL,
    sale_price DECIMAL(12,2),
    stock INT DEFAULT 0,
    material VARCHAR(100),
    size VARCHAR(50),
    image VARCHAR(255),
    images JSON,
    is_featured TINYINT(1) DEFAULT 0,
    is_new TINYINT(1) DEFAULT 1,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Cart table
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_id VARCHAR(100),
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10),
    subtotal DECIMAL(12,2) NOT NULL,
    shipping_cost DECIMAL(12,2) DEFAULT 0,
    discount DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50),
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    order_status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Order Items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(200) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Wishlist table
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

-- Reviews table
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT,
    name VARCHAR(100),
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Coupons table
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    discount_type ENUM('percent','fixed') DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL,
    min_purchase DECIMAL(12,2) DEFAULT 0,
    max_uses INT DEFAULT 100,
    used INT DEFAULT 0,
    expires_at DATE,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Banners table
CREATE TABLE banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200),
    subtitle TEXT,
    image VARCHAR(255),
    link VARCHAR(255),
    sort_order INT DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active'
);

-- ============================================
-- SAMPLE DATA
-- ============================================

-- Admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES
('Admin Azzura', 'admin@azzura-scarf.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Sample customer (password: 123456)
INSERT INTO users (name, email, password, phone, address, city, province, postal_code, role) VALUES
('Siti Rahmawati', 'siti@example.com', '$2y$10$TKh8H1.PkbwTVqNu04wD1OGOEJCFbUVSFHwMB7OeHJRNYjhqFLpQa', '081234567890', 'Jl. Merdeka No. 10', 'Bandung', 'Jawa Barat', '40111', 'customer');

-- Categories
INSERT INTO categories (name, slug, description) VALUES
('Hijab Segi Empat', 'hijab-segi-empat', 'Koleksi hijab segi empat premium berbagai bahan'),
('Hijab Pashmina', 'hijab-pashmina', 'Koleksi pashmina elegan dan modern'),
('Hijab Bergo', 'hijab-bergo', 'Hijab instan bergo praktis untuk sehari-hari'),
('Kerudung Voal', 'kerudung-voal', 'Kerudung voal motif premium'),
('Aksesoris', 'aksesoris', 'Aksesoris hijab lengkap');

-- Products
INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, material, size, image, is_featured, is_new) VALUES
(1, 'Hijab Segi Empat Premium Silk', 'hijab-segi-empat-premium-silk', 'Hijab segi empat berbahan silk premium lembut di kulit. Tersedia dalam berbagai warna pilihan elegan.', 125000, 99000, 50, 'Silk Premium', '115x115 cm', 'product1.jpg', 1, 1),
(1, 'Hijab Segi Empat Voal Lasercut', 'hijab-segi-empat-voal-lasercut', 'Hijab voal dengan cutting laser precision. Anti-geser dan nyaman untuk aktivitas harian.', 89000, NULL, 80, 'Voal Lasercut', '115x115 cm', 'product2.jpg', 1, 0),
(2, 'Pashmina Wolfis Polos Lembut', 'pashmina-wolfis-polos', 'Pashmina wolfis dengan bahan tebal namun ringan. Tidak mudah kusut, cocok untuk berbagai kesempatan.', 75000, 65000, 60, 'Wolfis', '200x75 cm', 'product3.jpg', 1, 0),
(2, 'Pashmina Diamond Motif Floral', 'pashmina-diamond-motif-floral', 'Pashmina diamond bermotif bunga-bunga cantik. Bahan adem dan nyaman dipakai seharian.', 95000, NULL, 45, 'Diamond Crepe', '185x70 cm', 'product4.jpg', 0, 1),
(3, 'Bergo Jersey Instan Premium', 'bergo-jersey-instan-premium', 'Bergo jersey bahan stretch premium. Praktis tanpa jarum pentul, cocok untuk daily wear.', 110000, 89000, 100, 'Jersey Premium', 'All Size', 'product5.jpg', 1, 0),
(3, 'Bergo Polycotton Adem', 'bergo-polycotton-adem', 'Bergo berbahan polycotton yang adem dan menyerap keringat. Ideal untuk daerah tropis.', 85000, NULL, 75, 'Polycotton', 'All Size', 'product6.jpg', 0, 1),
(4, 'Voal Motif Maroko Premium', 'voal-motif-maroko-premium', 'Kerudung voal motif maroko dengan aksen emas. Terlihat mewah namun tetap simple.', 145000, 115000, 30, 'Voal Premium', '115x115 cm', 'product7.jpg', 1, 1),
(4, 'Voal Polkadot Mini Elegan', 'voal-polkadot-mini-elegan', 'Voal polkadot mini yang timeless dan elegan. Cocok untuk formal maupun casual.', 99000, NULL, 55, 'Voal', '115x115 cm', 'product8.jpg', 0, 0),
(5, 'Ciput Anti Pusing Inner', 'ciput-anti-pusing-inner', 'Ciput anti pusing dengan ban karet lembut. Tidak menekan kepala dan tidak mudah geser.', 35000, NULL, 200, 'Kaos Bambu', 'All Size', 'product9.jpg', 0, 0),
(5, 'Peniti Hijab Set 12pcs', 'peniti-hijab-set-12pcs', 'Set peniti hijab berkualitas tidak mudah berkarat. Aman untuk bahan halus sekalipun.', 25000, NULL, 150, 'Stainless Steel', '-', 'product10.jpg', 0, 0);

-- Coupons
INSERT INTO coupons (code, discount_type, discount_value, min_purchase, max_uses, expires_at) VALUES
('AZZURA10', 'percent', 10, 100000, 100, '2025-12-31'),
('NEWMEMBER', 'fixed', 25000, 150000, 50, '2025-06-30'),
('RAMADAN20', 'percent', 20, 200000, 200, '2025-04-30');

-- ============================================
-- FIFO Stock Management Tables
-- ============================================

-- Stock Batches: setiap penerimaan stok dicatat sebagai batch
CREATE TABLE stock_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity_in INT NOT NULL COMMENT 'Jumlah stok masuk saat batch diterima',
    quantity_remaining INT NOT NULL COMMENT 'Sisa stok di batch ini (belum dipakai)',
    cost_price DECIMAL(12,2) DEFAULT 0 COMMENT 'Harga modal per unit saat batch ini masuk',
    notes TEXT COMMENT 'Catatan batch (nama supplier, nomor PO, dll)',
    received_at DATE NOT NULL COMMENT 'Tanggal fisik stok diterima (basis urutan FIFO)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_remaining (product_id, quantity_remaining),
    INDEX idx_received_at (received_at)
) COMMENT 'Antrian FIFO: batch terlama (received_at ASC) dikeluarkan terlebih dahulu';

-- Stock Deductions: log manual pengurangan stok (selain dari order otomatis)
CREATE TABLE stock_deductions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity_out INT NOT NULL COMMENT 'Jumlah unit yang dikeluarkan',
    reason VARCHAR(255) COMMENT 'Alasan pengurangan',
    deducted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_deducted (product_id, deducted_at)
) COMMENT 'Log pengurangan stok manual menggunakan urutan FIFO';

SELECT 'Database setup complete!' AS status;

-- ============================================
-- RETUR MANAGEMENT (Tambahan)
-- ============================================

CREATE TABLE IF NOT EXISTS returns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    return_number VARCHAR(50) UNIQUE NOT NULL,
    order_id INT NOT NULL,
    user_id INT,
    reason TEXT NOT NULL,
    status ENUM('pending','approved','rejected','completed') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_order (order_id)
) COMMENT 'Tabel permintaan retur dari pelanggan';

-- Sample retur data
INSERT INTO returns (return_number, order_id, user_id, reason, status) VALUES
('RTR-2026-001', 1, 2, 'Produk tidak sesuai dengan deskripsi. Warna berbeda dari gambar di website.', 'pending'),
('RTR-2026-002', 2, 2, 'Bahan terasa kasar dan tidak nyaman dipakai. Ingin ditukar dengan produk lain.', 'pending');

-- ============================================
-- USER PROFILE UPGRADE (avatar + preferences)
-- ============================================

-- Tambah kolom ke tabel users
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) DEFAULT NULL AFTER postal_code,
    ADD COLUMN IF NOT EXISTS gender ENUM('female','male','prefer_not') DEFAULT NULL AFTER avatar,
    ADD COLUMN IF NOT EXISTS birth_date DATE DEFAULT NULL AFTER gender,
    ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL AFTER birth_date,
    ADD COLUMN IF NOT EXISTS newsletter TINYINT(1) DEFAULT 1 AFTER bio,
    ADD COLUMN IF NOT EXISTS lang ENUM('id','en') DEFAULT 'id' AFTER newsletter,
    ADD COLUMN IF NOT EXISTS notif_order TINYINT(1) DEFAULT 1 AFTER lang,
    ADD COLUMN IF NOT EXISTS notif_promo TINYINT(1) DEFAULT 1 AFTER notif_order,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER notif_promo;

-- ============================================
-- MODUL AKUNTANSI
-- ============================================

-- Akun / Chart of Accounts
CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    type ENUM('asset','liability','equity','revenue','expense','cogs') NOT NULL,
    category VARCHAR(100),
    parent_id INT DEFAULT NULL,
    is_system TINYINT(1) DEFAULT 0 COMMENT 'Tidak bisa dihapus',
    balance DECIMAL(15,2) DEFAULT 0,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    FOREIGN KEY (parent_id) REFERENCES accounts(id) ON DELETE SET NULL
);

-- Jurnal Umum (General Ledger)
CREATE TABLE IF NOT EXISTS journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entry_number VARCHAR(50) UNIQUE NOT NULL,
    entry_date DATE NOT NULL,
    reference_type ENUM('order','expense','return','manual','stock','cogs') DEFAULT 'manual',
    reference_id INT DEFAULT NULL COMMENT 'order_id / expense_id etc',
    description TEXT NOT NULL,
    total_debit DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_credit DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('draft','posted') DEFAULT 'posted',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (entry_date),
    INDEX idx_ref (reference_type, reference_id)
);

-- Detail Baris Jurnal
CREATE TABLE IF NOT EXISTS journal_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    journal_id INT NOT NULL,
    account_id INT NOT NULL,
    description VARCHAR(255),
    debit DECIMAL(15,2) DEFAULT 0,
    credit DECIMAL(15,2) DEFAULT 0,
    FOREIGN KEY (journal_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id) REFERENCES accounts(id)
);

-- Pengeluaran / Biaya Operasional
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_number VARCHAR(50) UNIQUE NOT NULL,
    expense_date DATE NOT NULL,
    account_id INT,
    category VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_method ENUM('cash','transfer','other') DEFAULT 'cash',
    receipt VARCHAR(255) COMMENT 'Bukti struk',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL,
    INDEX idx_date (expense_date)
);

-- ============================================
-- CHART OF ACCOUNTS DEFAULT
-- ============================================
INSERT IGNORE INTO accounts (code, name, type, category, is_system) VALUES
-- ASET
('1100','Kas & Bank','asset','Aset Lancar',1),
('1110','Kas Tunai','asset','Aset Lancar',1),
('1120','Rekening Bank','asset','Aset Lancar',1),
('1200','Piutang Usaha','asset','Aset Lancar',1),
('1300','Persediaan Barang','asset','Aset Lancar',1),
('1900','Aset Tetap','asset','Aset Tetap',1),
-- LIABILITAS
('2100','Hutang Usaha','liability','Hutang Lancar',1),
('2200','Hutang Pajak','liability','Hutang Lancar',1),
-- EKUITAS
('3100','Modal Usaha','equity','Ekuitas',1),
('3200','Laba Ditahan','equity','Ekuitas',1),
-- PENDAPATAN
('4100','Penjualan','revenue','Pendapatan Usaha',1),
('4200','Diskon Penjualan','revenue','Pengurang Pendapatan',1),
('4300','Pendapatan Ongkos Kirim','revenue','Pendapatan Usaha',1),
-- HPP
('5100','Harga Pokok Penjualan','cogs','HPP',1),
('5200','Biaya Pengiriman Keluar','cogs','HPP',1),
-- BEBAN OPERASIONAL
('6100','Biaya Operasional','expense','Operasional',1),
('6110','Biaya Kemasan & Packaging','expense','Operasional',0),
('6120','Biaya Iklan & Marketing','expense','Operasional',0),
('6130','Biaya Administrasi','expense','Operasional',0),
('6140','Biaya Listrik & Internet','expense','Operasional',0),
('6150','Biaya Gaji & Upah','expense','Operasional',0),
('6160','Biaya Sewa','expense','Operasional',0),
('6170','Biaya Lain-lain','expense','Operasional',0);
