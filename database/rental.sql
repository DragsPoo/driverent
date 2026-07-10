-- Database DriveRent
-- APLIKASI MANAJEMEN DAN RENTAL KENDARAAN
-- UAS PROJECT

-- CREATE DATABASE IF NOT EXISTS `driverent_db`;
-- USE `driverent_db`;

SET FOREIGN_KEY_CHECKS = 0;


-- 1. Table roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_role` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed roles
INSERT INTO `roles` (`id`, `nama_role`) VALUES
(1, 'Admin'),
(2, 'Staff'),
(3, 'Customer')
ON DUPLICATE KEY UPDATE `nama_role`=VALUES(`nama_role`);

-- 2. Table users
-- Password default: admin123, staff123, customer123 (hashed using PASSWORD_DEFAULT)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role_id` INT NOT NULL,
  `status` ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed users (password hashes: admin123, staff123, customer123)
INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role_id`, `status`) VALUES
(1, 'Admin DriveRent', 'admin@driverent.com', '$2y$10$oXxZL15pzo4XcGtCjDkEsODjnAmFmjAyDmbGT/wSpdhw5ks8peTSO', 1, 'Aktif'),
(2, 'Budi Santoso (Staff)', 'staff@driverent.com', '$2y$10$sQEWEqvE0Zn1i9uJP/7UYOjWyJ6Dqv49MhnH0FUvSYtA300P9ZQbS', 2, 'Aktif'),
(3, 'Hadi Wijaya (Customer)', 'customer@driverent.com', '$2y$10$8QCgD3bh8RH.BmoIF1ZGx.QQOW5ra4FsvbqVRM.Ek9MFTiESMCg5a', 3, 'Aktif')
ON DUPLICATE KEY UPDATE `email`=VALUES(`email`);

-- 3. Table customers
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `status` ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed customers
INSERT INTO `customers` (`id`, `user_id`, `nama`, `email`, `hp`, `alamat`, `status`) VALUES
(1, 3, 'Hadi Wijaya (Customer)', 'customer@driverent.com', '081234567890', 'Jl. Sudirman No. 123, Pekanbaru', 'Aktif')
ON DUPLICATE KEY UPDATE `email`=VALUES(`email`);

-- 4. Table kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed kategori
INSERT INTO `kategori` (`id`, `nama_kategori`) VALUES
(1, 'MPV'),
(2, 'SUV'),
(3, 'Sedan'),
(4, 'Hatchback'),
(5, 'Pickup')
ON DUPLICATE KEY UPDATE `nama_kategori`=VALUES(`nama_kategori`);

-- 5. Table kendaraan
CREATE TABLE IF NOT EXISTS `kendaraan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kendaraan` VARCHAR(100) NOT NULL,
  `merk` VARCHAR(50) NOT NULL,
  `kategori_id` INT NOT NULL,
  `tahun` INT NOT NULL,
  `plat_nomor` VARCHAR(20) NOT NULL UNIQUE,
  `transmisi` ENUM('Manual', 'Automatic') NOT NULL,
  `bahan_bakar` VARCHAR(50) NOT NULL,
  `kapasitas` INT NOT NULL,
  `harga` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Tersedia', 'Disewa', 'Maintenance', 'Nonaktif') DEFAULT 'Tersedia',
  `deskripsi` TEXT NOT NULL,
  `foto` VARCHAR(255) DEFAULT 'default.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed kendaraan
INSERT INTO `kendaraan` (`id`, `nama_kendaraan`, `merk`, `kategori_id`, `tahun`, `plat_nomor`, `transmisi`, `bahan_bakar`, `kapasitas`, `harga`, `status`, `deskripsi`, `foto`) VALUES
(1, 'Toyota Avanza Veloz', 'Toyota', 1, 2022, 'BM 1234 AB', 'Automatic', 'Bensin', 7, 350000.00, 'Tersedia', 'Toyota Avanza Veloz terbaru dengan kenyamanan ekstra, hemat bahan bakar, dan interior luas.', 'avanza.jpg'),
(2, 'Toyota Innova Zenix', 'Toyota', 1, 2023, 'BM 2345 AC', 'Automatic', 'Bensin', 7, 650000.00, 'Tersedia', 'Innova Zenix generasi terbaru dengan teknologi modern, suspensi sangat nyaman, cocok untuk VIP.', 'zenix.jpg'),
(3, 'Mitsubishi Xpander Ultimate', 'Mitsubishi', 1, 2022, 'BM 3456 AD', 'Automatic', 'Bensin', 7, 400000.00, 'Tersedia', 'Xpander dengan desain futuristik, ground clearance tinggi, berkendara stabil dan tangguh.', 'xpander.jpg'),
(4, 'Suzuki Ertiga Hybrid', 'Suzuki', 1, 2022, 'BM 4567 AE', 'Manual', 'Bensin', 7, 300000.00, 'Tersedia', 'Ertiga Smart Hybrid, sangat irit bahan bakar, kabin lapang dan nyaman untuk keluarga.', 'ertiga.jpg'),
(5, 'Daihatsu Sigra', 'Daihatsu', 1, 2021, 'BM 5678 AF', 'Manual', 'Bensin', 7, 220000.00, 'Tersedia', 'Mobil keluarga kompak yang andal dan sangat lincah untuk lalu lintas kota yang padat.', 'sigra.jpg'),
(6, 'Wuling Confero S', 'Wuling', 1, 2021, 'BM 6789 AG', 'Manual', 'Bensin', 7, 200000.00, 'Tersedia', 'Confero S dengan kabin ekstra lega, captain seat di baris kedua, tarif sewa sangat hemat.', 'confero.jpg'),
(7, 'Hyundai Stargazer', 'Hyundai', 1, 2023, 'BM 7890 AH', 'Automatic', 'Bensin', 7, 380000.00, 'Tersedia', 'Stargazer bergaya modern futuristik dengan fitur keselamatan canggih (Smartsense).', 'stargazer.jpg'),
(8, 'Nissan Serena HWS', 'Nissan', 1, 2020, 'BM 8901 AI', 'Automatic', 'Bensin', 7, 800000.00, 'Tersedia', 'High Roof MPV mewah dengan pintu geser otomatis, kenyamanan kabin kelas utama.', 'serena.jpg'),
(9, 'Mitsubishi Pajero Sport', 'Mitsubishi', 2, 2021, 'BM 8888 XX', 'Automatic', 'Solar (Diesel)', 7, 750000.00, 'Tersedia', 'Mitsubishi Pajero Sport adalah SUV tangguh untuk segala medan dengan performa tinggi.', 'pajero.jpg'),
(10, 'Toyota Fortuner GR Sport', 'Toyota', 2, 2022, 'BM 9012 AJ', 'Automatic', 'Solar (Diesel)', 7, 800000.00, 'Tersedia', 'Fortuner GR Sport dengan tampilan macho, mesin diesel bertenaga besar, siap menaklukkan rintangan.', 'fortuner.jpg'),
(11, 'Honda HR-V Turbo', 'Honda', 2, 2022, 'BM 0123 AK', 'Automatic', 'Bensin', 5, 500000.00, 'Tersedia', 'HR-V RS dengan mesin VTEC Turbo yang bertenaga, kabin mewah, dan sunroof panorama.', 'hrv.jpg'),
(12, 'Hyundai Creta', 'Hyundai', 2, 2022, 'BM 1234 AL', 'Automatic', 'Bensin', 5, 450000.00, 'Tersedia', 'Creta dengan gaya modern dan dynamic, audio Bose premium, dan panoramic sunroof.', 'creta.jpg'),
(13, 'Wuling Almaz RS', 'Wuling', 2, 2022, 'BM 2345 AM', 'Automatic', 'Bensin', 5, 480000.00, 'Tersedia', 'Almaz RS dengan fitur asisten suara bahasa Indonesia (WIND) dan sistem kendara otonom.', 'almaz.jpg'),
(14, 'Suzuki Jimny 3-Door', 'Suzuki', 2, 2021, 'BM 3456 AN', 'Manual', 'Bensin', 4, 900000.00, 'Tersedia', 'SUV compact legendaris 4x4 dengan desain ikonik retro, siap untuk petualangan offroad.', 'jimny.jpg'),
(15, 'Mazda CX-5 GT', 'Mazda', 2, 2021, 'BM 4567 AO', 'Automatic', 'Bensin', 5, 700000.00, 'Tersedia', 'CX-5 dengan desain KODO yang artistik, interior mewah, dan handling berkendara yang presisi.', 'cx5.jpg'),
(16, 'Daihatsu Rocky Turbo', 'Daihatsu', 2, 2022, 'BM 5678 AP', 'Automatic', 'Bensin', 5, 320000.00, 'Tersedia', 'SUV compact lincah dengan mesin 1.0L Turbocharged yang responsif and hemat bensin.', 'rocky.jpg'),
(17, 'Honda Civic Turbo', 'Honda', 3, 2020, 'BM 9999 TO', 'Automatic', 'Bensin', 5, 800000.00, 'Tersedia', 'Honda Civic Turbo sedan sporty dengan akselerasi cepat dan kemewahan modern.', 'civic_turbo.jpg'),
(18, 'Toyota Camry Hybrid', 'Toyota', 3, 2021, 'BM 6789 AQ', 'Automatic', 'Bensin', 5, 1200000.00, 'Tersedia', 'Camry Hybrid sedan eksekutif mewah dengan kenyamanan kabin maksimal dan ramah lingkungan.', 'camry.jpg'),
(19, 'Mercedes-Benz C200', 'Mercedes-Benz', 3, 2021, 'BM 7890 AR', 'Automatic', 'Bensin', 5, 1800000.00, 'Tersedia', 'Sedan mewah premium Eropa dengan teknologi mutakhir dan kenyamanan bintang lima.', 'c200.jpg'),
(20, 'BMW 320i Sport', 'BMW', 3, 2022, 'BM 8901 AS', 'Automatic', 'Bensin', 5, 1900000.00, 'Tersedia', 'BMW Seri 3 dengan handling luar biasa, mesin TwinPower Turbo, interior sporty mewah.', '320i.jpg'),
(21, 'Toyota Vios', 'Toyota', 3, 2020, 'BM 9012 AT', 'Manual', 'Bensin', 5, 300000.00, 'Tersedia', 'Vios sedan legendaris yang tangguh, perawatan mudah, sangat irit bahan bakar.', 'vios.jpg'),
(22, 'Honda City Sedan', 'Honda', 3, 2021, 'BM 0123 AU', 'Automatic', 'Bensin', 5, 380000.00, 'Tersedia', 'City Sedan dengan desain modern, interior senyap, bagasi super luas untuk barang bawaan.', 'civic.jpg'),
(23, 'Honda Brio Satya', 'Honda', 4, 2021, 'BM 4567 AA', 'Manual', 'Bensin', 5, 230000.00, 'Tersedia', 'Honda Brio lincah dan hemat bahan bakar, sangat cocok untuk area perkotaan padat.', 'brio.jpg'),
(24, 'Toyota Yaris GR Sport', 'Toyota', 4, 2022, 'BM 1234 AV', 'Automatic', 'Bensin', 5, 400000.00, 'Tersedia', 'Yaris GR Sport hatchback dengan suspensi sporty, desain tajam, lincah bermanuver.', 'yaris.jpg'),
(25, 'Honda Jazz RS', 'Honda', 4, 2019, 'BM 2345 AW', 'Automatic', 'Bensin', 5, 350000.00, 'Tersedia', 'Jazz RS hatchback legendaris dengan kabin fleksibel (Ultra Seat), eksterior sangat sporty.', 'jazz.jpg'),
(26, 'Suzuki Baleno Hatchback', 'Suzuki', 4, 2021, 'BM 3456 AX', 'Automatic', 'Bensin', 5, 320000.00, 'Tersedia', 'Baleno Hatchback bernilai tinggi dengan kabin luas dan konsumsi bensin yang sangat irit.', 'baleno.jpg'),
(27, 'Hyundai Ioniq 5 (EV)', 'Hyundai', 4, 2022, 'BM 4567 AY', 'Automatic', 'Listrik', 5, 150000.00, 'Tersedia', 'Mobil listrik murni (EV) masa kini dengan desain retro futuristik, pengisian daya cepat.', 'ioniq.jpg'),
(28, 'Toyota Hilux D-Cab', 'Toyota', 5, 2019, 'BM 3333 KL', 'Manual', 'Solar (Diesel)', 5, 600000.00, 'Tersedia', 'Toyota Hilux double cabin dengan bak terbuka, handal untuk kebutuhan kargo atau offroad.', 'hilux.jpg'),
(29, 'Mitsubishi Triton 4x4', 'Mitsubishi', 5, 2020, 'BM 5678 AZ', 'Manual', 'Solar (Diesel)', 5, 580000.00, 'Tersedia', 'Triton dengan ketangguhan penggerak 4x4, desain modern Dynamic Shield, performa tangguh.', 'triton.jpg'),
(30, 'Isuzu D-Max', 'Isuzu', 5, 2021, 'BM 6789 BA', 'Manual', 'Solar (Diesel)', 5, 550000.00, 'Tersedia', 'D-Max dengan mesin Isuzu BluePower Diesel legendaris yang terkenal bandel dan bertenaga.', 'dmax.jpg')
ON DUPLICATE KEY UPDATE `plat_nomor`=VALUES(`plat_nomor`);

-- 9. Table promo
CREATE TABLE IF NOT EXISTS `promo` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_promo` VARCHAR(100) NOT NULL,
  `kode_promo` VARCHAR(50) NOT NULL,
  `banner` VARCHAR(255) DEFAULT 'promo_default.jpg',
  `deskripsi` TEXT NOT NULL,
  `diskon` INT NOT NULL, -- persentase (e.g. 10 untuk 10%)
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed promo
INSERT INTO `promo` (`id`, `nama_promo`, `kode_promo`, `banner`, `deskripsi`, `diskon`, `tanggal_mulai`, `tanggal_selesai`) VALUES
(1, 'Promo Weekend Ceria', 'CERIA15', 'promo1.jpg', 'Dapatkan potongan harga sewa langsung sebesar 15% untuk semua jenis mobil SUV dan Sedan selama periode liburan sekolah.', 15, '2026-06-01', '2026-07-31'),
(2, 'Voucher Member Baru', 'NEW10', 'promo2.jpg', 'Gunakan diskon 10% untuk transaksi pertama Anda di DriveRent. Berlaku bagi pengguna yang baru mendaftar akun.', 10, '2026-01-01', '2026-12-31'),
(3, 'Spesial Weekend Gateaway', 'WEEKEND12', 'promo_default.jpg', 'Nikmati tarif khusus diskon 12% untuk sewa lepas kunci minimum 3 hari di hari Sabtu & Minggu.', 12, '2026-06-01', '2026-08-31')
ON DUPLICATE KEY UPDATE `nama_promo`=VALUES(`nama_promo`);

