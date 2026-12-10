<?php
/**
 * ============================================================
 * KONFIGURASI SISTEM & KONEKSI DATABASE
 * Aplikasi: Sistem Absensi Karyawan Berbasis Web
 * ============================================================
 */

// Mulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set zona waktu default ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Parameter Koneksi Database MySQL
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'sistem_absensi';

// Buat koneksi menggunakan PDO (Prepared Statements untuk keamanan dari SQL Injection)
try {
    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);

    // Auto-migration jika tabel atau kolom baru belum tersedia
    try {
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
          INDEX `idx_izin_user_id` (`user_id`),
          INDEX `idx_izin_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Periksa kolom di users
        $user_cols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('nik', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `nik` VARCHAR(30) NULL AFTER `id`");
        }
        if (!in_array('no_wa', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `no_wa` VARCHAR(25) NULL AFTER `email`");
        }
        if (!in_array('jabatan', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `jabatan` VARCHAR(100) DEFAULT 'Staff'");
        }
        if (!in_array('departemen', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `departemen` VARCHAR(100) DEFAULT 'Teknologi Informasi'");
        }
        if (!in_array('status_kerja', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `status_kerja` ENUM('Tetap', 'Kontrak', 'Magang', 'Harian') DEFAULT 'Tetap'");
        }
        if (!in_array('catatan_penolakan', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `catatan_penolakan` TEXT NULL");
        }
        if (!in_array('shift_id', $user_cols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `shift_id` INT NULL DEFAULT 1");
        }

        // Pastikan status users mendukung 'pending', 'aktif', 'nonaktif'
        try {
            $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `status` ENUM('pending', 'aktif', 'nonaktif') NOT NULL DEFAULT 'pending'");
        } catch (Exception $e_status) {}

        // Pastikan admin bawaan tetap aktif
        $pdo->exec("UPDATE `users` SET `status` = 'aktif' WHERE `role` = 'admin' AND (`status` = 'pending' OR `status` IS NULL)");

        // Tabel Audit Log Aktivitas Keamanan & Perubahan Data
        $pdo->exec("CREATE TABLE IF NOT EXISTS `audit_log` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Seed shift jika belum ada data
        $shift_count = $pdo->query("SELECT COUNT(*) FROM `shift_kerja`")->fetchColumn();
        if ($shift_count == 0) {
            $pdo->exec("INSERT INTO `shift_kerja` (`nama_shift`, `jam_masuk`, `jam_batas_terlambat`, `jam_pulang`, `keterangan`) VALUES
            ('Shift Reguler / Pagi', '08:00:00', '08:15:00', '17:00:00', 'Jam operasional normal kantor'),
            ('Shift Siang', '13:00:00', '13:15:00', '21:00:00', 'Jam operasional sore/malam'),
            ('Shift Fleksibel', '07:00:00', '09:00:00', '16:00:00', 'Jam kerja fleksibel')");
        }
    } catch (Exception $migrate_e) {
        // Abaikan error minor auto-migration
    }
} catch (PDOException $e) {
    // Tampilkan pesan error ramah jika database belum diimport
    die("<div style='font-family:sans-serif; padding:20px; background:#fff3cd; color:#856404; border:1px solid #ffeeba; border-radius:8px; margin:30px auto; max-width:600px;'>
            <h3 style='margin-top:0;'>⚠️ Gagal Terhubung ke Database</h3>
            <p>Pastikan MySQL di XAMPP sudah berjalan dan database <strong>`sistem_absensi`</strong> sudah dibuat serta diimport dari folder <code>database/absensi.sql</code>.</p>
            <p><strong>Pesan Error Teknis:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
         </div>");
}

/**
 * Helper: Mendapatkan base URL proyek secara dinamis
 */
function base_url($path = '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    
    // Deteksi sub-folder script
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    
    // Ambil root folder proyek (Sistem_Absensi)
    $parts = explode('/', trim($script_dir, '/'));
    $project_root = '';
    
    // Cari index posisi 'Sistem_Absensi' atau gunakan subfolder pertama
    $target_dir_index = false;
    foreach ($parts as $idx => $part) {
        if (strcasecmp($part, 'Sistem_Absensi') === 0) {
            $target_dir_index = $idx;
            break;
        }
    }
    
    if ($target_dir_index !== false) {
        $project_root = '/' . implode('/', array_slice($parts, 0, $target_dir_index + 1));
    } else {
        $project_root = $script_dir !== '/' ? $script_dir : '';
    }
    
    $clean_path = ltrim($path, '/');
    return rtrim($protocol . $host . $project_root, '/') . ($clean_path ? '/' . $clean_path : '');
}

/**
 * Helper: Sanitasi input form
 */
function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Helper: Set flash message
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

/**
 * Helper: Ambil flash message
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Helper: Hitung jarak antara 2 titik koordinat GPS (Formula Haversine) dalam satuan Meter
 */
function hitung_jarak($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371000; // Radius bumi dalam meter
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
         
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $earth_radius * $c;
    
    return round($distance, 2); // Mengembalikan nilai jarak dalam meter
}

/**
 * Helper: Deteksi Device / Browser secara sederhana
 */
function get_device_info() {
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $platform = 'Unknown Platform';
    $browser = 'Unknown Browser';
    
    // Platform detection
    if (preg_match('/linux/i', $agent)) {
        $platform = 'Linux';
    } elseif (preg_match('/macintosh|mac os x/i', $agent)) {
        $platform = 'Mac OS';
    } elseif (preg_match('/windows|win32/i', $agent)) {
        $platform = 'Windows';
    } elseif (preg_match('/android/i', $agent)) {
        $platform = 'Android';
    } elseif (preg_match('/iphone|ipad|ipod/i', $agent)) {
        $platform = 'iOS';
    }
    
    // Browser detection
    if (preg_match('/msie/i', $agent) && !preg_match('/opera/i', $agent)) {
        $browser = 'Internet Explorer';
    } elseif (preg_match('/firefox/i', $agent)) {
        $browser = 'Mozilla Firefox';
    } elseif (preg_match('/chrome/i', $agent)) {
        $browser = 'Google Chrome';
    } elseif (preg_match('/safari/i', $agent)) {
        $browser = 'Apple Safari';
    } elseif (preg_match('/opera/i', $agent)) {
        $browser = 'Opera';
    } elseif (preg_match('/edge/i', $agent)) {
        $browser = 'Microsoft Edge';
    }
    
    return "{$platform} - {$browser}";
}

/**
 * Helper: Catat Log Audit Keamanan & Perubahan Data Sistem
 */
function catat_log($aksi, $modul, $deskripsi, $user_id = null, $nama_user = null) {
    global $pdo;
    if (!isset($pdo)) return;

    try {
        $uid = $user_id ?? ($_SESSION['user_id'] ?? null);
        $uname = $nama_user ?? ($_SESSION['nama'] ?? 'Sistem');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, nama_user, aksi, modul, deskripsi, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$uid, $uname, $aksi, $modul, $deskripsi, $ip, $agent]);
    } catch (Exception $e) {
        // Abaikan error minor logging
    }
}
?>
