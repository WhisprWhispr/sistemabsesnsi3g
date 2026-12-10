<?php
/**
 * Komponen Mobile Bottom Navigation Bar (App Bar)
 * Khusus untuk smartphone (Android & iOS) dan layar sentuh
 */
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$role_user = $_SESSION['role'] ?? 'karyawan';
?>
<!-- Mobile Bottom Navigation Bar -->
<nav class="mobile-bottom-nav d-md-none" id="mobileBottomNav" aria-label="Navigasi Bawah">
    <?php if ($role_user === 'karyawan'): ?>
        <!-- Menu Karyawan -->
        <a href="<?= base_url('user/dashboard.php'); ?>" class="nav-item <?= ($current_page === 'dashboard.php' && $current_dir === 'user') ? 'active' : ''; ?>">
            <i class="bi bi-house-door-fill"></i>
            <span>Beranda</span>
        </a>

        <a href="<?= base_url('user/izin/index.php'); ?>" class="nav-item <?= ($current_dir === 'izin') ? 'active' : ''; ?>">
            <i class="bi bi-file-earmark-medical-fill"></i>
            <span>Izin</span>
        </a>

        <!-- Center Highlight Button: Absen Sekarang -->
        <a href="<?= base_url('absensi/index.php'); ?>" class="nav-item nav-item-center <?= ($current_dir === 'absensi' && $current_page === 'index.php') ? 'active' : ''; ?>">
            <div class="center-btn-circle">
                <i class="bi bi-camera-fill"></i>
            </div>
            <span>Absen</span>
        </a>

        <a href="<?= base_url('absensi/riwayat/index.php'); ?>" class="nav-item <?= ($current_dir === 'riwayat') ? 'active' : ''; ?>">
            <i class="bi bi-clock-history"></i>
            <span>Riwayat</span>
        </a>

        <a href="<?= base_url('user/profile.php'); ?>" class="nav-item <?= ($current_page === 'profile.php' || $current_page === 'edit_profile.php') ? 'active' : ''; ?>">
            <i class="bi bi-person-circle"></i>
            <span>Profil</span>
        </a>

    <?php else: ?>
        <!-- Menu Admin -->
        <a href="<?= base_url('admin/dashboard.php'); ?>" class="nav-item <?= ($current_page === 'dashboard.php' && $current_dir === 'admin') ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <a href="<?= base_url('admin/users/index.php'); ?>" class="nav-item <?= ($current_dir === 'users') ? 'active' : ''; ?>">
            <i class="bi bi-people-fill"></i>
            <span>Karyawan</span>
        </a>

        <!-- Center Highlight Button: Data Absensi -->
        <a href="<?= base_url('admin/absensi/index.php'); ?>" class="nav-item nav-item-center <?= ($current_dir === 'absensi' && $current_page !== 'maps_absensi.php') ? 'active' : ''; ?>">
            <div class="center-btn-circle bg-warning text-dark">
                <i class="bi bi-calendar-check-fill"></i>
            </div>
            <span>Absensi</span>
        </a>

        <a href="<?= base_url('admin/izin/index.php'); ?>" class="nav-item <?= ($current_dir === 'izin') ? 'active' : ''; ?>">
            <i class="bi bi-file-earmark-medical-fill"></i>
            <span>Izin/Cuti</span>
        </a>

        <a href="<?= base_url('admin/rekap/index.php'); ?>" class="nav-item <?= ($current_dir === 'rekap') ? 'active' : ''; ?>">
            <i class="bi bi-printer-fill"></i>
            <span>Rekap</span>
        </a>
    <?php endif; ?>
</nav>

