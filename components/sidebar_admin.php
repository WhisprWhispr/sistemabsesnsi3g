<?php
// Komponen Sidebar untuk Admin
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$nama_user = $_SESSION['nama'] ?? 'Administrator';
$foto_user = !empty($_SESSION['foto']) && $_SESSION['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $_SESSION['foto']) 
    ? base_url('uploads/profile/' . $_SESSION['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($nama_user) . '&background=1e3a8a&color=fff&bold=true';

// Pending Izin Count & Pending Users Count
$pending_izin_count = 0;
$pending_user_count = 0;
try {
    if (isset($pdo)) {
        $pending_izin_count = (int)$pdo->query("SELECT COUNT(*) FROM pengajuan_izin WHERE status = 'pending'")->fetchColumn();
        $pending_user_count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    }
} catch (Exception $e) {}
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand Header -->
    <div class="sidebar-brand d-flex align-items-center justify-content-between">
        <a href="<?= base_url('admin/dashboard.php'); ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none">
            <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo" width="32" height="32" class="rounded-3 shadow-sm flex-shrink-0">
            <span class="fw-bold tracking-wide">PANEL ADMIN</span>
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
        <li class="sidebar-header">UTAMA</li>
        <li>
            <a href="<?= base_url('admin/dashboard.php'); ?>" class="<?= ($current_page === 'dashboard.php' && $current_dir === 'admin') ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="sidebar-header">MANAJEMEN DATA</li>
        <li>
            <a href="<?= base_url('admin/users/index.php'); ?>" class="<?= ($current_dir === 'users') ? 'active' : ''; ?>">
                <i class="bi bi-people-fill"></i>
                <span>Data Karyawan</span>
                <?php if ($pending_user_count > 0): ?>
                    <span class="badge bg-danger rounded-pill ms-auto" title="<?= $pending_user_count; ?> Akun Menunggu Persetujuan"><?= $pending_user_count; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/absensi/index.php'); ?>" class="<?= ($current_dir === 'absensi' && $current_page !== 'maps_absensi.php') ? 'active' : ''; ?>">
                <i class="bi bi-calendar-check-fill"></i>
                <span>Data Absensi</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/izin/index.php'); ?>" class="<?= ($current_dir === 'izin') ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-medical-fill text-warning"></i>
                <span>Persetujuan Izin & Cuti</span>
                <?php if ($pending_izin_count > 0): ?>
                    <span class="badge bg-warning text-dark rounded-pill ms-auto"><?= $pending_izin_count; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/maps/maps_absensi.php'); ?>" class="<?= ($current_page === 'maps_absensi.php') ? 'active' : ''; ?>">
                <i class="bi bi-geo-alt-fill text-danger"></i>
                <span>Peta Titik Absensi</span>
            </a>
        </li>

        <li class="sidebar-header">LAPORAN & REKAP</li>
        <li>
            <a href="<?= base_url('admin/rekap/index.php'); ?>" class="<?= ($current_page === 'index.php' && $current_dir === 'rekap') ? 'active' : ''; ?>">
                <i class="bi bi-printer-fill text-primary"></i>
                <span>Rekap & Cetak Laporan</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/rekap/harian.php'); ?>" class="<?= ($current_page === 'harian.php') ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-text"></i>
                <span>Rekap Harian</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/rekap/mingguan.php'); ?>" class="<?= ($current_page === 'mingguan.php') ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Rekap Mingguan</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/rekap/bulanan.php'); ?>" class="<?= ($current_page === 'bulanan.php') ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Rekap Bulanan</span>
            </a>
        </li>

        <li class="sidebar-header">PENGATURAN</li>
        <li>
            <a href="<?= base_url('admin/pengaturan/shift.php'); ?>" class="<?= ($current_page === 'shift.php') ? 'active' : ''; ?>">
                <i class="bi bi-clock-history text-info"></i>
                <span>Master Shift Kerja</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/pengaturan/jam_absensi.php'); ?>" class="<?= ($current_page === 'jam_absensi.php') ? 'active' : ''; ?>">
                <i class="bi bi-clock-fill text-warning"></i>
                <span>Jam Absensi</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/pengaturan/lokasi_kantor.php'); ?>" class="<?= ($current_page === 'lokasi_kantor.php') ? 'active' : ''; ?>">
                <i class="bi bi-building-fill text-info"></i>
                <span>Lokasi & Radius</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('admin/audit_log/index.php'); ?>" class="<?= ($current_dir === 'audit_log') ? 'active' : ''; ?>">
                <i class="bi bi-shield-shaded text-primary"></i>
                <span>Audit Log Keamanan</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('auth/logout.php'); ?>" class="text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar</span>
            </a>
        </li>
    </ul>

    <!-- Admin Mini Profile at bottom -->
    <div class="sidebar-user">
        <img src="<?= $foto_user; ?>" alt="<?= htmlspecialchars($nama_user); ?>" class="sidebar-user-avatar">
        <div class="overflow-hidden">
            <div class="text-white text-truncate fw-bold" style="font-size: 0.88rem;"><?= htmlspecialchars($nama_user); ?></div>
            <small class="text-warning d-block text-truncate">Administrator</small>
        </div>
    </div>
</aside>
