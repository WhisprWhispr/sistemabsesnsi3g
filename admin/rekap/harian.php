<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

$filter_tgl = clean_input($_GET['tgl'] ?? date('Y-m-d'));

// Ambil seluruh karyawan aktif
$stmt_users = $pdo->query("SELECT id, nama, username, email FROM users WHERE role = 'karyawan' AND status = 'aktif' ORDER BY nama ASC");
$karyawan_list = $stmt_users->fetchAll();

// Ambil seluruh absensi pada tanggal ini
$stmt_absensi = $pdo->prepare("SELECT * FROM absensi WHERE tanggal = ?");
$stmt_absensi->execute([$filter_tgl]);
$all_absensi = $stmt_absensi->fetchAll();

// Susun map absensi berdasarkan user_id dan jenis_absensi
$rekap_map = [];
foreach ($all_absensi as $ab) {
    $rekap_map[$ab['user_id']][$ab['jenis_absensi']] = $ab;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Harian - Panel Admin</title>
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
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-file-earmark-text text-primary me-2"></i> Rekap Absensi Harian</h4>
                    <p class="text-muted mb-0">Laporan kehadiran seluruh karyawan pada tanggal <strong><?= date('d F Y', strtotime($filter_tgl)); ?></strong></p>
                </div>
                <!-- Tombol Export -->
                <div class="d-flex gap-2">
                    <a href="<?= base_url('admin/rekap/export_excel.php?type=harian&tgl=' . $filter_tgl); ?>" class="btn btn-success fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                    </a>
                    <a href="<?= base_url('admin/rekap/export_pdf.php?type=harian&tgl=' . $filter_tgl); ?>" target="_blank" class="btn btn-danger fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </div>
            </div>

            <!-- Filter Tanggal -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form action="" method="GET" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <label class="form-label small fw-semibold text-muted mb-0">Pilih Tanggal Rekap:</label>
                        </div>
                        <div class="col-auto">
                            <input type="date" class="form-control form-control-sm" name="tgl" value="<?= htmlspecialchars($filter_tgl); ?>">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary btn-sm px-3">
                                <i class="bi bi-funnel me-1"></i> Tampilkan Rekap
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Rekap Harian -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-table me-2 text-primary"></i> Matriks Kehadiran Harian</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th class="text-start">Nama Karyawan</th>
                                    <th>Tipe Kerja</th>
                                    <th>Absen Pagi (Masuk)</th>
                                    <th>Absen Siang (Monitoring)</th>
                                    <th>Absen Pulang</th>
                                    <th>Status Akhir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($karyawan_list)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Belum ada data karyawan aktif.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($karyawan_list as $k): 
                                        $u_id = $k['id'];
                                        $pagi   = $rekap_map[$u_id]['pagi'] ?? null;
                                        $siang  = $rekap_map[$u_id]['siang'] ?? null;
                                        $pulang = $rekap_map[$u_id]['pulang'] ?? null;

                                        // Status Akhir
                                        $status_akhir = 'Tidak Hadir';
                                        $badge_class = 'danger';

                                        if ($pagi) {
                                            if ($pagi['status'] === 'hadir') {
                                                $status_akhir = 'Hadir Tepat Waktu';
                                                $badge_class = 'success';
                                            } else {
                                                $status_akhir = 'Terlambat';
                                                $badge_class = 'warning';
                                            }
                                        }

                                        $tipe_kerja = $pagi ? strtoupper($pagi['jenis_kerja']) : ($siang ? strtoupper($siang['jenis_kerja']) : '-');
                                    ?>
                                        <tr>
                                            <td class="text-center text-muted"><?= $no++; ?></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($k['nama']); ?></div>
                                                <small class="text-muted">@<?= htmlspecialchars($k['username']); ?></small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-secondary border"><?= str_replace('_', ' ', $tipe_kerja); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($pagi): ?>
                                                    <span class="font-monospace fw-bold"><?= date('H:i', strtotime($pagi['jam_absen'])); ?></span>
                                                    <span class="badge badge-<?= $pagi['status']; ?> ms-1"><?= $pagi['status']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($siang): ?>
                                                    <span class="font-monospace fw-bold"><?= date('H:i', strtotime($siang['jam_absen'])); ?></span>
                                                    <span class="badge badge-<?= $siang['status']; ?> ms-1"><?= $siang['status']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($pulang): ?>
                                                    <span class="font-monospace fw-bold"><?= date('H:i', strtotime($pulang['jam_absen'])); ?></span>
                                                    <span class="badge badge-<?= $pulang['status']; ?> ms-1"><?= $pulang['status']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?= $badge_class; ?> px-2 py-1">
                                                    <?= $status_akhir; ?>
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

<!-- Footer Component -->
<?php include __DIR__ . '/../../components/footer.php'; ?>
