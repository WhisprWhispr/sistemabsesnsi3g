<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

// Filter parameters
$filter_nama        = clean_input($_GET['nama'] ?? '');
$filter_tgl_mulai   = clean_input($_GET['tgl_mulai'] ?? date('Y-m-d')); // Default hari ini
$filter_tgl_selesai = clean_input($_GET['tgl_selesai'] ?? date('Y-m-d'));
$filter_jenis       = clean_input($_GET['jenis'] ?? '');
$filter_status      = clean_input($_GET['status'] ?? '');
$filter_kerja       = clean_input($_GET['kerja'] ?? '');

$query = "
    SELECT a.*, u.nama, u.username, u.email 
    FROM absensi a 
    JOIN users u ON a.user_id = u.id 
    WHERE 1=1
";
$params = [];

if (!empty($filter_nama)) {
    $query .= " AND (u.nama LIKE :nama OR u.username LIKE :nama)";
    $params[':nama'] = "%{$filter_nama}%";
}
if (!empty($filter_tgl_mulai)) {
    $query .= " AND a.tanggal >= :tgl_mulai";
    $params[':tgl_mulai'] = $filter_tgl_mulai;
}
if (!empty($filter_tgl_selesai)) {
    $query .= " AND a.tanggal <= :tgl_selesai";
    $params[':tgl_selesai'] = $filter_tgl_selesai;
}
if (!empty($filter_jenis)) {
    $query .= " AND a.jenis_absensi = :jenis";
    $params[':jenis'] = $filter_jenis;
}
if (!empty($filter_status)) {
    $query .= " AND a.status = :status";
    $params[':status'] = $filter_status;
}
if (!empty($filter_kerja)) {
    $query .= " AND a.jenis_kerja = :kerja";
    $params[':kerja'] = $filter_kerja;
}

$query .= " ORDER BY a.tanggal DESC, a.jam_absen DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$absensi_list = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Seluruh Absensi - Panel Admin</title>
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

            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-calendar-check-fill text-primary me-2"></i> Monitoring Seluruh Absensi</h4>
                    <p class="text-muted mb-0">Pantau log absensi harian seluruh karyawan secara realtime</p>
                </div>
                <div>
                    <a href="<?= base_url('admin/maps/maps_absensi.php'); ?>" class="btn btn-outline-danger fw-semibold shadow-sm">
                        <i class="bi bi-geo-alt-fill me-1"></i> Buka Peta Titik Presensi
                    </a>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form action="" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Nama Karyawan</label>
                            <input type="text" class="form-control form-control-sm" name="nama" placeholder="Cari nama..." value="<?= htmlspecialchars($filter_nama); ?>">
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Tanggal Mulai</label>
                            <input type="date" class="form-control form-control-sm" name="tgl_mulai" value="<?= htmlspecialchars($filter_tgl_mulai); ?>">
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Tanggal Selesai</label>
                            <input type="date" class="form-control form-control-sm" name="tgl_selesai" value="<?= htmlspecialchars($filter_tgl_selesai); ?>">
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Jenis Absen</label>
                            <select class="form-select form-select-sm" name="jenis">
                                <option value="">Semua Shift</option>
                                <option value="pagi" <?= ($filter_jenis === 'pagi') ? 'selected' : ''; ?>>Pagi</option>
                                <option value="siang" <?= ($filter_jenis === 'siang') ? 'selected' : ''; ?>>Siang</option>
                                <option value="pulang" <?= ($filter_jenis === 'pulang') ? 'selected' : ''; ?>>Pulang</option>
                            </select>
                        </div>
                        <div class="col-md-1 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Status</label>
                            <select class="form-select form-select-sm" name="status">
                                <option value="">Semua</option>
                                <option value="hadir" <?= ($filter_status === 'hadir') ? 'selected' : ''; ?>>Hadir</option>
                                <option value="terlambat" <?= ($filter_status === 'terlambat') ? 'selected' : ''; ?>>Terlambat</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-12 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                            <a href="<?= base_url('admin/absensi/index.php'); ?>" class="btn btn-light btn-sm border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Monitoring Absensi -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-list-check me-2 text-primary"></i> Log Transaksi Absensi</h6>
                    <span class="badge bg-light text-dark border">Total: <?= count($absensi_list); ?> Catatan</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Karyawan</th>
                                    <th>Tanggal</th>
                                    <th>Jenis Shift</th>
                                    <th>Jenis Kerja</th>
                                    <th>Waktu Server</th>
                                    <th>Status</th>
                                    <th>Jarak GPS</th>
                                    <th>Perangkat</th>
                                    <th>Foto</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($absensi_list)): ?>
                                    <tr>
                                        <td colspan="11" class="text-center py-5 text-muted">
                                            <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                                            Tidak ada data transaksi absensi yang sesuai filter.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($absensi_list as $row): 
                                        $foto_src = !empty($row['foto']) && file_exists(__DIR__ . '/../../uploads/absensi/' . $row['foto'])
                                            ? base_url('uploads/absensi/' . $row['foto'])
                                            : null;
                                    ?>
                                        <tr>
                                            <td class="text-muted"><?= $no++; ?></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']); ?></div>
                                                <small class="text-muted">@<?= htmlspecialchars($row['username']); ?></small>
                                            </td>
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
                                            <td class="small text-muted"><?= htmlspecialchars($row['device_info'] ?? '-'); ?></td>
                                            <td>
                                                <?php if ($foto_src): ?>
                                                    <a href="<?= $foto_src; ?>" target="_blank">
                                                        <img src="<?= $foto_src; ?>" alt="Foto" class="rounded border shadow-sm" width="38" height="38" style="object-fit: cover;">
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= base_url('admin/absensi/detail.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-primary" title="Lihat Detail & Peta">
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
