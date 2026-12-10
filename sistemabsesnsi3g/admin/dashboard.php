<?php
require_once __DIR__ . '/../auth/cek_login.php';
check_auth('admin');

$today = date('Y-m-d');

// 1. Total Karyawan Aktif & Pending
$stmt_karyawan = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'karyawan' AND status = 'aktif'");
$total_karyawan = (int) $stmt_karyawan->fetch()['total'];

$stmt_pending = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'pending'");
$total_pending_users = (int) $stmt_pending->fetch()['total'];

$stmt_pending_izin = $pdo->query("SELECT COUNT(*) as total FROM pengajuan_izin WHERE status = 'pending'");
$total_pending_izin = (int) $stmt_pending_izin->fetch()['total'];

// 2. Statistik Hari Ini
$stmt_stat = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT CASE WHEN status = 'hadir' THEN user_id END) as total_hadir,
        COUNT(DISTINCT CASE WHEN status = 'terlambat' THEN user_id END) as total_terlambat,
        COUNT(DISTINCT CASE WHEN jenis_kerja = 'wfh' THEN user_id END) as total_wfh,
        COUNT(DISTINCT CASE WHEN jenis_kerja = 'dinas_luar' THEN user_id END) as total_dinas,
        COUNT(DISTINCT user_id) as total_absen
    FROM absensi 
    WHERE tanggal = ?
");
$stmt_stat->execute([$today]);
$stat = $stmt_stat->fetch();

$total_hadir     = (int) ($stat['total_hadir'] ?? 0);
$total_terlambat = (int) ($stat['total_terlambat'] ?? 0);
$total_wfh       = (int) ($stat['total_wfh'] ?? 0);
$total_dinas     = (int) ($stat['total_dinas'] ?? 0);
$total_absen     = (int) ($stat['total_absen'] ?? 0);
$total_tidak_hadir = max(0, $total_karyawan - $total_absen);

// 3. Data Tren 7 Hari Terakhir untuk Chart.js
$trend_labels = [];
$trend_hadir = [];
$trend_terlambat = [];
$trend_tidak_hadir = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl_loop = date('Y-m-d', strtotime("-{$i} days"));
    $trend_labels[] = date('d M', strtotime($tgl_loop));

    $st_loop = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT CASE WHEN status = 'hadir' THEN user_id END) as h,
            COUNT(DISTINCT CASE WHEN status = 'terlambat' THEN user_id END) as t,
            COUNT(DISTINCT user_id) as total
        FROM absensi 
        WHERE tanggal = ?
    ");
    $st_loop->execute([$tgl_loop]);
    $res_loop = $st_loop->fetch();

    $h = (int)($res_loop['h'] ?? 0);
    $t = (int)($res_loop['t'] ?? 0);
    $tot = (int)($res_loop['total'] ?? 0);
    $th = max(0, $total_karyawan - $tot);

    $trend_hadir[] = $h;
    $trend_terlambat[] = $t;
    $trend_tidak_hadir[] = $th;
}

