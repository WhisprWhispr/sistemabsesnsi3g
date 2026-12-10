<?php
// Komponen Top Navbar
$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'] ?? 'karyawan';
$foto_user = !empty($_SESSION['foto']) && $_SESSION['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $_SESSION['foto']) 
    ? base_url('uploads/profile/' . $_SESSION['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($nama_user) . '&background=2563eb&color=fff&bold=true';

// Ambil notifikasi sistem
$notif_items = [];
$notif_count = 0;

if (isset($pdo) && !empty($_SESSION['user_id'])) {
    if ($role_user === 'karyawan') {
        // Notifikasi untuk karyawan: status pengajuan izin/cuti yang sudah direspons oleh admin
        $stmt_n = $pdo->prepare("
            SELECT id, jenis, status, tanggal_mulai, tanggal_selesai, catatan_admin, updated_at 
            FROM pengajuan_izin 
            WHERE user_id = ? AND status IN ('disetujui', 'ditolak') 
            ORDER BY updated_at DESC LIMIT 5
        ");
        $stmt_n->execute([$_SESSION['user_id']]);
        $notif_items = $stmt_n->fetchAll();
        $notif_count = count($notif_items);
    } else {
        // Notifikasi untuk admin: pengajuan izin pending yang butuh review
        $stmt_n_adm = $pdo->query("
            SELECT pi.id, pi.jenis, pi.tanggal_mulai, pi.tanggal_selesai, pi.created_at, u.nama 
            FROM pengajuan_izin pi 
            JOIN users u ON pi.user_id = u.id 
            WHERE pi.status = 'pending' 
            ORDER BY pi.created_at DESC LIMIT 5
        ");
        $notif_items = $stmt_n_adm->fetchAll();
        $notif_count = count($notif_items);
    }
}
?>
<header class="app-navbar">
    <div class="d-flex align-items-center gap-2 gap-sm-3" style="min-width: 0;">
        <button class="btn btn-light d-lg-none shadow-sm p-2 flex-shrink-0" id="sidebarToggle" type="button" aria-label="Buka Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <!-- Mobile Brand Identity -->
        <a href="<?= $role_user === 'admin' ? base_url('admin/dashboard.php') : base_url('user/dashboard.php'); ?>" class="d-flex align-items-center gap-2 d-lg-none text-decoration-none" style="min-width: 0;">
            <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo" width="28" height="28" class="rounded-3 shadow-sm flex-shrink-0">
            <span class="fw-bold text-dark lh-1 text-truncate" style="font-size: 0.92rem;">Sistem Absensi</span>
        </a>
        <div class="d-none d-md-flex align-items-center gap-2">
            <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill fw-semibold" style="font-size: 0.82rem;">
                <i class="bi bi-calendar-event me-1 text-primary"></i> <?= date('l, d F Y'); ?>
            </span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
        <!-- Jam Digital Realtime (Tampil di Tablet & Laptop/Desktop) -->
        <div class="bg-light px-3 py-2 rounded-pill border d-none d-md-flex align-items-center gap-2 text-dark font-monospace fw-bold" id="liveClockWrapper" style="font-size: 0.82rem;">
            <i class="bi bi-clock-history text-primary"></i>
            <span id="liveClock"><?= date('H:i:s'); ?> WIB</span>
        </div>

        <!-- Lonceng Notifikasi Interaktif -->
        <div class="dropdown">
            <button class="btn btn-light rounded-circle position-relative p-2 border shadow-sm" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Pemberitahuan">
                <i class="bi bi-bell-fill text-secondary fs-6"></i>
                <?php if ($notif_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                        <?= $notif_count; ?>
                    </span>
                <?php endif; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2 mt-2" aria-labelledby="notifDropdown" style="width: 320px; max-width: calc(100vw - 30px); right: 0;">
                <li class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between">
                    <strong class="text-dark small"><i class="bi bi-bell me-1 text-primary"></i> Notifikasi</strong>
                    <span class="badge bg-primary-subtle text-primary rounded-pill small"><?= $notif_count; ?> Baru</span>
                </li>
                <?php if (empty($notif_items)): ?>
                    <li class="text-center py-4 text-muted small">
                        <i class="bi bi-bell-slash fs-3 d-block mb-1 text-secondary opacity-50"></i>
                        Tidak ada pemberitahuan baru.
                    </li>
                <?php else: ?>
                    <div style="max-height: 280px; overflow-y: auto;">
                        <?php foreach ($notif_items as $ntf): ?>
                            <?php if ($role_user === 'karyawan'): ?>
                                <li class="border-bottom py-2 px-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi <?= $ntf['status'] === 'disetujui' ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger'; ?> fs-5 mt-1"></i>
                                        <div>
                                            <div class="small fw-bold text-dark">
                                                Permohonan <?= ucfirst($ntf['jenis']); ?> <?= strtoupper($ntf['status']); ?>!
                                            </div>
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                Periode: <?= date('d/m', strtotime($ntf['tanggal_mulai'])); ?> - <?= date('d/m/Y', strtotime($ntf['tanggal_selesai'])); ?>
                                                <?= !empty($ntf['catatan_admin']) ? "<br><em>Admin: " . htmlspecialchars($ntf['catatan_admin']) . "</em>" : ""; ?>
                                            </small>
                                            <small class="text-secondary" style="font-size: 0.68rem;"><?= date('d M H:i', strtotime($ntf['updated_at'])); ?> WIB</small>
                                        </div>
                                    </div>
                                </li>
                            <?php else: ?>
                                <li class="border-bottom py-2 px-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-file-earmark-medical-fill text-primary fs-5 mt-1"></i>
                                        <div>
                                            <div class="small fw-bold text-dark">
                                                Pengajuan <?= ucfirst($ntf['jenis']); ?> Baru Masuk
                                            </div>
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                Dari: <strong><?= htmlspecialchars($ntf['nama']); ?></strong> (<?= date('d/m', strtotime($ntf['tanggal_mulai'])); ?> - <?= date('d/m/Y', strtotime($ntf['tanggal_selesai'])); ?>)
                                            </small>
                                            <small class="text-secondary" style="font-size: 0.68rem;"><?= date('d M H:i', strtotime($ntf['created_at'])); ?> WIB</small>
                                        </div>
                                    </div>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <li class="pt-2 text-center">
                        <a href="<?= $role_user === 'karyawan' ? base_url('user/izin/index.php') : base_url('admin/izin/index.php'); ?>" class="btn btn-sm btn-link text-decoration-none fw-semibold p-0" style="font-size: 0.8rem;">
                            Lihat Semua Riwayat &raquo;
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- User Dropdown Profile -->
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle gap-2" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $foto_user; ?>" alt="<?= htmlspecialchars($nama_user); ?>" width="36" height="36" class="rounded-circle border flex-shrink-0" style="object-fit:cover;">
                <div class="d-none d-lg-block text-start" style="max-width: 140px;">
                    <div class="fw-bold text-dark lh-1 text-truncate" style="font-size: 0.88rem;"><?= htmlspecialchars($nama_user); ?></div>
                    <small class="text-muted text-capitalize" style="font-size: 0.75rem;"><?= $role_user; ?></small>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 mt-2" aria-labelledby="dropdownUser">
                <li class="px-3 py-2 border-bottom d-lg-none">
                    <div class="fw-bold text-dark text-truncate"><?= htmlspecialchars($nama_user); ?></div>
                    <span class="badge bg-primary-subtle text-primary text-capitalize small"><?= $role_user; ?></span>
                </li>
                <?php if ($role_user === 'admin'): ?>
                    <li><a class="dropdown-item py-2" href="<?= base_url('admin/pengaturan/jam_absensi.php'); ?>"><i class="bi bi-clock-history me-2 text-primary"></i> Pengaturan Jam</a></li>
                    <li><a class="dropdown-item py-2" href="<?= base_url('admin/pengaturan/lokasi_kantor.php'); ?>"><i class="bi bi-geo-alt me-2 text-primary"></i> Lokasi Kantor</a></li>
                <?php else: ?>
                    <li><a class="dropdown-item py-2" href="<?= base_url('user/profile.php'); ?>"><i class="bi bi-person me-2 text-primary"></i> Profil Saya</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider my-1"></li>
                <li><a class="dropdown-item py-2 text-danger" href="<?= base_url('auth/logout.php'); ?>"><i class="bi bi-box-arrow-right me-2"></i> Keluar</a></li>
            </ul>
        </div>
    </div>
</header>
