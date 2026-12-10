<?php
/**
 * Middleware Proteksi Autentikasi dan Role-Based Access Control (RBAC)
 */
require_once __DIR__ . '/../config/koneksi.php';

function check_auth($allowed_roles = []) {
    // 1. Cek apakah session login ada
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        set_flash('danger', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        header('Location: ' . base_url('auth/login.php'));
        exit;
    }

    // 2. Cek status keaktifan user di database secara realtime
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT id, status, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'aktif') {
            session_destroy();
            session_start();
            set_flash('danger', 'Akun Anda telah dinonaktifkan atau tidak ditemukan. Silakan hubungi admin.');
            header('Location: ' . base_url('auth/login.php'));
            exit;
        }

        // Sinkronisasi session role jika ada perubahan di DB
        $_SESSION['role'] = $user['role'];
    } catch (PDOException $e) {
        // Abaikan atau log error jika terjadi kendala sementara
    }

    // 3. Cek apakah role pengguna memiliki izin
    if (!empty($allowed_roles)) {
        if (is_string($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }

        if (!in_array($_SESSION['role'], $allowed_roles)) {
            set_flash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk membuka halaman tersebut.');
            if ($_SESSION['role'] === 'admin') {
                header('Location: ' . base_url('admin/dashboard.php'));
            } else {
                header('Location: ' . base_url('user/dashboard.php'));
            }
            exit;
        }
    }
}

/**
 * Alias function: cek_akses()
 */
function cek_akses($allowed_roles = []) {
    check_auth($allowed_roles);
}
?>

