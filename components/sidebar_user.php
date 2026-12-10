<?php
// Komponen Sidebar untuk Karyawan/User
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$nama_user = $_SESSION['nama'] ?? 'Karyawan';
$foto_user = !empty($_SESSION['foto']) && $_SESSION['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $_SESSION['foto']) 
    ? base_url('uploads/profile/' . $_SESSION['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($nama_user) . '&background=2563eb&color=fff&bold=true';
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand Header -->
    <div class="sidebar-brand d-flex align-items-center justify-content-between">
        <a href="<?= base_url('user/dashboard.php'); ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none">
            <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo" width="32" height="32" class="rounded-3 shadow-sm flex-shrink-0">
            <span class="fw-bold tracking-wide">SISTEM ABSENSI</span>
        </a>
        <button class="btn btn-sm btn-link text-white-50 d-lg-none p-1 text-decoration-none ms-auto" id="sidebarCloseBtn" type="button" aria-label="Tutup Menu">
            <i class="bi bi-x-lg fs-5"></i>
        </button>
    </div>

    <!-- Info Jam & Tanggal Mobile Drawer -->
    <div class="px-3 py-2 mx-3 my-2 bg-dark bg-opacity-25 rounded-3 border border-light border-opacity-10 d-lg-none text-white-50 small">
        <div class="d-flex align-items-center justify-content-between">
            <span><i class="bi bi-calendar3 me-1 text-info"></i> <?= date('d M Y'); ?></span>
            <span class="font-monospace text-white fw-bold"><i class="bi bi-clock-history me-1 text-warning"></i> <?= date('H:i:s'); ?> WIB</span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <ul class="sidebar-menu">
        <li class="sidebar-header">MENU UTAMA</li>
        <li>
            <a href="<?= base_url('user/dashboard.php'); ?>" class="<?= ($current_page === 'dashboard.php' && $current_dir === 'user') ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('absensi/index.php'); ?>" class="<?= ($current_dir === 'absensi' && $current_page === 'index.php') ? 'active' : ''; ?>">
                <i class="bi bi-camera-fill text-warning"></i>
                <span>Absensi Masuk/Pulang</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('user/izin/index.php'); ?>" class="<?= ($current_dir === 'izin') ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-medical-fill text-success"></i>
                <span>Pengajuan Izin & Cuti</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('absensi/riwayat/index.php'); ?>" class="<?= ($current_dir === 'riwayat') ? 'active' : ''; ?>">
                <i class="bi bi-clock-history text-info"></i>
                <span>Riwayat Absensi</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('absensi/maps/lokasi_user.php'); ?>" class="<?= ($current_page === 'lokasi_user.php') ? 'active' : ''; ?>">
                <i class="bi bi-geo-alt-fill text-danger"></i>
                <span>Peta & Radius Kampus</span>
            </a>
        </li>

        <li class="sidebar-header">AKUN</li>
        <li>
            <a href="<?= base_url('user/profile.php'); ?>" class="<?= ($current_page === 'profile.php' || $current_page === 'edit_profile.php') ? 'active' : ''; ?>">
                <i class="bi bi-person-circle"></i>
                <span>Profil Saya</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('auth/logout.php'); ?>" class="text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar</span>
            </a>
        </li>
    </ul>

    <!-- User Mini Profile at bottom -->
    <div class="sidebar-user">
        <img src="<?= $foto_user; ?>" alt="<?= htmlspecialchars($nama_user); ?>" class="sidebar-user-avatar">
        <div class="overflow-hidden">
            <div class="text-white text-truncate fw-bold" style="font-size: 0.88rem;"><?= htmlspecialchars($nama_user); ?></div>
            <small class="text-muted d-block text-truncate">Karyawan</small>
        </div>
    </div>
</aside>
