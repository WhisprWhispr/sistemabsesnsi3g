<?php
require_once __DIR__ . '/../auth/cek_login.php';
check_auth(['karyawan', 'admin']);

$user_id = $_SESSION['user_id'];

// Ambil data user lengkap dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'Data pengguna tidak ditemukan.');
    header('Location: ' . base_url('auth/logout.php'));
    exit;
}

$foto_user = !empty($user['foto']) && $user['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $user['foto']) 
    ? base_url('uploads/profile/' . $user['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) . '&background=2563eb&color=fff&size=200&bold=true';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Sistem Absensi</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body>

<div class="app-layout">
    <!-- Sidebar -->
    <?php 
    if ($_SESSION['role'] === 'admin') {
        include __DIR__ . '/../components/sidebar_admin.php';
    } else {
        include __DIR__ . '/../components/sidebar_user.php';
    }
    ?>

    <div class="app-main">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/../components/navbar.php'; ?>

        <div class="content-body">
            
            <?php include __DIR__ . '/../components/alert.php'; ?>

            <!-- Header Title -->
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-person-badge text-primary me-2"></i> Profil Pengguna</h4>
                    <p class="text-muted mb-0">Informasi akun dan data diri Anda</p>
                </div>
                <div>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="<?= base_url('user/edit_profile.php'); ?>" class="btn btn-primary fw-semibold shadow-sm">
                            <i class="bi bi-pencil-square me-1"></i> Edit Profil
                        </a>
                    <?php else: ?>
                        <span class="badge bg-white text-secondary border px-3 py-2 shadow-sm rounded-pill d-inline-block">
                            <i class="bi bi-shield-lock-fill text-warning me-1"></i> Data Terkunci (Khusus Admin)
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">
                <!-- Foto & Identitas Singkat -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 text-center p-4">
                        <div class="mb-3 position-relative d-inline-block mx-auto">
                            <img src="<?= $foto_user; ?>" alt="<?= htmlspecialchars($user['nama']); ?>" class="rounded-circle shadow border border-3 border-primary" style="width: 130px; height: 130px; object-fit: cover;">
                        </div>
                        <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($user['nama']); ?></h5>
                        <p class="text-muted small mb-2">@<?= htmlspecialchars($user['username']); ?></p>
                        <div>
                            <span class="badge bg-primary text-uppercase px-3 py-1 rounded-pill"><?= $user['role']; ?></span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">Status: <?= $user['status']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Detail Informasi Akun -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h6 class="fw-bold text-dark border-bottom pb-3 mb-3"><i class="bi bi-info-circle text-primary me-2"></i> Rincian Informasi</h6>
                        
                        <div class="row mb-3">
                            <div class="col-sm-4 text-muted fw-semibold">Nama Lengkap</div>
                            <div class="col-sm-8 text-dark fw-bold"><?= htmlspecialchars($user['nama']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4 text-muted fw-semibold">Username</div>
                            <div class="col-sm-8 text-dark font-monospace"><?= htmlspecialchars($user['username']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4 text-muted fw-semibold">Alamat Email</div>
                            <div class="col-sm-8 text-dark"><?= htmlspecialchars($user['email']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4 text-muted fw-semibold">Peran Pengguna (Role)</div>
                            <div class="col-sm-8 text-capitalize text-dark fw-semibold"><?= htmlspecialchars($user['role']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4 text-muted fw-semibold">Status Akun</div>
                            <div class="col-sm-8">
                                <span class="badge bg-success text-capitalize"><?= htmlspecialchars($user['status']); ?></span>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4 text-muted fw-semibold">Terdaftar Sejak</div>
                            <div class="col-sm-8 text-dark"><?= date('d F Y, H:i', strtotime($user['created_at'])); ?> WIB</div>
                        </div>

                        <?php if ($_SESSION['role'] === 'karyawan'): ?>
                            <div class="alert alert-light border rounded-3 p-3 mt-4 mb-0 d-flex align-items-center gap-3">
                                <i class="bi bi-shield-lock-fill fs-3 text-warning"></i>
                                <div class="small text-muted">
                                    <strong class="text-dark d-block">Kebijakan Integritas Biometrik:</strong>
                                    Foto profil digunakan sebagai master kecocokan wajah pada saat presensi. Demi mencegah kecurangan, perubahan foto profil dan data identitas hanya dapat dilakukan oleh <strong>Administrator</strong>.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

<!-- Footer Component -->
<?php include __DIR__ . '/../components/footer.php'; ?>