-- 6. Table rental
CREATE TABLE IF NOT EXISTS `rental` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice` VARCHAR(50) NOT NULL UNIQUE,
  `customer_id` INT NOT NULL,
  `kendaraan_id` INT NOT NULL,
  `promo_id` INT DEFAULT NULL,
  `tanggal_rental` DATE NOT NULL,
  `tanggal_kembali` DATE NOT NULL,
  `durasi` INT NOT NULL,
  `harga_perhari` DECIMAL(10,2) NOT NULL,
  `total_harga` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Booking', 'Diproses', 'Berjalan', 'Selesai', 'Batal') DEFAULT 'Booking',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`kendaraan_id`) REFERENCES `kendaraan` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`promo_id`) REFERENCES `promo` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed rental (example)
INSERT INTO `rental` (`id`, `invoice`, `customer_id`, `kendaraan_id`, `promo_id`, `tanggal_rental`, `tanggal_kembali`, `durasi`, `harga_perhari`, `total_harga`, `status`) VALUES
(1, 'INV-20260627-001', 1, 1, NULL, '2026-06-28', '2026-06-30', 2, 350000.00, 700000.00, 'Booking')
ON DUPLICATE KEY UPDATE `invoice`=VALUES(`invoice`);

-- 7. Table pembayaran
CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `rental_id` INT NOT NULL,
  `invoice` VARCHAR(50) NOT NULL,
  `customer_id` INT NOT NULL,
  `total_bayar` DECIMAL(10,2) NOT NULL,
  `metode_pembayaran` ENUM('Cash', 'Transfer', 'QRIS') NOT NULL,
  `bukti_pembayaran` VARCHAR(255) DEFAULT NULL,
  `status_pembayaran` ENUM('Belum bayar', 'DP', 'Lunas') DEFAULT 'Belum bayar',
  `tanggal_bayar` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`rental_id`) REFERENCES `rental` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed pembayaran
INSERT INTO `pembayaran` (`id`, `rental_id`, `invoice`, `customer_id`, `total_bayar`, `metode_pembayaran`, `bukti_pembayaran`, `status_pembayaran`) VALUES
(1, 1, 'INV-20260627-001', 1, 700000.00, 'Transfer', NULL, 'Belum bayar')
ON DUPLICATE KEY UPDATE `invoice`=VALUES(`invoice`);

-- 8. Table pengembalian
CREATE TABLE IF NOT EXISTS `pengembalian` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `rental_id` INT NOT NULL,
  `invoice` VARCHAR(50) NOT NULL,
  `tanggal_kembali_real` DATE DEFAULT NULL,
  `telat` INT DEFAULT 0, -- dalam hari
  `denda` DECIMAL(10,2) DEFAULT 0.00, -- denda per hari
  `total_denda` DECIMAL(10,2) DEFAULT 0.00,
  `status_kembali` ENUM('Belum Kembali', 'Sudah Kembali') DEFAULT 'Belum Kembali',
  FOREIGN KEY (`rental_id`) REFERENCES `rental` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed pengembalian
INSERT INTO `pengembalian` (`id`, `rental_id`, `invoice`, `tanggal_kembali_real`, `telat`, `denda`, `total_denda`, `status_kembali`) VALUES
(1, 1, 'INV-20260627-001', NULL, 0, 50000.00, 0.00, 'Belum Kembali')
ON DUPLICATE KEY UPDATE `invoice`=VALUES(`invoice`);

-- 10. Table testimoni
CREATE TABLE IF NOT EXISTS `testimoni` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `kendaraan_id` INT DEFAULT NULL,
  `nama_customer` VARCHAR(100) NOT NULL,
  `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `komentar` TEXT NOT NULL,
  `status` ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
  `tampilkan_di_home` ENUM('Ya', 'Tidak') DEFAULT 'Tidak',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`kendaraan_id`) REFERENCES `kendaraan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed testimoni
INSERT INTO `testimoni` (`id`, `customer_id`, `kendaraan_id`, `nama_customer`, `rating`, `komentar`, `status`, `tampilkan_di_home`) VALUES
(1, 1, 9, 'Hadi Wijaya', 5, 'Ulasan [Mitsubishi Pajero Sport]: Sangat puas dengan pelayanan DriveRent! Mobil Pajero nya bersih, wangi, dan mesinnya sangat prima untuk perjalanan keluarga.', 'Aktif', 'Ya'),
(2, 1, 23, 'Rina Amelia', 5, 'Ulasan [Honda Brio Satya]: Proses sewa lepas kunci di DriveRent sangat cepat dan tidak ribet. Kondisi Brio-nya sangat mulus dan irit banget untuk keliling kota.', 'Aktif', 'Ya'),
(3, 1, 17, 'Yusuf Pratama', 5, 'Ulasan [Honda Civic Turbo]: Sewa Civic Turbo buat acara wisuda anak kemarin, mobilnya ganteng banget dan bersih luar dalam. Pelayanannya kelas bintang lima!', 'Aktif', 'Ya'),
(4, 1, 2, 'Indah Permatasari', 4, 'Ulasan [Toyota Innova Zenix]: Mobil Innova Zenix-nya nyaman sekali, suaranya senyap dan AC-nya dingin. Next time pasti sewa di sini lagi.', 'Aktif', 'Tidak'),
(5, 1, NULL, 'Dedy Kurniawan', 5, 'Sangat direkomendasikan! Staff ramah, respon cepat, dan mobil diantarkan tepat waktu ke stasiun.', 'Aktif', 'Tidak')
ON DUPLICATE KEY UPDATE `id`=VALUES(`id`);

-- 11. Table activity_log
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `aktivitas` VARCHAR(100) NOT NULL,
  `detail` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `activity_log` (`id`, `user_id`, `aktivitas`, `detail`) VALUES
(1, 1, 'System Initialization', 'Database DriveRent berhasil diinstal.')
ON DUPLICATE KEY UPDATE `id`=VALUES(`id`);

SET FOREIGN_KEY_CHECKS = 1;
