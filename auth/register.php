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
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.1'); ?>">
</head>
<body>

<div class="auth-wrapper d-flex flex-column align-items-center justify-content-center">
    <div class="auth-card" style="max-width: 480px;">
        <div class="auth-header">
            <div class="mb-2">
                <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo Absensi" width="60" height="60" class="rounded-4 shadow">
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

                <!-- Upload Foto Wajah (Wajib untuk Biometrik) -->
                <div class="mb-3 p-3 bg-light rounded-3 border">
                    <label for="foto" class="form-label fw-bold text-dark d-flex justify-content-between align-items-center mb-1">
                        <span><i class="bi bi-camera-fill text-primary me-1"></i> Foto Wajah Biometrik <span class="text-danger">*</span></span>
                        <span class="badge bg-danger rounded-pill">Wajib Diunggah</span>
                    </label>
                    <small class="text-muted d-block mb-2" style="font-size: 0.75rem;">
                        Unggah foto wajah asli tampak depan yang jelas &amp; terang. Foto ini menjadi master biometrik saat Anda melakukan presensi absensi.
                    </small>
                    <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/jpg,image/webp" required onchange="previewUploadFoto(this)">
                    
                    <!-- Preview Foto yang Dipilih -->
                    <div id="boxPreviewFoto" class="mt-3 text-center" style="display: none;">
                        <div class="position-relative d-inline-block">
                            <img id="imgPreviewFoto" src="#" alt="Preview Foto Profil" class="rounded-circle border border-2 border-primary shadow-sm" style="width: 84px; height: 84px; object-fit: cover;">
                            <span class="position-absolute bottom-0 end-0 badge bg-success rounded-circle p-1" title="Foto Siap">
                                <i class="bi bi-check-lg"></i>
                            </span>
                        </div>
                        <div class="small text-success fw-semibold mt-1"><i class="bi bi-check-circle-fill me-1"></i> Foto wajah terpasang &amp; siap diverifikasi</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" minlength="6" required>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="agree_terms" name="agree_terms" required>
                    <label class="form-check-label text-muted" for="agree_terms" style="font-size: 0.78rem; line-height: 1.4;">
                        Saya menyatakan data di atas asli & benar, serta menyetujui <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalSyaratKetentuan" class="text-primary fw-bold text-decoration-underline">Syarat & Ketentuan Tegas</a> dan <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalKebijakanPrivasi" class="text-primary fw-bold text-decoration-underline">Kebijakan Privasi</a>.
                    </label>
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

<script>
    // Preview Foto Sebelum Diupload
    function previewUploadFoto(input) {
        const box = document.getElementById('boxPreviewFoto');
        const img = document.getElementById('imgPreviewFoto');
        if (input.files && input.files[0]) {
            const file = input.files[0];
            if (file.size > 5 * 1024 * 1024) {
                alert('Ukuran foto terlalu besar! Maksimal ukuran file foto adalah 5 MB.');
                input.value = '';
                box.style.display = 'none';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                img.src = e.target.result;
                box.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            box.style.display = 'none';
        }
    }
</script>
</body>
</html>
