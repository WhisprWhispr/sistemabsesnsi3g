<?php
require_once __DIR__ . '/../config/koneksi.php';

// Jika sudah login, langsung lempar ke dashboard masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ' . base_url('admin/dashboard.php'));
    } else {
        header('Location: ' . base_url('user/dashboard.php'));
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Absensi Karyawan</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.1'); ?>">
</head>
<body>

<div class="auth-wrapper d-flex flex-column align-items-center justify-content-center">
    <div class="auth-card">
        <div class="auth-header">
            <div class="mb-2">
                <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo Absensi" width="64" height="64" class="rounded-4 shadow">
            </div>
            <h4 class="fw-bold mb-1">Sistem Absensi Karyawan</h4>
            <p class="mb-0 text-light opacity-75 small">Silakan masuk menggunakan akun Anda</p>
        </div>
        <div class="auth-body">
            
            <!-- Tampilkan Pesan Flash jika ada -->
            <?php include __DIR__ . '/../components/alert.php'; ?>

            <form action="<?= base_url('auth/proses_login.php'); ?>" method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">Username atau Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person text-secondary"></i></span>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username/email" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                    <div class="input-group mb-2">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
                    </div>
                    <div class="text-end">
                        <a href="<?= base_url('auth/lupa_password.php'); ?>" class="small text-decoration-none text-primary fw-semibold">
                            <i class="bi bi-question-circle me-1"></i> Lupa Sandi?
                        </a>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                </button>

                <div class="text-center">
                    <span class="text-muted small">Belum memiliki akun karyawan?</span>
                    <a href="<?= base_url('auth/register.php'); ?>" class="text-decoration-none fw-semibold small text-primary ms-1">Daftar Akun</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Copyright & Legal -->
    <div class="text-center mt-3 text-white-50" style="font-size: 0.82rem;">
        <div>&copy; <?= date('Y'); ?> <strong>Sistem Absensi Karyawan</strong> - All rights reserved.</div>
        <div class="mt-1" style="font-size: 0.78rem;">
            <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalKebijakanPrivasi" class="text-white-50 text-decoration-underline me-2">Kebijakan Privasi</a>
            <span>&bull;</span>
            <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalSyaratKetentuan" class="text-white-50 text-decoration-underline ms-2">Syarat & Ketentuan</a>
        </div>
    </div>
</div>

<!-- Modal Legal -->
<?php include __DIR__ . '/../components/modal_legal.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Proteksi Anti Klik Kanan -->
<script src="<?= base_url('assets/js/anti_click.js'); ?>"></script>
</body>
</html>
