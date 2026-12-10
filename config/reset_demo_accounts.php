<?php
require_once __DIR__ . '/koneksi.php';

// Generate hash resmi dari PHP server yang sedang berjalan
$admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
$user_pass  = password_hash('user123', PASSWORD_BCRYPT);

try {
    // 1. Sinkronisasi Akun Administrator
    $check_admin = $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetch();
    if ($check_admin) {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, status = 'aktif' WHERE username = 'admin'");
        $stmt->execute([$admin_pass]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (nama, username, email, password, role, jabatan, departemen, status) VALUES ('Administrator', 'admin', 'admin@absensi.com', ?, 'admin', 'Super Administrator', 'Direksi & IT', 'aktif')");
        $stmt->execute([$admin_pass]);
    }

    // 2. Sinkronisasi Akun Karyawan Demo
    $check_karyawan = $pdo->query("SELECT id FROM users WHERE username = 'karyawan'")->fetch();
    if ($check_karyawan) {
        $stmt2 = $pdo->prepare("UPDATE users SET password = ?, status = 'aktif' WHERE username = 'karyawan'");
        $stmt2->execute([$user_pass]);
    } else {
        $stmt2 = $pdo->prepare("INSERT INTO users (nama, username, email, password, role, jabatan, departemen, status) VALUES ('Budi Santoso', 'karyawan', 'budi@absensi.com', ?, 'karyawan', 'Staff IT Support', 'Teknologi Informasi', 'aktif')");
        $stmt2->execute([$user_pass]);
    }

    echo "<div style='font-family:sans-serif; padding:30px; text-align:center; max-width:550px; margin:50px auto; background:#d1fae5; border-radius:12px; border:1px solid #a7f3d0; color:#065f46; box-shadow:0 4px 15px rgba(0,0,0,0.08);'>
            <h2 style='margin-top:0;'>✅ Kata Sandi Berhasil Disinkronkan!</h2>
            <p>Password akun bawaan telah diperbarui dan langsung siap digunakan untuk login:</p>
            <div style='background:white; padding:15px; border-radius:8px; text-align:left; font-family:monospace; margin:15px 0; border:1px solid #e2e8f0; line-height:1.8;'>
                <strong style='color:#1e40af;'>Admin:</strong> username: <code style='background:#f1f5f9; padding:2px 6px; border-radius:4px;'>admin</code> | password: <code style='background:#fef3c7; color:#92400e; padding:2px 6px; border-radius:4px;'>admin123</code><br>
                <strong style='color:#059669;'>Karyawan:</strong> username: <code style='background:#f1f5f9; padding:2px 6px; border-radius:4px;'>karyawan</code> | password: <code style='background:#fef3c7; color:#92400e; padding:2px 6px; border-radius:4px;'>user123</code>
            </div>
            <p><a href='" . base_url('auth/login.php') . "' style='display:inline-block; background:#2563eb; color:white; padding:12px 24px; text-decoration:none; border-radius:8px; font-weight:bold; box-shadow:0 2px 6px rgba(37,99,235,0.4);'>👉 Masuk ke Halaman Login Sekarang</a></p>
          </div>";
} catch (PDOException $e) {
    echo "<div style='font-family:sans-serif; padding:20px; color:#b91c1c; background:#fee2e2; border-radius:8px; max-width:500px; margin:50px auto;'>Gagal memperbarui: " . htmlspecialchars($e->getMessage()) . "</div>";
}
