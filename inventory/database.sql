-- ============================================================
-- StoqMaster Inventory System - Database Setup
-- Jalankan file ini sekali untuk instalasi awal
-- ============================================================

CREATE DATABASE IF NOT EXISTS inventory_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventory_db;

-- ============================================================
-- TABEL USERS
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL KATEGORI
-- ============================================================
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL BARANG
-- ============================================================
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(150) NOT NULL,
    kategori_id INT,
    satuan VARCHAR(30) NOT NULL DEFAULT 'pcs',
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABEL TRANSAKSI MASUK
-- ============================================================
CREATE TABLE IF NOT EXISTS transaksi_masuk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_referensi VARCHAR(50),
    barang_id INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal DATE NOT NULL,
    supplier VARCHAR(150),
    keterangan TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABEL TRANSAKSI KELUAR
-- ============================================================
CREATE TABLE IF NOT EXISTS transaksi_keluar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_referensi VARCHAR(50),
    barang_id INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal DATE NOT NULL,
    penerima VARCHAR(150),
    no_whatsapp VARCHAR(20),
    keterangan TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- DATA AWAL
-- ============================================================

-- Users (password: admin123 dan user123)
INSERT INTO users (username, password, nama, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('user', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'User Gudang', 'user')
ON DUPLICATE KEY UPDATE id=id;

-- Catatan: password hash di atas adalah untuk 'password'
-- Untuk generate hash baru, gunakan: password_hash('admin123', PASSWORD_DEFAULT)
-- Script install.php akan mengganti password dengan hash yang benar

-- Kategori
INSERT INTO kategori (nama) VALUES
('Elektronik'), ('ATK'), ('Furnitur'), ('Alat Kebersihan'), ('Kebutuhan Kantor')
ON DUPLICATE KEY UPDATE id=id;

-- Barang
INSERT INTO barang (kode, nama, kategori_id, satuan, stok, stok_minimum, keterangan) VALUES
('BRG-001', 'Laptop Asus VivoBook 14',   1, 'unit',  12, 3,  'Laptop kerja harian'),
('BRG-002', 'Mouse Wireless Logitech',   1, 'pcs',   35, 10, 'Mouse tanpa kabel 2.4GHz'),
('BRG-003', 'Keyboard Mechanical',        1, 'pcs',    6, 2,  'Keyboard gaming/office'),
('BRG-004', 'Monitor LED 24 inch',        1, 'unit',   8, 2,  'Monitor Full HD'),
('BRG-005', 'Kertas HVS A4 80gr',         2, 'rim',    4, 5,  'Kertas printer ukuran A4'),
('BRG-006', 'Tinta Printer Epson 664',    2, 'botol',  8, 4,  'Tinta refill warna hitam'),
('BRG-007', 'Pulpen Ballpoint',           2, 'lusin', 20, 6,  'Pulpen standar kantor'),
('BRG-008', 'Buku Tulis A5',              2, 'lusin', 15, 6,  'Buku catatan'),
('BRG-009', 'Meja Kantor Besi',           3, 'unit',   3, 1,  'Meja kerja rangka besi'),
('BRG-010', 'Kursi Ergonomis',            3, 'unit',   5, 2,  'Kursi kantor ergonomis')
ON DUPLICATE KEY UPDATE id=id;