// 4. 10 Aktivitas Absensi Terbaru Hari Ini
$stmt_recent = $pdo->prepare("
    SELECT a.*, u.nama, u.foto 
    FROM absensi a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.tanggal = ? 
    ORDER BY a.created_at DESC 
    LIMIT 10
");
$stmt_recent->execute([$today]);
$recent_absensi = $stmt_recent->fetchAll();

// 5. 5 Log Audit Keamanan Terbaru
$recent_logs = $pdo->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Absensi</title>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
    
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="<?= base_url('assets/js/dashboard.js'); ?>"></script>
</head>
<body>

<div class="app-layout">
    <!-- Sidebar Admin -->
    <?php include __DIR__ . '/../components/sidebar_admin.php'; ?>

    <div class="app-main">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/../components/navbar.php'; ?>

        <div class="content-body">
            
            <?php include __DIR__ . '/../components/alert.php'; ?>

            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark">Dashboard Administrator</h4>
                    <p class="text-muted mb-0">Ringkasan statistik kehadiran karyawan hari ini (<?= date('d F Y'); ?>)</p>
                </div>
                <div>
                    <span class="badge bg-primary fs-6 px-3 py-2 rounded-3 shadow-sm font-monospace">
                        <i class="bi bi-clock-fill me-1"></i> Waktu Server: <?= date('H:i:s'); ?> WIB
                    </span>
                </div>
            </div>

            <!-- Row Alert Pending Approvals if any -->
            <?php if ($total_pending_users > 0 || $total_pending_izin > 0): ?>
                <div class="row g-3 mb-4">
                    <?php if ($total_pending_users > 0): ?>
                        <div class="col-md-6">
                            <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-0 d-flex align-items-center justify-content-between p-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-person-exclamation fs-3 text-warning"></i>
                                    <div>
                                        <div class="fw-bold text-dark">Pendaftaran Akun Menunggu Persetujuan</div>
                                        <small class="text-muted">Terdapat <strong><?= $total_pending_users; ?> calon karyawan</strong> mendaftar dan menunggu verifikasi.</small>
                                    </div>
                                </div>
                                <a href="<?= base_url('admin/users/index.php?status=pending'); ?>" class="btn btn-warning btn-sm fw-bold rounded-pill px-3 shadow-sm">Verifikasi</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($total_pending_izin > 0): ?>
                        <div class="col-md-6">
                            <div class="alert alert-info border-0 rounded-4 shadow-sm mb-0 d-flex align-items-center justify-content-between p-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-medical-fill fs-3 text-info"></i>
                                    <div>
                                        <div class="fw-bold text-dark">Pengajuan Izin & Cuti Masuk</div>
                                        <small class="text-muted">Terdapat <strong><?= $total_pending_izin; ?> pengajuan izin/cuti</strong> menunggu persetujuan.</small>
                                    </div>
                                </div>
                                <a href="<?= base_url('admin/izin/index.php?status=pending'); ?>" class="btn btn-info btn-sm fw-bold text-white rounded-pill px-3 shadow-sm">Tinjau</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-2">
                    <div class="card card-stat h-100 p-3 border-start border-4 border-primary">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold">TOTAL KARYAWAN</span>
                            <div class="card-stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></div>
                        </div>
                        <h3 class="fw-bold mb-0 text-dark"><?= $total_karyawan; ?></h3>
                        <small class="text-muted">Karyawan aktif</small>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-2">
                    <div class="card card-stat h-100 p-3 border-start border-4 border-success">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold">TEPAT WAKTU</span>
                            <div class="card-stat-icon bg-success-subtle text-success"><i class="bi bi-check-circle-fill"></i></div>
                        </div>
                        <h3 class="fw-bold mb-0 text-success"><?= $total_hadir; ?></h3>
                        <small class="text-muted">Hadir tepat waktu</small>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-2">
                    <div class="card card-stat h-100 p-3 border-start border-4 border-warning">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold">TERLAMBAT</span>
                            <div class="card-stat-icon bg-warning-subtle text-warning"><i class="bi bi-exclamation-triangle-fill"></i></div>
                        </div>
                        <h3 class="fw-bold mb-0 text-warning"><?= $total_terlambat; ?></h3>
                        <small class="text-muted">Melewati batas</small>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-2">
                    <div class="card card-stat h-100 p-3 border-start border-4 border-danger">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold">TIDAK HADIR / ALPHA</span>
                            <div class="card-stat-icon bg-danger-subtle text-danger"><i class="bi bi-x-circle-fill"></i></div>
                        </div>
                        <h3 class="fw-bold mb-0 text-danger"><?= $total_tidak_hadir; ?></h3>
                        <small class="text-muted">Belum ada absen</small>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-2">
                    <div class="card card-stat h-100 p-3 border-start border-4 border-info">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold">WFH</span>
                            <div class="card-stat-icon bg-info-subtle text-info"><i class="bi bi-house-door-fill"></i></div>
                        </div>
                        <h3 class="fw-bold mb-0 text-info"><?= $total_wfh; ?></h3>
                        <small class="text-muted">Work From Home</small>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-2">
                    <div class="card card-stat h-100 p-3 border-start border-4 border-secondary">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold">DINAS LUAR</span>
                            <div class="card-stat-icon bg-secondary-subtle text-secondary"><i class="bi bi-briefcase-fill"></i></div>
                        </div>
                        <h3 class="fw-bold mb-0 text-secondary"><?= $total_dinas; ?></h3>
                        <small class="text-muted">Tugas lapangan</small>
                    </div>
                </div>
            </div>

            <!-- Area Grafik Statistik Chart.js -->
            <div class="row g-4 mb-4">
                <!-- Grafik Donat Hari Ini -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-pie-chart-fill text-primary me-2"></i> Proporsi Kehadiran Hari Ini</h6>
                        <div style="position: relative; height: 260px;">
                            <canvas id="chartToday"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Grafik Batang Tren Mingguan -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-bar-chart-fill text-primary me-2"></i> Tren Kehadiran 7 Hari Terakhir</h6>
                        <div style="position: relative; height: 260px;">
                            <canvas id="chartTrend"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Tabel Aktivitas Absensi Realtime & Audit Log -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-activity me-2 text-primary"></i> Aktivitas Log Absensi Hari Ini</h6>
                            <span class="badge bg-light text-dark border"><?= count($recent_absensi); ?> Transaksi</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Karyawan</th>
                                            <th>Jenis</th>
                                            <th>Tipe</th>
                                            <th>Waktu</th>
                                            <th>Status</th>
                                            <th>Jarak</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recent_absensi)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-4 text-muted">Belum ada log absensi yang masuk hari ini.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_absensi as $row): 
                                                $avatar = !empty($row['foto']) && $row['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $row['foto'])
                                                    ? base_url('uploads/profile/' . $row['foto'])
                                                    : 'https://ui-avatars.com/api/?name=' . urlencode($row['nama']) . '&background=2563eb&color=fff';
                                            ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <img src="<?= $avatar; ?>" class="rounded-circle border" width="32" height="32" alt="">
                                                            <span class="fw-semibold text-dark small"><?= htmlspecialchars($row['nama']); ?></span>
                                                        </div>
                                                    </td>
                                                    <td><span class="badge bg-light text-dark border text-capitalize"><?= $row['jenis_absensi']; ?></span></td>
                                                    <td><span class="badge bg-info-subtle text-info border text-uppercase" style="font-size:0.7rem;"><?= str_replace('_', ' ', $row['jenis_kerja']); ?></span></td>
                                                    <td class="font-monospace fw-bold small"><?= date('H:i:s', strtotime($row['jam_absen'])); ?></td>
                                                    <td><span class="badge badge-<?= $row['status']; ?> text-capitalize px-2 py-1" style="font-size:0.72rem;"><?= $row['status']; ?></span></td>
                                                    <td class="small"><?= ($row['jarak'] !== null) ? number_format($row['jarak'], 0) . 'm' : '-'; ?></td>
                                                    <td class="text-center">
                                                        <a href="<?= base_url('admin/absensi/detail.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-primary py-0 px-2"><i class="bi bi-eye"></i></a>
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
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-lock text-primary me-2"></i> Audit Log Terbaru</h6>
                            <a href="<?= base_url('admin/audit_log/index.php'); ?>" class="small text-decoration-none fw-semibold">Lihat Semua</a>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($recent_logs)): ?>
                                <div class="text-center py-4 text-muted small">Belum ada catatan aktivitas.</div>
                            <?php else: ?>
                                <div class="timeline small">
                                    <?php foreach ($recent_logs as $lg): ?>
                                        <div class="mb-3 pb-2 border-bottom">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <strong class="text-dark"><?= htmlspecialchars($lg['aksi']); ?></strong>
                                                <span class="text-muted" style="font-size: 0.72rem;"><?= date('H:i', strtotime($lg['created_at'])); ?> WIB</span>
                                            </div>
                                            <div class="text-muted text-truncate" title="<?= htmlspecialchars($lg['deskripsi']); ?>">
                                                <?= htmlspecialchars($lg['deskripsi']); ?>
                                            </div>
                                            <small class="text-primary font-monospace"><?= htmlspecialchars($lg['nama_user'] ?? 'Sistem'); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const dataHariIni = {
            hadir: <?= $total_hadir; ?>,
            terlambat: <?= $total_terlambat; ?>,
            tidak_hadir: <?= $total_tidak_hadir; ?>,
            wfh: <?= $total_wfh; ?>,
            dinas: <?= $total_dinas; ?>
        };

        const dataTrenMingguan = {
            labels: <?= json_encode($trend_labels); ?>,
            hadir: <?= json_encode($trend_hadir); ?>,
            terlambat: <?= json_encode($trend_terlambat); ?>,
            tidak_hadir: <?= json_encode($trend_tidak_hadir); ?>
        };

        initDashboardCharts(dataHariIni, dataTrenMingguan);
    });
</script>

<!-- Footer Component -->
<?php include __DIR__ . '/../components/footer.php'; ?>
