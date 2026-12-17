CREATE DATABASE IF NOT EXISTS db_excel_to_mysql;
USE db_excel_to_mysql;

DROP TABLE IF EXISTS tb_import_log;
DROP TABLE IF EXISTS tb_produk;

CREATE TABLE tb_produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(150) NOT NULL,
  kategori VARCHAR(80) DEFAULT '',
  harga DECIMAL(14,2) NOT NULL DEFAULT 0,
  stok INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_nama (nama),
  INDEX idx_kategori (kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tb_import_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_file VARCHAR(255) NOT NULL,
  total_rows INT NOT NULL DEFAULT 0,
  inserted INT NOT NULL DEFAULT 0,
  updated INT NOT NULL DEFAULT 0,
  skipped INT NOT NULL DEFAULT 0,
  errors INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO tb_produk (sku, nama, kategori, harga, stok) VALUES
('BRG-001', 'Kopi Arabika 200g', 'Minuman', 85000, 40),
('BRG-002', 'Gula Aren Cair 500ml', 'Minuman', 32000, 120),
('BRG-003', 'Beras Premium 5kg', 'Sembako', 72000, 35),
('BRG-004', 'Minyak Goreng 2L', 'Sembako', 46000, 60),
('BRG-005', 'Kecap Manis 600ml', 'Sembako', 24000, 90),
('BRG-006', 'Biskuit Cokelat 300g', 'Snack', 21000, 150),
('BRG-007', 'Keripik Tempe Original', 'Snack', 13000, 210),
('BRG-008', 'Sabun Cuci Piring 800ml', 'Rumah Tangga', 18000, 75);

INSERT INTO tb_import_log (nama_file, total_rows, inserted, updated, skipped, errors)
VALUES ('seed-data.csv', 8, 8, 0, 0, 0);
