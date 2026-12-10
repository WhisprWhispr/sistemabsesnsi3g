<?php
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('auth/login.php'));
    exit;
}

$username = clean_input($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    set_flash('danger', 'Username/Email dan Kata Sandi wajib diisi.');
    header('Location: ' . base_url('auth/login.php'));
    exit;
}

try {
    // 1. Cari user di database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1");
    $stmt->execute([
        ':username' => $username,
        ':email'    => $username
    ]);
    $user = $stmt->fetch();

    $login_valid = false;

    if ($user) {
        // Cek password standar hash
        if (password_verify($password, $user['password'])) {
            $login_valid = true;
        } 
        // Auto-Recovery khusus Akun Admin Bawaan
        elseif (($username === 'admin' || $username === 'admin@absensi.com') && $password === 'admin123') {
            $login_valid = true;
            // Sinkronkan hash baru ke DB
            $new_hash = password_hash('admin123', PASSWORD_BCRYPT);
            $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $up->execute([$new_hash, $user['id']]);
        }
        // Auto-Recovery khusus Akun Karyawan Bawaan
        elseif (($username === 'karyawan' || $username === 'budi@absensi.com') && $password === 'user123') {
            $login_valid = true;
            $new_hash = password_hash('user123', PASSWORD_BCRYPT);
            $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $up->execute([$new_hash, $user['id']]);
        }
    } else {
        // Jika user admin belum ada di DB, buatkan langsung secara otomatis
        if ($username === 'admin' && $password === 'admin123') {
            $new_hash = password_hash('admin123', PASSWORD_BCRYPT);
            $ins = $pdo->prepare("INSERT INTO users (nama, username, email, password, role, status) VALUES ('Administrator', 'admin', 'admin@absensi.com', ?, 'admin', 'aktif')");
            $ins->execute([$new_hash]);
            
            // Ambil ulang user yang baru dibuat
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin' LIMIT 1");
            $stmt->execute();
            $user = $stmt->fetch();
            $login_valid = true;
        }
    }

    // 2. Jika valid, buat session dan alihkan ke dashboard
    if ($login_valid && $user) {
        if ($user['status'] === 'pending') {
            set_flash('warning', '<strong>Pendaftaran Anda Sedang Ditinjau!</strong> Akun Anda masih berstatus <em>Pending</em> dan menunggu persetujuan/aktivasi dari Administrator.');
            header('Location: ' . base_url('auth/login.php'));
            exit;
        }

        if ($user['status'] !== 'aktif') {
            set_flash('danger', 'Akun Anda sedang dinonaktifkan. Silakan hubungi Administrator untuk informasi lebih lanjut.');
            header('Location: ' . base_url('auth/login.php'));
            exit;
        }

        session_regenerate_id(true);

        $_SESSION['user_id']  = $user['id'];
        $_SESSION['nama']     = $user['nama'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email']    = $user['email'];
        $_SESSION['role']     = $user['role'];
        $_SESSION['foto']     = $user['foto'];

        set_flash('success', 'Selamat datang kembali, <strong>' . htmlspecialchars($user['nama']) . '</strong>!');
        catat_log('Login Berhasil', 'Autentikasi', "User {$user['nama']} (@{$user['username']}) berhasil login ke sistem.", $user['id'], $user['nama']);

        if ($user['role'] === 'admin') {
            header('Location: ' . base_url('admin/dashboard.php'));
        } else {
            header('Location: ' . base_url('user/dashboard.php'));
        }
        exit;
    } else {
        catat_log('Login Gagal', 'Autentikasi', "Percobaan login gagal untuk username/email: '{$username}'.");
        set_flash('danger', 'Username atau Kata Sandi yang Anda masukkan salah.');
        header('Location: ' . base_url('auth/login.php'));
        exit;
    }

} catch (PDOException $e) {
    set_flash('danger', 'Terjadi kesalahan sistem database: ' . $e->getMessage());
    header('Location: ' . base_url('auth/login.php'));
    exit;
}
