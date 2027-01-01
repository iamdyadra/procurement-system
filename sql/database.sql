-- Database: koperasi_pengadaan
CREATE DATABASE IF NOT EXISTS koperasi_pengadaan;
USE koperasi_pengadaan;

-- Table: petugas (untuk login dan manajemen user)
CREATE TABLE petugas (
    id_petugas INT AUTO_INCREMENT PRIMARY KEY,
    nama_petugas VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    level ENUM('admin', 'operator') DEFAULT 'operator',
    email VARCHAR(100),
    telepon VARCHAR(20),
    alamat TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: customer
CREATE TABLE customer (
    id_customer INT AUTO_INCREMENT PRIMARY KEY,
    kode_customer VARCHAR(20) UNIQUE NOT NULL,
    nama_customer VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(20),
    alamat TEXT,
    jenis_customer ENUM('perorangan', 'instansi') DEFAULT 'perorangan',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: sales
CREATE TABLE sales (
    id_sales INT AUTO_INCREMENT PRIMARY KEY,
    kode_sales VARCHAR(20) UNIQUE NOT NULL,
    nama_sales VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(20),
    alamat TEXT,
    komisi DECIMAL(5,2) DEFAULT 0.00,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: item
CREATE TABLE item (
    id_item INT AUTO_INCREMENT PRIMARY KEY,
    kode_item VARCHAR(20) UNIQUE NOT NULL,
    nama_item VARCHAR(100) NOT NULL,
    kategori VARCHAR(50),
    satuan VARCHAR(20) DEFAULT 'pcs',
    harga DECIMAL(12,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
    stok_minimum INT DEFAULT 0,
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: transaction (header transaksi)
CREATE TABLE transaction (
    id_transaction INT AUTO_INCREMENT PRIMARY KEY,
    no_transaksi VARCHAR(50) UNIQUE NOT NULL,
    tanggal_transaksi DATE NOT NULL,
    id_customer INT,
    id_sales INT,
    id_petugas INT,
    subtotal DECIMAL(15,2) DEFAULT 0.00,
    diskon DECIMAL(15,2) DEFAULT 0.00,
    pajak DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) DEFAULT 0.00,
    status_transaksi ENUM('draft', 'confirmed', 'cancelled') DEFAULT 'draft',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE SET NULL,
    FOREIGN KEY (id_sales) REFERENCES sales(id_sales) ON DELETE SET NULL,
    FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas) ON DELETE SET NULL
);

-- Table: transaction_detail (detail item transaksi)
CREATE TABLE transaction_detail (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaction INT,
    id_item INT,
    qty INT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL,
    
    FOREIGN KEY (id_transaction) REFERENCES transaction(id_transaction) ON DELETE CASCADE,
    FOREIGN KEY (id_item) REFERENCES item(id_item) ON DELETE RESTRICT
);

-- Table: mutasi_stok (catatan setiap perubahan stok, tidak pernah diubah)
CREATE TABLE mutasi_stok (
    id_mutasi INT AUTO_INCREMENT PRIMARY KEY,
    id_item INT NOT NULL,
    jenis ENUM('awal', 'masuk', 'keluar', 'batal', 'koreksi') NOT NULL,
    jumlah INT NOT NULL,
    stok_akhir INT NOT NULL,
    keterangan VARCHAR(255),
    no_dokumen VARCHAR(50),
    supplier VARCHAR(100),
    id_petugas INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_item) REFERENCES item(id_item) ON DELETE CASCADE,
    FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas) ON DELETE SET NULL
);

-- Akun demo: admin / admin123 dan operator / operator123. Ganti sebelum dipakai di luar komputer sendiri.
INSERT INTO petugas (nama_petugas, username, password, level, email) VALUES 
('Administrator', 'admin', '$2y$10$eqNpidieMca3Laienm1D..Kp3DWVwn2BIu/f53TKiVUGP/SBXmhVe', 'admin', 'admin@koperasi.com'),
('Operator Gudang', 'operator', '$2y$10$mEkhQ4IIukF.aYkDEUwSY.YVy5FSb7QsDhfkmbNRJQ2A5GOoqCXmq', 'operator', 'operator@koperasi.com');

-- Insert sample data
INSERT INTO customer (kode_customer, nama_customer, email, telepon, alamat, jenis_customer) VALUES 
('CST001', 'PT. Maju Jaya', 'info@majujaya.com', '021-1234567', 'Jakarta Pusat', 'instansi'),
('CST002', 'Budi Santoso', 'budi@email.com', '081234567890', 'Jakarta Timur', 'perorangan');

INSERT INTO sales (kode_sales, nama_sales, email, telepon, alamat, komisi) VALUES 
('SLS001', 'Ahmad Salesman', 'ahmad@koperasi.com', '081234567891', 'Jakarta Barat', 5.00),
('SLS002', 'Siti Saleswoman', 'siti@koperasi.com', '081234567892', 'Jakarta Selatan', 3.50);

INSERT INTO item (kode_item, nama_item, kategori, satuan, harga, stok, stok_minimum) VALUES 
('ITM001', 'Kursi Kantor', 'Furniture', 'pcs', 750000.00, 10, 5),
('ITM002', 'Meja Kerja', 'Furniture', 'pcs', 1200000.00, 8, 3),
('ITM003', 'Komputer Set', 'Elektronik', 'set', 8500000.00, 5, 2),
('ITM004', 'Printer Laser', 'Elektronik', 'pcs', 2500000.00, 3, 1);

INSERT INTO mutasi_stok (id_item, jenis, jumlah, stok_akhir, keterangan)
SELECT id_item, 'awal', stok, stok, 'Stok awal' FROM item;
