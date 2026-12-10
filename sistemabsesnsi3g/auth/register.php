<?php
require_once __DIR__ . '/../config/koneksi.php';

// Jika sudah login, lempar ke dashboard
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
    <title>Pendaftaran Karyawan - Sistem Absensi</title>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 480px;">
        <div class="auth-header">
            <div class="logo-icon">
                <i class="bi bi-person-plus-fill"></i>
            </div>
            <h4 class="fw-bold mb-1">Daftar Akun Karyawan</h4>
            <p class="mb-0 text-light opacity-75 small">Lengkapi formulir untuk membuat akun baru</p>
        </div>
        <div class="auth-body">
            
            <div class="alert alert-info border-0 rounded-3 small py-2 px-3 mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill fs-5 text-info"></i>
                <div>
                    <strong>Info Persetujuan:</strong> Akun baru yang didaftarkan akan berstatus <em>Pending</em> dan memerlukan verifikasi/persetujuan dari Administrator.
                </div>
            </div>

            <form action="<?= base_url('auth/proses_register.php'); ?>" method="POST" enctype="multipart/form-data">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="nama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person text-secondary"></i></span>
                            <input type="text" class="form-control" id="nama" name="nama" placeholder="Budi Santoso" required autofocus>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="nik" class="form-label fw-semibold">NIK / ID Karyawan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-card-text text-secondary"></i></span>
                            <input type="text" class="form-control" id="nik" name="nik" placeholder="127102...">
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-at text-secondary"></i></span>
                            <input type="text" class="form-control" id="username" name="username" placeholder="budisantoso" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="no_wa" class="form-label fw-semibold">No. WhatsApp</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-whatsapp text-secondary"></i></span>
                            <input type="text" class="form-control" id="no_wa" name="no_wa" placeholder="081234567890">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-secondary"></i></span>
                        <input type="email" class="form-control" id="email" name="email" placeholder="budi@absensi.com" required>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="jabatan" class="form-label fw-semibold">Jabatan</label>
                        <input type="text" class="form-control" id="jabatan" name="jabatan" placeholder="Staff IT">
                    </div>
                    <div class="col-md-6">
                        <label for="departemen" class="form-label fw-semibold">Departemen</label>
                        <input type="text" class="form-control" id="departemen" name="departemen" placeholder="Teknologi Informasi">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="foto" class="form-label fw-semibold">Foto Wajah (Master Biometrik) <small class="text-muted">(Disarankan)</small></label>
                    <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/jpg">
                    <small class="text-muted" style="font-size: 0.75rem;">Unggah foto wajah tampak depan yang jelas dan terang untuk validasi scan wajah saat absensi.</small>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" minlength="6" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm mb-3">
                    <i class="bi bi-person-plus-fill me-1"></i> Ajukan Pendaftaran Akun
                </button>

                <div class="text-center">
                    <span class="text-muted small">Sudah memiliki akun?</span>
                    <a href="<?= base_url('auth/login.php'); ?>" class="text-decoration-none fw-semibold small text-primary ms-1">Masuk di sini</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
