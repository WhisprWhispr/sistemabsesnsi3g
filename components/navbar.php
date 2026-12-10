<?php
// Komponen Top Navbar
$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'] ?? 'karyawan';
$foto_user = !empty($_SESSION['foto']) && $_SESSION['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $_SESSION['foto']) 
    ? base_url('uploads/profile/' . $_SESSION['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($nama_user) . '&background=2563eb&color=fff&bold=true';
?>
<header class="app-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light d-lg-none shadow-sm" id="sidebarToggle" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="d-none d-sm-inline-block fw-semibold text-secondary">
            <i class="bi bi-calendar3 me-1 text-primary"></i> <?= date('l, d F Y'); ?>
        </span>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Jam Digital Realtime -->
        <div class="bg-light px-3 py-1 rounded-pill border d-flex align-items-center gap-2 text-dark font-monospace fw-bold" id="liveClockWrapper">
            <i class="bi bi-clock-history text-primary"></i>
            <span id="liveClock"><?= date('H:i:s'); ?> WIB</span>
        </div>

        <!-- User Dropdown Profile -->
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle gap-2" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_user; ?>" alt="<?= htmlspecialchars($nama_user); ?>" width="36" height="36" class="rounded-circle border">
                <div class="d-none d-md-block text-start">
                    <div class="fw-bold text-dark lh-1" style="font-size: 0.88rem;"><?= htmlspecialchars($nama_user); ?></div>
                    <small class="text-muted text-capitalize" style="font-size: 0.75rem;"><?= $role_user; ?></small>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="dropdownUser">
                <?php if ($role_user === 'karyawan'): ?>
                    <li><a class="dropdown-item" href="<?= base_url('user/profile.php'); ?>"><i class="bi bi-person me-2"></i> Profil Saya</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= base_url('auth/logout.php'); ?>"><i class="bi bi-box-arrow-right me-2"></i> Keluar</a></li>
            </ul>
        </div>
    </div>
</header>
