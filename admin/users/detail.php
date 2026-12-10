<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'Data karyawan tidak ditemukan.');
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

// Statistik Absensi Karyawan Ini
$stmt_stat = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN status = 'hadir' THEN 1 END) as total_hadir,
        COUNT(CASE WHEN status = 'terlambat' THEN 1 END) as total_terlambat,
        COUNT(CASE WHEN jenis_kerja = 'wfh' THEN 1 END) as total_wfh,
        COUNT(CASE WHEN jenis_kerja = 'dinas_luar' THEN 1 END) as total_dinas,
        COUNT(*) as total_transaksi
    FROM absensi 
    WHERE user_id = ?
");
$stmt_stat->execute([$id]);
$stat = $stmt_stat->fetch();

// Riwayat Absensi Karyawan Ini
$stmt_history = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? ORDER BY tanggal DESC, jam_absen DESC LIMIT 20");
$stmt_history->execute([$id]);
$riwayat = $stmt_history->fetchAll();

$foto_user = !empty($user['foto']) && $user['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../../uploads/profile/' . $user['foto']) 
    ? base_url('uploads/profile/' . $user['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) . '&background=2563eb&color=fff&bold=true';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Karyawan - <?= htmlspecialchars($user['nama']); ?></title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body>

<div class="app-layout">
    <!-- Sidebar Admin -->
    <?php include __DIR__ . '/../../components/sidebar_admin.php'; ?>

    <div class="app-main">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/../../components/navbar.php'; ?>

        <div class="content-body">
            
            <?php include __DIR__ . '/../../components/alert.php'; ?>

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-person-bounding-box text-primary me-2"></i> Rincian Karyawan</h4>
                    <p class="text-muted mb-0">Informasi profil dan akumulasi data presensi karyawan</p>
                </div>
                <div>
                    <a href="<?= base_url('admin/users/index.php'); ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <!-- Profil & Kartu Statistik -->
            <div class="row g-4 mb-4">
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 text-center p-4 h-100">
                        <img src="<?= $foto_user; ?>" alt="Avatar" class="rounded-circle shadow border border-3 border-primary mb-3 mx-auto" style="width: 110px; height: 110px; object-fit: cover;">
                        <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($user['nama']); ?></h5>
                        <p class="text-muted small mb-2">@<?= htmlspecialchars($user['username']); ?></p>
                        <div class="mb-3">
                            <span class="badge bg-primary text-uppercase px-3 py-1 rounded-pill"><?= $user['role']; ?></span>
                            <span class="badge <?= ($user['status'] === 'aktif') ? 'bg-success' : 'bg-danger'; ?> px-3 py-1 rounded-pill">Status: <?= $user['status']; ?></span>
                        </div>
                        <div class="text-start border-top pt-3 small text-muted">
                            <div class="mb-1"><i class="bi bi-card-heading me-2"></i> <strong>NIK/ID:</strong> <?= htmlspecialchars($user['nik'] ?: '-'); ?></div>
                            <?php if ($user['role'] === 'admin'): ?>
                                <div class="mb-1"><i class="bi bi-shield-lock me-2 text-primary"></i> <strong>Akses:</strong> Administrator Sistem</div>
                            <?php else: ?>
                                <div class="mb-1"><i class="bi bi-briefcase me-2"></i> <strong>Status Kepegawaian:</strong> <?= htmlspecialchars($user['status_kerja'] ?? 'Tetap'); ?></div>
                            <?php endif; ?>
                            <div class="mb-1"><i class="bi bi-building me-2"></i> <strong>Jabatan:</strong> <?= htmlspecialchars($user['jabatan'] ?? 'Staff'); ?> (<?= htmlspecialchars($user['departemen'] ?? 'IT'); ?>)</div>
                            <div class="mb-1"><i class="bi bi-envelope me-2"></i> <?= htmlspecialchars($user['email']); ?></div>
                            <?php if (!empty($user['no_wa'])): 
                                $wa_num = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $user['no_wa']));
                            ?>
                                <div class="mb-1">
                                    <i class="bi bi-whatsapp text-success me-2"></i>
                                    <a href="https://wa.me/<?= $wa_num; ?>" target="_blank" class="text-decoration-none text-success fw-semibold">
                                        <?= htmlspecialchars($user['no_wa']); ?> <i class="bi bi-box-arrow-up-right small"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div><i class="bi bi-calendar3 me-2"></i> Terdaftar: <?= date('d F Y', strtotime($user['created_at'])); ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-bar-chart-line text-primary me-2"></i> Akumulasi Presensi</h6>
                        
                        <div class="row g-3">
                            <div class="col-sm-6 col-md-3">
                                <div class="p-3 bg-light rounded-3 border text-center">
                                    <div class="fs-4 fw-bold text-success mb-0"><?= $stat['total_hadir']; ?></div>
                                    <small class="text-muted">Tepat Waktu</small>
                                </div>
                            </div>
                            <div class="col-sm-6 col-md-3">
                                <div class="p-3 bg-light rounded-3 border text-center">
                                    <div class="fs-4 fw-bold text-warning mb-0"><?= $stat['total_terlambat']; ?></div>
                                    <small class="text-muted">Terlambat</small>
                                </div>
                            </div>
                            <div class="col-sm-6 col-md-3">
                                <div class="p-3 bg-light rounded-3 border text-center">
                                    <div class="fs-4 fw-bold text-info mb-0"><?= $stat['total_wfh']; ?></div>
                                    <small class="text-muted">WFH</small>
                                </div>
                            </div>
                            <div class="col-sm-6 col-md-3">
                                <div class="p-3 bg-light rounded-3 border text-center">
                                    <div class="fs-4 fw-bold text-secondary mb-0"><?= $stat['total_dinas']; ?></div>
                                    <small class="text-muted">Dinas Luar</small>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
                            <span class="text-muted">Total Keseluruhan Log Absensi:</span>
                            <span class="badge bg-primary fs-6"><?= $stat['total_transaksi']; ?> Transaksi</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Presensi Karyawan Ini -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history me-2 text-primary"></i> 20 Catatan Absensi Terakhir</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis Shift</th>
                                    <th>Tipe Kerja</th>
                                    <th>Waktu Server</th>
                                    <th>Status</th>
                                    <th>Jarak GPS</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayat)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Karyawan ini belum memiliki catatan absensi.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($riwayat as $row): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                            <td><span class="badge bg-light text-dark border text-capitalize"><?= $row['jenis_absensi']; ?></span></td>
                                            <td><span class="badge bg-info-subtle text-info border text-uppercase small"><?= str_replace('_', ' ', $row['jenis_kerja']); ?></span></td>
                                            <td class="font-monospace fw-bold"><?= date('H:i:s', strtotime($row['jam_absen'])); ?> WIB</td>
                                            <td>
                                                <span class="badge badge-<?= $row['status']; ?> text-capitalize px-2 py-1">
                                                    <?= $row['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= ($row['jarak'] !== null) ? number_format($row['jarak'], 1) . ' m' : '-'; ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= base_url('admin/absensi/detail.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> Detail
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

<!-- Footer Component -->
<?php include __DIR__ . '/../../components/footer.php'; ?>
