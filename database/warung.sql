-- Database Schema for Warung Rafie (v2.0 - Full Feature)
CREATE DATABASE IF NOT EXISTS warung_rafie;
USE warung_rafie;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- ============================================================
-- Tabel Users (updated: role kasir, loyalty_points, patokan)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `patokan` text DEFAULT NULL,
  `role` enum('user','admin','kasir') NOT NULL DEFAULT 'user',
  `loyalty_points` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password for admin is 'admin123'
INSERT IGNORE INTO `users` (`id`, `nama`, `email`, `password`, `phone`, `alamat`, `role`) VALUES
(1, 'Administrator', 'admin@warungrafie.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'Toko Warung Rafie', 'admin');

-- Password for kasir is 'kasir123'
INSERT IGNORE INTO `users` (`id`, `nama`, `email`, `password`, `phone`, `alamat`, `role`) VALUES
(2, 'Kasir Warung', 'kasir@warungrafie.com', '$2y$10$YEQjnOuTl5LFGhJ1xq4yC.z0QfjZdOAcU0fvWiVTrZ3HfHmGy6IXe', '081234567891', 'Toko Warung Rafie', 'kasir');

-- ============================================================
-- Tabel Categories
-- ============================================================
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `categories` (`id`, `nama`, `slug`) VALUES
(1, 'Sembako', 'sembako'),
(2, 'Minuman', 'minuman'),
(3, 'Cemilan', 'cemilan'),
(4, 'Kebutuhan Mandi', 'kebutuhan-mandi');

-- ============================================================
-- Tabel Discounts
-- ============================================================
CREATE TABLE IF NOT EXISTS `discounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `tipe` enum('persen','nominal') NOT NULL,
  `nilai` decimal(10,2) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Tabel Products (updated: satuan, stok decimal)
-- ============================================================
CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `stok` decimal(10,2) NOT NULL DEFAULT 0.00,
  `satuan` enum('pcs','kg') NOT NULL DEFAULT 'pcs',
  `gambar` varchar(255) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `kategori_id` int(11) DEFAULT NULL,
  `diskon_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `kategori_id` (`kategori_id`),
  KEY `diskon_id` (`diskon_id`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`kategori_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_product_discount` FOREIGN KEY (`diskon_id`) REFERENCES `discounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `products` (`id`, `nama`, `slug`, `harga`, `stok`, `satuan`, `gambar`, `deskripsi`, `kategori_id`, `is_active`) VALUES
(1, 'Beras Pandan Wangi 5kg', 'beras-pandan-wangi-5kg', 75000.00, 50.00, 'pcs', NULL, 'Beras pulen berkualitas premium, cocok untuk keluarga.', 1, 1),
(2, 'Minyak Goreng Sunco 2L', 'minyak-goreng-sunco-2l', 35000.00, 30.00, 'pcs', NULL, 'Minyak goreng bening dan sehat.', 1, 1),
(3, 'Indomie Goreng Original', 'indomie-goreng-original', 3500.00, 200.00, 'pcs', NULL, 'Mie instan goreng terfavorit.', 1, 1),
(4, 'Teh Pucuk Harum 350ml', 'teh-pucuk-harum-350ml', 4000.00, 100.00, 'pcs', NULL, 'Teh melati segar dalam botol.', 2, 1),
(5, 'Chitato Sapi Panggang 68g', 'chitato-sapi-panggang-68g', 12000.00, 45.00, 'pcs', NULL, 'Keripik kentang rasa sapi panggang.', 3, 1),
(6, 'Sabun Lifebuoy Total 10 110g', 'sabun-lifebuoy-total-10-110g', 5000.00, 80.00, 'pcs', NULL, 'Sabun mandi antibakteri.', 4, 1);

-- ============================================================
-- Tabel Orders (updated: banyak kolom baru)
-- ============================================================
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `total_harga` decimal(12,2) NOT NULL,
  `kode_unik` int(11) NOT NULL,
  `total_bayar` decimal(12,2) NOT NULL,
  `metode_pengiriman` enum('ambil_ditempat','diantar') NOT NULL,
  `alamat_user` text DEFAULT NULL,
  `patokan` text DEFAULT NULL,
  `ongkir` decimal(10,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` enum('transfer_bank','qris','tunai') NOT NULL,
  `status_pembayaran` enum('pending','menunggu_verifikasi','lunas','ditolak','expired') NOT NULL DEFAULT 'pending',
  `status_order` enum('pending','diproses','dikirim','selesai') NOT NULL DEFAULT 'pending',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `latitude_user` varchar(50) DEFAULT NULL,
  `longitude_user` varchar(50) DEFAULT NULL,
  `jarak` decimal(10,2) DEFAULT NULL,
  `jarak_jalan` decimal(10,2) DEFAULT NULL,
  `poin_didapat` int(11) NOT NULL DEFAULT 0,
  `poin_digunakan` int(11) NOT NULL DEFAULT 0,
  `potongan_poin` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tipe_order` enum('online','offline') NOT NULL DEFAULT 'online',
  `expired_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Tabel Order Details (updated: jumlah decimal)
-- ============================================================
CREATE TABLE IF NOT EXISTS `order_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `fk_detail_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Tabel Cart (updated: jumlah decimal)
-- ============================================================
CREATE TABLE IF NOT EXISTS `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL DEFAULT 1.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Tabel Contents
-- ============================================================
CREATE TABLE IF NOT EXISTS `contents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(200) NOT NULL,
  `isi` text DEFAULT NULL,
  `tipe` enum('tentang','informasi','banner') NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `contents` (`id`, `judul`, `isi`, `tipe`) VALUES
(1, 'Selamat Datang di Warung Rafie', 'Belanja kebutuhan sehari-hari lebih mudah, cepat, dan terpercaya. Dapatkan produk segar dan berkualitas dengan harga terbaik.', 'banner'),
(2, 'Tentang Kami', 'Warung Rafie adalah solusi belanja harian Anda. Kami menyediakan berbagai macam kebutuhan pokok mulai dari sembako, minuman, hingga perlengkapan mandi dengan harga yang terjangkau dan pelayanan yang ramah.', 'tentang'),
(3, 'Informasi Pengiriman', 'Kami melayani pengiriman area lokal dengan ongkir yang menyesuaikan jarak. Pesanan juga bisa diambil langsung di toko (gratis ongkir).', 'informasi');

-- ============================================================
-- [NEW] Tabel Notifications
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `target_role` enum('user','admin','kasir') DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `tipe` enum('order_baru','status_update','payment','system') NOT NULL DEFAULT 'system',
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_notif_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- [NEW] Tabel Wishlist
-- ============================================================
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_wishlist` (`user_id`, `product_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- [NEW] Tabel Loyalty Log
-- ============================================================
CREATE TABLE IF NOT EXISTS `loyalty_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `poin` int(11) NOT NULL,
  `tipe` enum('earned','used') NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `fk_loyalty_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_loyalty_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- [NEW] Tabel Settings (untuk rekening bank, QRIS, jam operasional, dll)
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default settings
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('jam_buka', '05:30'),
('jam_tutup', '21:00'),
('min_belanja_antar', '20000'),
('rek_bca_no', '1234567890'),
('rek_bca_nama', 'Warung Rafie'),
('rek_mandiri_no', '0987654321'),
('rek_mandiri_nama', 'Warung Rafie'),
('rek_bni_no', '1122334455'),
('rek_bni_nama', 'Warung Rafie'),
('qris_image', ''),
('ors_api_key', ''),
('loyalty_per_rupiah', '30000'),
('loyalty_potongan_per_10', '5000'),
('warung_lat', '-6.23068101993119'),
('warung_lon', '107.06912066931423');
