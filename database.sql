-- ============================================================
-- SiStok Pro — Database Schema & Dummy Data
-- ============================================================
-- Versi   : 1.0.0
-- Encoding: UTF-8 (utf8mb4)
-- Cara import:
--   1. Buka phpMyAdmin
--   2. Buat database baru bernama "sistok_pro"
--   3. Klik tab Import → pilih file ini → klik Go
-- ============================================================

-- Buat dan gunakan database
CREATE DATABASE IF NOT EXISTS `sistok_pro`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sistok_pro`;

-- ── Tabel: users ─────────────────────────────────────────────
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(100) NOT NULL,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `role`       ENUM('super_admin','staff_gudang','manager') NOT NULL DEFAULT 'staff_gudang',
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_role`     (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel: kategori ──────────────────────────────────────────
DROP TABLE IF EXISTS `kategori`;
CREATE TABLE `kategori` (
  `id`          INT(11) NOT NULL AUTO_INCREMENT,
  `nama`        VARCHAR(100) NOT NULL,
  `deskripsi`   TEXT DEFAULT NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel: barang ─────────────────────────────────────────────
DROP TABLE IF EXISTS `barang`;
CREATE TABLE `barang` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `sku`           VARCHAR(50)    NOT NULL UNIQUE,
  `nama`          VARCHAR(200)   NOT NULL,
  `kategori_id`   INT(11)        DEFAULT NULL,
  `harga`         DECIMAL(15,2)  NOT NULL DEFAULT 0,
  `stok`          INT(11)        NOT NULL DEFAULT 0,
  `stok_minimum`  INT(11)        NOT NULL DEFAULT 10,
  `lokasi_rak`    VARCHAR(100)   DEFAULT NULL,
  `deskripsi`     TEXT           DEFAULT NULL,
  `satuan`        VARCHAR(20)    NOT NULL DEFAULT 'pcs',
  `created_by`    INT(11)        DEFAULT NULL,
  `updated_by`    INT(11)        DEFAULT NULL,
  `created_at`    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP      NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_sku` (`sku`),
  KEY `idx_kategori` (`kategori_id`),
  KEY `idx_stok`     (`stok`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Tabel: stock_history ─────────────────────────────────────
DROP TABLE IF EXISTS `stock_history`;
CREATE TABLE `stock_history` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `barang_id`     INT(11)        NOT NULL,
  `user_id`       INT(11)        DEFAULT NULL,
  `jenis`         ENUM('masuk','keluar','adjustment') NOT NULL,
  `jumlah`        INT(11)        NOT NULL,
  `stok_sebelum`  INT(11)        NOT NULL,
  `stok_sesudah`  INT(11)        NOT NULL,
  `keterangan`    VARCHAR(500)   DEFAULT NULL,
  `created_at`    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_barang_id`   (`barang_id`),
  KEY `idx_user_id`     (`user_id`),
  KEY `idx_jenis`       (`jenis`),
  KEY `idx_created_at`  (`created_at`),
  CONSTRAINT `fk_history_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`  (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA DUMMY
-- ============================================================

-- ── Users ─────────────────────────────────────────────────────
-- Password: admin123   → bcrypt hash
-- Password: staff123   → bcrypt hash
-- Password: manager123 → bcrypt hash
INSERT INTO `users` (`nama`, `username`, `password`, `email`, `role`, `is_active`) VALUES
('Super Administrator', 'superadmin',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin@sistokpro.id', 'super_admin', 1),
('Budi Santoso',       'staff1',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'budi@sistokpro.id', 'staff_gudang', 1),
('Siti Rahayu',        'staff2',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'siti@sistokpro.id', 'staff_gudang', 1),
('Andi Wijaya',        'manager1',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'andi@sistokpro.id', 'manager', 1),
('Dewi Kusuma',        'manager2',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'dewi@sistokpro.id', 'manager', 1);

-- !! PENTING: Password di atas adalah hash dari kata sandi "password"
-- !! Gunakan akun demo berikut:
-- !! superadmin / password
-- !! staff1     / password
-- !! manager1   / password
-- !!
-- !! ATAU jalankan script PHP berikut untuk generate hash yang benar:
-- !! php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
-- !!
-- !! Kemudian UPDATE users SET password='[hash_baru]' WHERE username='superadmin';

-- ── Kategori ──────────────────────────────────────────────────
INSERT INTO `kategori` (`nama`, `deskripsi`) VALUES
('Elektronik',        'Produk-produk elektronik dan gadget'),
('Furnitur',          'Peralatan dan furnitur kantor'),
('Alat Tulis Kantor', 'ATK dan perlengkapan kantor'),
('Spare Part',        'Komponen dan spare part mesin'),
('Konsumsi',          'Barang konsumsi harian'),
('Keselamatan',       'Alat keselamatan dan K3'),
('Pakaian & APD',     'Alat Pelindung Diri dan seragam'),
('Packaging',         'Material kemasan dan packaging');

-- ── Barang ────────────────────────────────────────────────────
INSERT INTO `barang` (`sku`, `nama`, `kategori_id`, `harga`, `stok`, `stok_minimum`, `lokasi_rak`, `deskripsi`, `satuan`, `created_by`) VALUES
-- Elektronik (kategori_id=1)
('BRG-ELK-2401-0001', 'Laptop ASUS VivoBook 14',           1, 8500000,  15, 5,  'A-01', 'Laptop 14 inch Intel Core i5, RAM 8GB, SSD 512GB', 'unit', 1),
('BRG-ELK-2401-0002', 'Monitor LG 24 inch FHD',             1, 2750000,  8,  5,  'A-02', 'Monitor 24 inch Full HD IPS 75Hz', 'unit', 1),
('BRG-ELK-2401-0003', 'Keyboard Wireless Logitech MK270',   1, 285000,   25, 10, 'A-03', 'Keyboard wireless combo dengan mouse', 'pcs', 1),
('BRG-ELK-2401-0004', 'Mouse Wireless Logitech M185',       1, 165000,   3,  10, 'A-04', 'Mouse wireless 2.4GHz, baterai tahan lama', 'pcs', 1),
('BRG-ELK-2401-0005', 'UPS APC Back-UPS 650VA',             1, 1250000,  6,  3,  'A-05', 'UPS 650VA untuk perlindungan perangkat', 'unit', 1),
('BRG-ELK-2401-0006', 'Printer Canon PIXMA iP2870S',        1, 650000,   0,  3,  'A-06', 'Printer inkjet warna, koneksi USB', 'unit', 1),
('BRG-ELK-2401-0007', 'Scanner Fujitsu ScanSnap iX1300',    1, 3500000,  4,  2,  'A-07', 'Scanner dokumen otomatis duplex', 'unit', 1),
('BRG-ELK-2401-0008', 'Router TP-Link Archer AX23',         1, 625000,   12, 5,  'A-08', 'Wi-Fi 6 Dual Band AX1800', 'unit', 1),

-- Furnitur (kategori_id=2)
('BRG-FUR-2401-0001', 'Kursi Ergonomis Kantor',             2, 1850000,  20, 8,  'B-01', 'Kursi ergonomis dengan penyangga punggung adjustable', 'unit', 1),
('BRG-FUR-2401-0002', 'Meja Kerja L-Shape',                 2, 2300000,  7,  3,  'B-02', 'Meja kerja bentuk L 160x120cm, material MDF', 'unit', 1),
('BRG-FUR-2401-0003', 'Lemari Arsip 4 Laci',                2, 1650000,  5,  2,  'B-03', 'Lemari arsip besi anti karat, 4 laci dengan kunci', 'unit', 1),
('BRG-FUR-2401-0004', 'Rak Buku 5 Susun',                   2, 875000,   2,  5,  'B-04', 'Rak buku kayu jati 5 tingkat 80x30x180cm', 'unit', 1),

-- ATK (kategori_id=3)
('BRG-ATK-2401-0001', 'Kertas HVS A4 80gr (Rim)',           3, 58000,    85, 20, 'C-01', 'Kertas HVS A4 80gr per rim (500 lembar), merk Sinardunia', 'rim', 1),
('BRG-ATK-2401-0002', 'Pulpen Pilot BallPoint Hitam',       3, 8500,     45, 20, 'C-02', 'Pulpen hitam tinta oil based', 'pcs', 1),
('BRG-ATK-2401-0003', 'Spidol Whiteboard Snowman (Set)',    3, 45000,    8,  10, 'C-03', 'Set 4 warna spidol papan tulis', 'set', 1),
('BRG-ATK-2401-0004', 'Tinta Printer Canon Black (PG-810)', 3, 95000,    4,  10, 'C-04', 'Tinta printer Canon asli warna hitam', 'pcs', 1),
('BRG-ATK-2401-0005', 'Map Plastik Transparent',            3, 5500,     120,50, 'C-05', 'Map plastik transparan folio', 'pcs', 1),
('BRG-ATK-2401-0006', 'Stapler Max HD-10',                  3, 35000,    18, 5,  'C-06', 'Stapler ukuran 10, kapasitas 20 lembar', 'pcs', 1),

-- Spare Part (kategori_id=4)
('BRG-SPA-2401-0001', 'Baut M8 x 30mm (Pack 50)',           4, 25000,    40, 15, 'D-01', 'Baut besi M8 panjang 30mm per pack isi 50', 'pack', 1),
('BRG-SPA-2401-0002', 'Oli Mesin SAE 40 (1 Liter)',         4, 85000,    22, 10, 'D-02', 'Oli mesin mineral SAE 40 kemasan 1 liter', 'liter', 1),
('BRG-SPA-2401-0003', 'V-Belt Industrial A-58',             4, 78000,    6,  5,  'D-03', 'V-Belt standar industrial ukuran A-58', 'pcs', 1),
('BRG-SPA-2401-0004', 'Bearing 6205 ZZ SKF',                4, 125000,   2,  5,  'D-04', 'Deep groove ball bearing 6205ZZ merk SKF', 'pcs', 1),

-- Konsumsi (kategori_id=5)
('BRG-KON-2401-0001', 'Kopi Nescafe Classic (250gr)',       5, 65000,    30, 10, 'E-01', 'Kopi instan Nescafe Classic 250 gram', 'botol', 1),
('BRG-KON-2401-0002', 'Air Mineral Aqua 600ml (Karton)',    5, 48000,    50, 20, 'E-02', 'Air mineral Aqua 600ml per karton isi 24 botol', 'karton', 1),
('BRG-KON-2401-0003', 'Tisu Meja Paseo (250 lembar)',       5, 18500,    7,  15, 'E-03', 'Tisu meja Paseo 250 lembar per pak', 'pak', 1),
('BRG-KON-2401-0004', 'Sabun Cuci Tangan Dettol 250ml',    5, 28000,    35, 10, 'E-04', 'Sabun cair cuci tangan antibakteri 250ml', 'botol', 1),

-- K3 (kategori_id=6)
('BRG-K3A-2401-0001', 'Helm Safety Midas MSA',              6, 125000,   15, 5,  'F-01', 'Helm keselamatan standar SNI, warna kuning', 'pcs', 1),
('BRG-K3A-2401-0002', 'Sepatu Safety Krisbow 8 inch',       6, 345000,   4,  5,  'F-02', 'Sepatu safety steel toe cap standar SNI', 'pasang', 1),
('BRG-K3A-2401-0003', 'Rompi Pengaman Hi-Vis Kuning',       6, 85000,    20, 8,  'F-03', 'Rompi reflektif high visibility warna kuning', 'pcs', 1),
('BRG-K3A-2401-0004', 'APAR CO2 3.5 kg',                   6, 850000,   3,  3,  'F-04', 'Alat pemadam api ringan CO2 kapasitas 3.5kg', 'unit', 1),
('BRG-K3A-2401-0005', 'Masker N95 3M 8210 (Box)',           6, 285000,   9,  10, 'F-05', 'Masker respirator N95 per box isi 20 pcs', 'box', 1),

-- Packaging (kategori_id=8)
('BRG-PAK-2401-0001', 'Kardus Box 30x20x20cm (Pack 20)',    8, 85000,    60, 20, 'H-01', 'Kardus corrugated 3 ply 30x20x20cm per pack', 'pack', 1),
('BRG-PAK-2401-0002', 'Lakban Coklat 2 inch (Roll)',        8, 12500,    90, 30, 'H-02', 'Lakban packing coklat 2 inch 50 meter', 'roll', 1),
('BRG-PAK-2401-0003', 'Bubble Wrap 50cm x 10m',             8, 55000,    25, 10, 'H-03', 'Bubble wrap untuk proteksi barang 50cm x 10m', 'roll', 1);

-- ── Stock History (Sample Data) ───────────────────────────────
INSERT INTO `stock_history` (`barang_id`, `user_id`, `jenis`, `jumlah`, `stok_sebelum`, `stok_sesudah`, `keterangan`, `created_at`) VALUES
(1,  1, 'masuk',  15, 0,  15, 'Stok awal saat penambahan barang', '2024-01-10 08:00:00'),
(2,  1, 'masuk',  10, 0,  10, 'Stok awal saat penambahan barang', '2024-01-10 08:05:00'),
(3,  1, 'masuk',  30, 0,  30, 'Stok awal saat penambahan barang', '2024-01-10 08:10:00'),
(4,  1, 'masuk',  15, 0,  15, 'Stok awal saat penambahan barang', '2024-01-10 08:15:00'),
(13, 1, 'masuk', 100, 0, 100, 'Pembelian kertas bulk Q1 2024',    '2024-01-15 09:00:00'),
(13, 2, 'keluar', 15, 100, 85, 'Distribusi ke Divisi HRD',        '2024-02-01 10:30:00'),
(14, 2, 'keluar', 5,  50,  45, 'Kebutuhan operasional',            '2024-02-05 11:00:00'),
(1,  2, 'keluar', 2,  15,  13, 'Peminjaman untuk WFH karyawan',   '2024-02-10 13:00:00'),
(25, 2, 'masuk',  20, 10,  30, 'Restok bulanan',                   '2024-02-15 09:00:00'),
(3,  2, 'keluar', 5,  30,  25, 'Kebutuhan tim IT',                 '2024-03-01 08:30:00'),
(4,  2, 'keluar', 12, 15,  3,  'Pembelian unit baru karyawan baru','2024-03-05 14:00:00'),
(6,  1, 'keluar', 2,  2,   0,  'Rusak, tidak dapat digunakan',     '2024-03-10 10:00:00'),
(27, 1, 'masuk',  10, 5,   15, 'Restock APD bulanan',              '2024-03-15 08:00:00'),
(22, 2, 'keluar', 3,  25,  22, 'Kebutuhan maintenance mesin',      '2024-03-20 13:30:00'),
(13, 2, 'keluar', 0,  85,  85, 'Audit stok — tidak ada perubahan', '2024-04-01 08:00:00');

-- ============================================================
-- SELESAI — Import database berhasil!
-- ============================================================
-- Login dengan akun berikut (password: "password"):
--   superadmin / password  → Super Admin
--   staff1     / password  → Staff Gudang
--   manager1   / password  → Manager
--
-- PENTING: Setelah import, update password dengan hash yang benar:
-- Jalankan di terminal: php generate_password.php
-- Atau update manual di phpMyAdmin menggunakan script di bawah:
--
-- UPDATE users SET password = '$2y$12$H5Vdke/wQBrSq2Gyl.W1rO9kN1VY7R3IY5JhR4JJnKY.aIOxQzM2G' WHERE username = 'superadmin';
-- UPDATE users SET password = '$2y$12$H5Vdke/wQBrSq2Gyl.W1rO9kN1VY7R3IY5JhR4JJnKY.aIOxQzM2G' WHERE username = 'staff1';
-- UPDATE users SET password = '$2y$12$H5Vdke/wQBrSq2Gyl.W1rO9kN1VY7R3IY5JhR4JJnKY.aIOxQzM2G' WHERE username = 'manager1';
-- (Hash di atas adalah untuk password: "password")
