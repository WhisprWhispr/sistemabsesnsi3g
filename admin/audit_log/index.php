<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

$keyword = clean_input($_GET['keyword'] ?? '');
$modul_filter = clean_input($_GET['modul'] ?? '');
$tgl_filter = clean_input($_GET['tanggal'] ?? '');

$query = "SELECT * FROM audit_log WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama_user LIKE :keyword OR aksi LIKE :keyword OR deskripsi LIKE :keyword OR ip_address LIKE :keyword)";
    $params[':keyword'] = "%{$keyword}%";
    
}
if (!empty($modul_filter)) {
    $query .= " AND modul = :modul";
    $params[':modul'] = $modul_filter;
}
if (!empty($tgl_filter)) {
    $query .= " AND DATE(created_at) = :tgl";
    $params[':tgl'] = $tgl_filter;
}

$query .= " ORDER BY created_at DESC LIMIT 200";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$modul_list = $pdo->query("SELECT DISTINCT modul FROM audit_log ORDER BY modul ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log & Riwayat Aktivitas - Panel Admin</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body class="bg-light">

<div class="app-layout">
    <?php include __DIR__ . '/../../components/sidebar_admin.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../../components/navbar.php'; ?>

        <div class="content-wrapper p-3 p-md-4">
            <?php include __DIR__ . '/../../components/alert.php'; ?>

            <!-- Page Title -->
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-shield-shaded text-primary me-2"></i> Audit Log & Keamanan Sistem</h4>
                    <p class="text-muted mb-0">Catatan riwayat aktivitas login, absensi, persetujuan akun, dan modifikasi data</p>
                </div>
                <div>
                    <span class="badge bg-primary rounded-pill px-3 py-2 shadow-sm font-monospace">
                        <i class="bi bi-clock-history me-1"></i> Real-time Logging
                    </span>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-body p-3">
                    <form action="" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-muted">Cari Aksi / User / IP</label>
                            <input type="text" class="form-control form-control-sm rounded-3" name="keyword" placeholder="Ketik kata kunci..." value="<?= htmlspecialchars($keyword); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Modul</label>
                            <select class="form-select form-select-sm rounded-3" name="modul">
                                <option value="">Semua Modul</option>
                                <?php foreach ($modul_list as $m): ?>
                                    <option value="<?= $m; ?>" <?= ($modul_filter === $m) ? 'selected' : ''; ?>><?= htmlspecialchars(strtoupper($m)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Tanggal</label>
                            <input type="date" class="form-control form-control-sm rounded-3" name="tanggal" value="<?= htmlspecialchars($tgl_filter); ?>">
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm rounded-pill flex-grow-1">Filter</button>
                            <a href="<?= base_url('admin/audit_log/index.php'); ?>" class="btn btn-light btn-sm rounded-pill border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table Card -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-journal-code text-primary me-2"></i> Rekaman Aktivitas Sistem (Maks 200 Terakhir)</h6>
                    <span class="badge bg-light text-dark border">Total: <?= count($logs); ?> Aktivitas</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase text-muted">
                                <tr>
                                    <th style="width: 50px;" class="text-center ps-3">No</th>
                                    <th>Waktu</th>
                                    <th>Pengguna</th>
                                    <th>Modul</th>
                                    <th>Aksi</th>
                                    <th>Deskripsi Detail</th>
                                    <th class="pe-3">IP & Perangkat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary"></i>
                                            Belum ada log aktivitas yang tercatat.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($logs as $log): ?>
                                        <tr>
                                            <td class="text-center text-muted ps-3"><?= $no++; ?></td>
                                            <td class="small font-monospace text-dark fw-semibold">
                                                <?= date('d/m/Y H:i:s', strtotime($log['created_at'])); ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($log['nama_user'] ?? 'Sistem'); ?></div>
                                                <small class="text-muted">ID: <?= $log['user_id'] ? '#' . $log['user_id'] : 'Auto'; ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill text-uppercase" style="font-size: 0.72rem;">
                                                    <?= htmlspecialchars($log['modul']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border rounded-pill">
                                                    <?= htmlspecialchars($log['aksi']); ?>
                                                </span>
                                            </td>
                                            <td class="small text-dark">
                                                <?= htmlspecialchars($log['deskripsi']); ?>
                                            </td>
                                            <td class="small text-muted pe-3">
                                                <div class="font-monospace fw-semibold text-secondary"><?= htmlspecialchars($log['ip_address'] ?? '-'); ?></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <?php include __DIR__ . '/../../components/footer.php'; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
