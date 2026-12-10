<?php
require_once __DIR__ . '/koneksi.php';

// Generate hash resmi dari PHP server yang sedang berjalan
$admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
$user_pass  = password_hash('user123', PASSWORD_BCRYPT);

try {
    // Update atau buat akun admin
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$admin_pass]);

    // Update atau buat akun karyawan
    $stmt2 = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'karyawan'");
    $stmt2->execute([$user_pass]);

    echo "<div style='font-family:sans-serif; padding:30px; text-align:center; max-width:550px; margin:50px auto; background:#d1fae5; border-radius:12px; border:1px solid #a7f3d0; color:#065f46;'>
            <h2 style='margin-top:0;'>✅ Kata Sandi Berhasil Disinkronkan!</h2>
            <p>Password akun bawaan telah diperbarui sesuai standar PHP server Anda:</p>
            <div style='background:white; padding:15px; border-radius:8px; text-align:left; font-family:monospace; margin:15px 0;'>
                <strong>Admin:</strong> username <code>admin</code> | password <code>admin123</code><br>
                <strong>Karyawan:</strong> username <code>karyawan</code> | password <code>user123</code>
            </div>
            <p><a href='" . base_url('auth/login.php') . "' style='display:inline-block; background:#2563eb; color:white; padding:10px 20px; text-decoration:none; border-radius:6px; font-weight:bold;'>👉 Masuk ke Halaman Login Sekarang</a></p>
          </div>";
} catch (PDOException $e) {
    echo "Gagal memperbarui: " . $e->getMessage();
}
