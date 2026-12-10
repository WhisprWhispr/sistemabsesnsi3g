<?php
require_once __DIR__ . '/config/koneksi.php';

// Jika sudah login, redirect ke dashboard masing-masing role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ' . base_url('admin/dashboard.php'));
        exit;
    } else {
        header('Location: ' . base_url('user/dashboard.php'));
        exit;
    }
}

// Jika belum login, redirect ke halaman login
header('Location: ' . base_url('auth/login.php'));
exit;
