<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
cek_akses(['karyawan', 'admin']);

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Ambil info detail profil & shift user
$stmt_user = $pdo->prepare("SELECT u.*, s.nama_shift, s.jam_masuk, s.jam_batas_terlambat, s.jam_pulang 
                            FROM users u 
                            LEFT JOIN shift_kerja s ON u.shift_id = s.id 
                            WHERE u.id = ?");
$stmt_user->execute([$user_id]);
$current_user = $stmt_user->fetch();

// Ambil data absensi hari ini untuk user ini
$stmt = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? AND tanggal = ?");
$stmt->execute([$user_id, $today]);
$absensi_hari_ini = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

// Parsing data absensi hari ini
$absen_pagi   = $absensi_hari_ini['pagi'] ?? null;
$absen_siang  = $absensi_hari_ini['siang'] ?? null;
$absen_pulang = $absensi_hari_ini['pulang'] ?? null;

// Ambil riwayat izin terbaru
$stmt_izin = $pdo->prepare("SELECT * FROM pengajuan_izin WHERE user_id = ? ORDER BY id DESC LIMIT 3");
$stmt_izin->execute([$user_id]);
$izin_terbaru = $stmt_izin->fetchAll();

// Ambil 5 riwayat absensi terbaru
$stmt_history = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? ORDER BY tanggal DESC, jam_absen DESC LIMIT 5");
$stmt_history->execute([$user_id]);
$riwayat_terbaru = $stmt_history->fetchAll();

// Tentukan status kehadiran hari ini secara keseluruhan
$status_hari_ini = 'Belum Absen';
$badge_status = 'secondary';
if ($absen_pagi) {
    if ($absen_pagi['status'] === 'hadir') {
        $status_hari_ini = 'HADIR (Tepat Waktu)';
        $badge_status = 'success';
    } elseif ($absen_pagi['status'] === 'terlambat') {
        $status_hari_ini = 'TERLAMBAT';
        $badge_status = 'warning';
    } else {
        $status_hari_ini = strtoupper($absen_pagi['status']);
        $badge_status = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Karyawan - Sistem Absensi UPU</title>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body class="bg-light">

<div class="app-layout">
    <?php include __DIR__ . '/../components/sidebar_user.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../components/navbar.php'; ?>

        <div class="content-wrapper p-4">
            <?php include __DIR__ . '/../components/alert.php'; ?>

            <!-- Welcome Banner Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4 text-white" style="background: linear-gradient(135deg, #1e3a8a, #2563eb);">
                <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div>
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <span class="badge bg-white text-primary fw-bold px-3 py-1 rounded-pill">DASHBOARD KARYAWAN</span>
                            <span class="badge bg-white-50 text-white px-3 py-1 rounded-pill">
                                <i class="bi bi-building me-1"></i><?= htmlspecialchars($current_user['departemen'] ?? 'Umum'); ?>
                            </span>
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill">
                                <i class="bi bi-clock-history me-1"></i><?= htmlspecialchars($current_user['nama_shift'] ?? 'Shift Reguler'); ?>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1">Selamat Datang, <?= htmlspecialchars($_SESSION['nama']); ?>! 👋</h3>
                        <p class="mb-0 text-white-50">Posisi: <strong><?= htmlspecialchars($current_user['jabatan'] ?? 'Staff'); ?></strong> • Lokasi: Universitas Potensi Utama Medan</p>
                    </div>
                    <div class="text-md-end">
                        <div class="text-white-50 small mb-1">Status Kehadiran Hari Ini:</div>
                        <span class="badge bg-<?= $badge_status; ?> fs-6 px-3 py-2 shadow-sm rounded-pill">
                            <i class="bi bi-shield-check me-1"></i> <?= $status_hari_ini; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons: Absen & Pengajuan Izin -->
            <div class="d-flex flex-wrap gap-3 mb-4">
                <a href="<?= base_url('absensi/index.php'); ?>" class="btn btn-primary btn-lg shadow px-4 py-3 fw-bold rounded-4 d-inline-flex align-items-center gap-2">
                    <i class="bi bi-camera-fill fs-4"></i>
                    <span>ABSEN SEKARANG (GPS & WEBCAM)</span>
                </a>
                <a href="<?= base_url('user/izin/index.php'); ?>" class="btn btn-warning btn-lg shadow-sm px-4 py-3 fw-bold text-dark rounded-4 d-inline-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-medical-fill fs-4"></i>
                    <span>AJUKAN IZIN / SAKIT / CUTI</span>
                </a>
            </div>

            <!-- Ringkasan Status Absensi Hari Ini -->
            <div class="row g-3 mb-4">
                <!-- Absen Pagi -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white border-top border-4 border-primary">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted fw-bold small text-uppercase">1. Absen Pagi (Masuk)</span>
                            <div class="card-stat-icon bg-primary-subtle text-primary p-2 rounded-circle">
                                <i class="bi bi-sun-fill"></i>
                            </div>
                        </div>
                        <div class="fs-4 fw-bold text-dark mb-1">
                            <?= $absen_pagi ? date('H:i', strtotime($absen_pagi['jam_absen'])) . ' WIB' : '<span class="text-muted fs-6">Belum Absen</span>'; ?>
                        </div>
                        <div>
                            <?php if ($absen_pagi): ?>
                                <span class="badge <?= $absen_pagi['status'] === 'hadir' ? 'bg-success' : 'bg-warning text-dark'; ?> px-3 py-1 rounded-pill text-capitalize">
                                    <i class="bi bi-check-circle me-1"></i> <?= $absen_pagi['status']; ?> (<?= strtoupper($absen_pagi['jenis_kerja']); ?>)
                                </span>
                            <?php else: ?>
                                <small class="text-muted"><i class="bi bi-dash-circle me-1"></i> Belum tercatat</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Absen Siang -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white border-top border-4 border-warning">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted fw-bold small text-uppercase">2. Absen Siang (Monitoring)</span>
                            <div class="card-stat-icon bg-warning-subtle text-warning p-2 rounded-circle">
                                <i class="bi bi-brightness-high-fill"></i>
                            </div>
                        </div>
                        <div class="fs-4 fw-bold text-dark mb-1">
                            <?= $absen_siang ? date('H:i', strtotime($absen_siang['jam_absen'])) . ' WIB' : '<span class="text-muted fs-6">Belum Absen</span>'; ?>
                        </div>
                        <div>
                            <?php if ($absen_siang): ?>
                                <span class="badge <?= $absen_siang['status'] === 'hadir' ? 'bg-success' : 'bg-warning text-dark'; ?> px-3 py-1 rounded-pill text-capitalize">
                                    <i class="bi bi-check-circle me-1"></i> <?= $absen_siang['status']; ?> (<?= strtoupper($absen_siang['jenis_kerja']); ?>)
                                </span>
                            <?php else: ?>
                                <small class="text-muted"><i class="bi bi-dash-circle me-1"></i> Belum tercatat</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Absen Pulang -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white border-top border-4 border-success">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted fw-bold small text-uppercase">3. Absen Pulang</span>
                            <div class="card-stat-icon bg-success-subtle text-success p-2 rounded-circle">
                                <i class="bi bi-moon-stars-fill"></i>
                            </div>
                        </div>
                        <div class="fs-4 fw-bold text-dark mb-1">
                            <?= $absen_pulang ? date('H:i', strtotime($absen_pulang['jam_absen'])) . ' WIB' : '<span class="text-muted fs-6">Belum Absen</span>'; ?>
                        </div>
                        <div>
                            <?php if ($absen_pulang): ?>
                                <span class="badge <?= $absen_pulang['status'] === 'hadir' ? 'bg-success' : 'bg-warning text-dark'; ?> px-3 py-1 rounded-pill text-capitalize">
                                    <i class="bi bi-check-circle me-1"></i> <?= $absen_pulang['status']; ?> (<?= strtoupper($absen_pulang['jenis_kerja']); ?>)
                                </span>
                            <?php else: ?>
                                <small class="text-muted"><i class="bi bi-dash-circle me-1"></i> Belum tercatat</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Singkat & Izin Terakhir -->
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                        <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history me-2 text-primary"></i> 5 Riwayat Absensi Terakhir</h6>
                            <a href="<?= base_url('absensi/riwayat/index.php'); ?>" class="btn btn-sm btn-outline-primary rounded-pill">Lihat Semua</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light text-muted small">
                                        <tr>
                                            <th class="ps-3">Tanggal</th>
                                            <th>Sesi</th>
                                            <th>Tipe Kerja</th>
                                            <th>Waktu Server</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($riwayat_terbaru)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat absensi tercatat.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($riwayat_terbaru as $row): ?>
                                                <tr>
                                                    <td class="fw-semibold ps-3"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                                    <td><span class="text-capitalize badge bg-light text-dark border"><?= $row['jenis_absensi']; ?></span></td>
                                                    <td><span class="text-uppercase small fw-bold"><?= str_replace('_', ' ', $row['jenis_kerja']); ?></span></td>
                                                    <td class="font-monospace fw-bold"><?= date('H:i', strtotime($row['jam_absen'])); ?> WIB</td>
                                                    <td>
                                                        <span class="badge <?= $row['status'] === 'hadir' ? 'bg-success' : 'bg-warning text-dark'; ?> text-capitalize px-3 py-1 rounded-pill">
                                                            <?= $row['status']; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden h-100">
                        <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-file-earmark-medical me-2 text-warning"></i> Pengajuan Izin Saya</h6>
                            <a href="<?= base_url('user/izin/index.php'); ?>" class="btn btn-sm btn-outline-warning text-dark rounded-pill">Kelola</a>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($izin_terbaru)): ?>
                                <div class="text-center py-4 text-muted small">
                                    <i class="bi bi-journal-check fs-2 d-block mb-1 text-secondary"></i>
                                    Belum ada pengajuan izin.
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($izin_terbaru as $iz): ?>
                                        <div class="list-group-item px-0 py-2 border-0 border-bottom">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-light text-dark border text-capitalize"><?= $iz['jenis']; ?></span>
                                                <?php if ($iz['status'] === 'disetujui'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Disetujui</span>
                                                <?php elseif ($iz['status'] === 'ditolak'): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">Pending</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small fw-semibold text-dark"><?= date('d M', strtotime($iz['tanggal_mulai'])); ?> - <?= date('d M Y', strtotime($iz['tanggal_selesai'])); ?></div>
                                            <small class="text-muted text-truncate d-block"><?= htmlspecialchars($iz['keterangan']); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php include __DIR__ . '/../components/footer.php'; ?>

