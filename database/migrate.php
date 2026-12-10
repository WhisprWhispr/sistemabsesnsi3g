<?php
/**
 * Auto-migration & Update Database Schema
 */
require_once __DIR__ . '/../config/koneksi.php';

try {
    // 1. Table pengajuan_izin
    $pdo->exec("CREATE TABLE IF NOT EXISTS `pengajuan_izin` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Table shift_kerja
    $pdo->exec("CREATE TABLE IF NOT EXISTS `shift_kerja` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `nama_shift` VARCHAR(100) NOT NULL,
      `jam_masuk` TIME NOT NULL,
      `jam_batas_terlambat` TIME NOT NULL,
      `jam_pulang` TIME NOT NULL,
      `keterangan` VARCHAR(255) NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Seed shift_kerja if empty
    $shift_count = $pdo->query("SELECT COUNT(*) FROM `shift_kerja`")->fetchColumn();
    if ($shift_count == 0) {
        $pdo->exec("INSERT INTO `shift_kerja` (`nama_shift`, `jam_masuk`, `jam_batas_terlambat`, `jam_pulang`, `keterangan`) VALUES
        ('Shift Reguler / Pagi', '08:00:00', '08:15:00', '17:00:00', 'Jam operasional normal kantor'),
        ('Shift Siang', '13:00:00', '13:15:00', '21:00:00', 'Jam operasional sore/malam'),
        ('Shift Fleksibel', '07:00:00', '09:00:00', '16:00:00', 'Jam kerja fleksibel')");
    }

    // 4. Update users columns if not exist
    $cols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('jabatan', $cols)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `jabatan` VARCHAR(100) DEFAULT 'Staff'");
    }
    if (!in_array('departemen', $cols)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `departemen` VARCHAR(100) DEFAULT 'Umum'");
    }
    if (!in_array('shift_id', $cols)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `shift_id` INT NULL DEFAULT 1");
    }

    echo "Migration Completed Successfully!\n";
} catch (PDOException $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
}
