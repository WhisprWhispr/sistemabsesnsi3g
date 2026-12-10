<?php
require_once __DIR__ . '/../config/koneksi.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = clean_input($_POST['identifier'] ?? '');
    $nik        = clean_input($_POST['nik'] ?? '');
    $new_pass   = $_POST['new_password'] ?? '';
    $conf_pass  = $_POST['confirm_password'] ?? '';

    if (empty($identifier) || empty($nik) || empty($new_pass) || empty($conf_pass)) {
        $error_msg = 'Semua kolom wajib diisi untuk verifikasi identitas.';
    } elseif (strlen($new_pass) < 6) {
        $error_msg = 'Kata sandi baru minimal 6 karakter.';
    } elseif ($new_pass !== $conf_pass) {
        $error_msg = 'Konfirmasi kata sandi baru tidak cocok.';
    } else {
        try {
            // Cari karyawan berdasarkan NIK dan Username / Email
            $stmt = $pdo->prepare("SELECT id, nama, username, email, no_wa FROM users WHERE nik = ? AND (username = ? OR email = ?)");
            $stmt->execute([$nik, $identifier, $identifier]);
            $user = $stmt->fetch();

            if ($user) {
                $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $up->execute([$new_hash, $user['id']]);

                catat_log('Reset Password', 'Autentikasi', "User {$user['nama']} (@{$user['username']}) berhasil mereset kata sandi mandiri.", $user['id'], $user['nama']);

                set_flash('success', '<strong>Kata Sandi Berhasil Diperbarui!</strong> Silakan login menggunakan kata sandi baru Anda.');
                header('Location: ' . base_url('auth/login.php'));
                exit;
            } else {
                $error_msg = 'Kombinasi NIK dan Username/Email tidak ditemukan. Pastikan data identitas Anda sesuai saat mendaftar.';
            }
        } catch (PDOException $e) {
            $error_msg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - Sistem Absensi Karyawan</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.1'); ?>">
</head>
<body>

<div class="auth-wrapper d-flex flex-column align-items-center justify-content-center">
    <div class="auth-card shadow-lg">
        <div class="auth-header">
            <div class="mb-2">
                <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo Absensi" width="60" height="60" class="rounded-4 shadow">
            </div>
            <h4 class="fw-bold mb-1">Reset Kata Sandi</h4>
            <p class="mb-0 text-white-50 small">Verifikasi identitas NIK untuk mengatur ulang sandi akun</p>
        </div>

        <div class="auth-body">
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 small" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= $error_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Username atau Alamat Email <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="identifier" placeholder="Username / email Anda" required value="<?= htmlspecialchars($_POST['identifier'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">NIK / ID Karyawan Terdaftar <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-card-heading text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="nik" placeholder="Contoh: 12710202930001" required value="<?= htmlspecialchars($_POST['nik'] ?? ''); ?>">
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">Digunakan sebagai bukti verifikasi pemilik akun asli.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Kata Sandi Baru <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-muted"></i></span>
                        <input type="password" class="form-control border-start-0 ps-0" name="new_password" placeholder="Minimal 6 karakter" minlength="6" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-muted">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-shield-check text-muted"></i></span>
                        <input type="password" class="form-control border-start-0 ps-0" name="confirm_password" placeholder="Ulangi kata sandi baru" minlength="6" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm rounded-3">
                    <i class="bi bi-arrow-repeat me-1"></i> Simpan Kata Sandi Baru
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <p class="small text-muted mb-2">Ingat kata sandi Anda? <a href="<?= base_url('auth/login.php'); ?>" class="text-primary fw-semibold text-decoration-none">Kembali ke Login</a></p>
                <div class="d-flex justify-content-center">
                    <a href="https://wa.me/6281234567890?text=Halo%20Admin%20Absensi,%20saya%20membutuhkan%20bantuan%20reset%20kata%20sandi%20akun%20karyawan%20saya." target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none p-2 rounded-pill">
                        <i class="bi bi-whatsapp me-1"></i> Butuh Bantuan? Hubungi Admin via WhatsApp
                    </a>
                </div>
            </div>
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
