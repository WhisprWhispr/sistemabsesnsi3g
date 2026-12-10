<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth(['karyawan', 'admin']);

$user_id = $_SESSION['user_id'];

// Filter Pencarian
$filter_tgl_mulai   = $_GET['tgl_mulai'] ?? '';
$filter_tgl_selesai = $_GET['tgl_selesai'] ?? '';
$filter_jenis       = $_GET['jenis'] ?? '';
$filter_status      = $_GET['status'] ?? '';

// Build Query Dinamis
$query = "SELECT * FROM absensi WHERE user_id = :user_id";
$params = [':user_id' => $user_id];

if (!empty($filter_tgl_mulai)) {
    $query .= " AND tanggal >= :tgl_mulai";
    $params[':tgl_mulai'] = $filter_tgl_mulai;
}
if (!empty($filter_tgl_selesai)) {
    $query .= " AND tanggal <= :tgl_selesai";
    $params[':tgl_selesai'] = $filter_tgl_selesai;
}
if (!empty($filter_jenis)) {
    $query .= " AND jenis_absensi = :jenis";
    $params[':jenis'] = $filter_jenis;
}
if (!empty($filter_status)) {
    $query .= " AND status = :status";
    $params[':status'] = $filter_status;
}

$query .= " ORDER BY tanggal DESC, jam_absen DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$riwayat_list = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Absensi - Sistem Absensi</title>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body>

<div class="app-layout">
    <!-- Sidebar -->
    <?php 
    if ($_SESSION['role'] === 'admin') {
        include __DIR__ . '/../../components/sidebar_admin.php';
    } else {
        include __DIR__ . '/../../components/sidebar_user.php';
    }
    ?>

    <div class="app-main">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/../../components/navbar.php'; ?>

        <div class="content-body">
            
            <?php include __DIR__ . '/../../components/alert.php'; ?>

            <!-- Page Header -->
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-clock-history text-primary me-2"></i> Riwayat Absensi Saya</h4>
                    <p class="text-muted mb-0">Daftar catatan kehadiran dan log transaksi absensi Anda</p>
                </div>
                <div>
                    <a href="<?= base_url('absensi/index.php'); ?>" class="btn btn-primary fw-semibold shadow-sm">
                        <i class="bi bi-camera-fill me-1"></i> Absen Sekarang
                    </a>
                </div>
            </div>

            <!-- Card Filter Pencarian -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form action="" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Tanggal Mulai</label>
                            <input type="date" class="form-control form-control-sm" name="tgl_mulai" value="<?= htmlspecialchars($filter_tgl_mulai); ?>">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Tanggal Selesai</label>
                            <input type="date" class="form-control form-control-sm" name="tgl_selesai" value="<?= htmlspecialchars($filter_tgl_selesai); ?>">
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Jenis Absen</label>
                            <select class="form-select form-select-sm" name="jenis">
                                <option value="">Semua Jenis</option>
                                <option value="pagi" <?= ($filter_jenis === 'pagi') ? 'selected' : ''; ?>>Pagi</option>
                                <option value="siang" <?= ($filter_jenis === 'siang') ? 'selected' : ''; ?>>Siang</option>
                                <option value="pulang" <?= ($filter_jenis === 'pulang') ? 'selected' : ''; ?>>Pulang</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Status</label>
                            <select class="form-select form-select-sm" name="status">
                                <option value="">Semua Status</option>
                                <option value="hadir" <?= ($filter_status === 'hadir') ? 'selected' : ''; ?>>Hadir (Tepat Waktu)</option>
                                <option value="terlambat" <?= ($filter_status === 'terlambat') ? 'selected' : ''; ?>>Terlambat</option>
                                <option value="ditolak" <?= ($filter_status === 'ditolak') ? 'selected' : ''; ?>>Ditolak</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-12 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                <i class="bi bi-search me-1"></i> Filter
                            </button>
                            <a href="<?= base_url('absensi/riwayat/index.php'); ?>" class="btn btn-light btn-sm border" title="Reset Filter">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Data Riwayat -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-table me-2 text-primary"></i> Data Riwayat Presensi</h6>
                    <span class="badge bg-light text-dark border">Total: <?= count($riwayat_list); ?> Data</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center">No</th>
                                    <th>Tanggal</th>
                                    <th>Jenis Absen</th>
                                    <th>Jenis Kerja</th>
                                    <th>Waktu Server</th>
                                    <th>Status</th>
                                    <th>Jarak GPS</th>
                                    <th>Foto</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayat_list)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">
                                            <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                                            Tidak ada riwayat absensi yang sesuai dengan filter pencarian.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($riwayat_list as $row): 
                                        $foto_src = !empty($row['foto']) && file_exists(__DIR__ . '/../../uploads/absensi/' . $row['foto'])
                                            ? base_url('uploads/absensi/' . $row['foto'])
                                            : null;
                                    ?>
                                        <tr>
                                            <td class="text-center text-muted"><?= $no++; ?></td>
                                            <td class="fw-semibold text-dark"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark border text-capitalize">
                                                    <?= $row['jenis_absensi']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info-subtle text-info border text-uppercase small">
                                                    <?= str_replace('_', ' ', $row['jenis_kerja']); ?>
                                                </span>
                                            </td>
                                            <td class="font-monospace fw-bold text-dark">
                                                <?= date('H:i:s', strtotime($row['jam_absen'])); ?> WIB
                                            </td>
                                            <td>
                                                <span class="badge badge-<?= $row['status']; ?> text-capitalize px-2 py-1">
                                                    <i class="bi bi-check-circle me-1"></i> <?= $row['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['jarak'] !== null): ?>
                                                    <span class="badge bg-light text-secondary border font-monospace"><?= number_format($row['jarak'], 1); ?> m</span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($foto_src): ?>
                                                    <img src="<?= $foto_src; ?>" alt="Foto" class="rounded border shadow-sm" width="40" height="40" style="object-fit: cover;">
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">Tanpa Foto</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= base_url('absensi/riwayat/detail.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-primary shadow-sm" title="Lihat Detail Lengkap">
                                                    <i class="bi bi-eye-fill me-1"></i> Detail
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
