-- ============================================================
-- DATABASE: sistem_absensi
-- SISTEM ABSENSI KARYAWAN BERBASIS WEB (PHP Native & MySQL)
-- LOKASI: UNIVERSITAS POTENSI UTAMA MEDAN
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sistem_absensi` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sistem_absensi`;

-- ------------------------------------------------------------
-- 1. TABEL: shift_kerja
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `shift_kerja`;

CREATE TABLE `shift_kerja` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_shift` VARCHAR(100) NOT NULL,
  `jam_masuk` TIME NOT NULL,
  `jam_batas_terlambat` TIME NOT NULL,
  `jam_pulang` TIME NOT NULL,
  `keterangan` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2. TABEL: users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `pengajuan_izin`;
DROP TABLE IF EXISTS `absensi`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nik` VARCHAR(30) NULL,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `no_wa` VARCHAR(25) NULL,
  `password` VARCHAR(255) NOT NULL,
  `foto` VARCHAR(255) DEFAULT 'default-user.png',
  `role` ENUM('admin', 'karyawan') NOT NULL DEFAULT 'karyawan',
  `jabatan` VARCHAR(100) DEFAULT 'Staff',
  `departemen` VARCHAR(100) DEFAULT 'Teknologi Informasi',
  `status_kerja` ENUM('Tetap', 'Kontrak', 'Magang', 'Harian') DEFAULT 'Tetap',
  `shift_id` INT NULL DEFAULT 1,
  `status` ENUM('pending', 'aktif', 'nonaktif') NOT NULL DEFAULT 'pending',
  `catatan_penolakan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2b. TABEL: audit_log
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `audit_log`;

CREATE TABLE `audit_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `nama_user` VARCHAR(100) NULL,
  `aksi` VARCHAR(100) NOT NULL,
  `modul` VARCHAR(50) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_log_user` (`user_id`),
  INDEX `idx_log_aksi` (`aksi`),
  INDEX `idx_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. TABEL: lokasi_kantor
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `lokasi_kantor`;

CREATE TABLE `lokasi_kantor` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lokasi` VARCHAR(100) NOT NULL,
  `latitude` DECIMAL(10, 8) NOT NULL,
  `longitude` DECIMAL(11, 8) NOT NULL,
  `radius` INT NOT NULL COMMENT 'Radius valid dalam meter',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 4. TABEL: jam_absensi
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `jam_absensi`;

CREATE TABLE `jam_absensi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `jenis_absensi` ENUM('pagi', 'siang', 'pulang') NOT NULL UNIQUE,
  `jam_mulai` TIME NOT NULL,
  `jam_batas` TIME NOT NULL COMMENT 'Batas tepat waktu, lewat dari ini dihitung terlambat',
  `jam_selesai` TIME NOT NULL COMMENT 'Batas akhir absen diterima',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. TABEL: absensi
-- ------------------------------------------------------------
CREATE TABLE `absensi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenis_absensi` ENUM('pagi', 'siang', 'pulang') NOT NULL,
  `jenis_kerja` ENUM('kantor', 'wfh', 'dinas_luar') NOT NULL DEFAULT 'kantor',
  `jam_absen` TIME NOT NULL,
  `latitude` DECIMAL(10, 8) NULL,
  `longitude` DECIMAL(11, 8) NULL,
  `jarak` DECIMAL(10, 2) NULL COMMENT 'Jarak ke kantor dalam meter',
  `status` ENUM('hadir', 'terlambat', 'tidak_hadir', 'ditolak') NOT NULL DEFAULT 'hadir',
  `foto` VARCHAR(255) NULL,
  `device_info` VARCHAR(255) NULL,
  `user_agent` TEXT NULL,
  `keterangan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_absensi_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_absensi_user_id` (`user_id`),
  INDEX `idx_absensi_tanggal` (`tanggal`),
  INDEX `idx_absensi_jenis_absensi` (`jenis_absensi`),
  INDEX `idx_absensi_status` (`status`),
  UNIQUE KEY `unique_user_tgl_jenis` (`user_id`, `tanggal`, `jenis_absensi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 6. TABEL: pengajuan_izin
-- ------------------------------------------------------------
CREATE TABLE `pengajuan_izin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `jenis` ENUM('izin', 'sakit', 'cuti') NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `keterangan` TEXT NOT NULL,
  `bukti_foto` VARCHAR(255) NULL,
  `status` ENUM('pending', 'disetujui', 'ditolak') NOT NULL DEFAULT 'pending',
  `catatan_admin` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_izin_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_izin_user_id` (`user_id`),
  INDEX `idx_izin_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- DATA AWAL (SEEDER)
-- ------------------------------------------------------------

-- 1. Default Shift Kerja
INSERT INTO `shift_kerja` (`id`, `nama_shift`, `jam_masuk`, `jam_batas_terlambat`, `jam_pulang`, `keterangan`) VALUES
(1, 'Shift Reguler / Pagi', '08:00:00', '08:15:00', '17:00:00', 'Jam operasional normal kantor'),
(2, 'Shift Siang', '13:00:00', '13:15:00', '21:00:00', 'Jam operasional sore/malam'),
(3, 'Shift Fleksibel', '07:00:00', '09:00:00', '16:00:00', 'Jam kerja fleksibel');

-- 2. Default Users (Password: admin123 untuk admin, user123 untuk karyawan)
INSERT INTO `users` (`id`, `nama`, `username`, `email`, `password`, `foto`, `role`, `jabatan`, `departemen`, `shift_id`, `status`) VALUES
(1, 'Administrator', 'admin', 'admin@absensi.com', '$2y$10$wT8vM0P4eA8lT0KkXk2y7.Yl4Z6cRlmx7u7nQfR2A5gQk.dD8gZhy', 'default-user.png', 'admin', 'Super Administrator', 'Direksi & IT', 1, 'aktif'),
(2, 'Budi Santoso', 'karyawan', 'budi@absensi.com', '$2y$10$3z7cKpL3KkQjPqR7Z1rEwevB7mZ9rT0hK4gY5aF8dE6jH1wQ0xP2y', 'default-user.png', 'karyawan', 'Staff IT Support', 'Teknologi Informasi', 1, 'aktif');

-- 3. Default Lokasi: UNIVERSITAS POTENSI UTAMA (Jl. K.L. Yos Sudarso Km. 6,5 No. 3-A, Tanjung Mulia, Medan)
INSERT INTO `lokasi_kantor` (`id`, `nama_lokasi`, `latitude`, `longitude`, `radius`) VALUES
(1, 'Universitas Potensi Utama', 3.63750000, 98.67950000, 100);

-- 4. Default Jam Absensi
INSERT INTO `jam_absensi` (`id`, `jenis_absensi`, `jam_mulai`, `jam_batas`, `jam_selesai`) VALUES
(1, 'pagi', '06:00:00', '08:00:00', '10:00:00'),
(2, 'siang', '11:30:00', '12:30:00', '14:00:00'),
(3, 'pulang', '16:00:00', '17:00:00', '20:00:00');
