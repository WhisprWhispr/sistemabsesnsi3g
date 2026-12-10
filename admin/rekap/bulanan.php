<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

$bulan = clean_input($_GET['bulan'] ?? date('m'));
$tahun = clean_input($_GET['tahun'] ?? date('Y'));

// Jumlah hari dalam bulan tersebut
$total_hari_bulan = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);

// Ambil seluruh karyawan
$stmt_users = $pdo->query("SELECT id, nama, username, email FROM users WHERE role = 'karyawan' AND status = 'aktif' ORDER BY nama ASC");
$karyawan_list = $stmt_users->fetchAll();

// Ambil data absensi bulan tersebut
$stmt_stat = $pdo->prepare("
    SELECT 
        user_id,
        COUNT(DISTINCT CASE WHEN status = 'hadir' THEN tanggal END) as total_hadir,
        COUNT(DISTINCT CASE WHEN status = 'terlambat' THEN tanggal END) as total_terlambat,
        COUNT(DISTINCT CASE WHEN jenis_kerja = 'wfh' THEN tanggal END) as total_wfh,
        COUNT(DISTINCT CASE WHEN jenis_kerja = 'dinas_luar' THEN tanggal END) as total_dinas,
        COUNT(DISTINCT tanggal) as total_hari_absen
    FROM absensi
    WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?
    GROUP BY user_id
");
$stmt_stat->execute([(int)$bulan, (int)$tahun]);
$stat_map = $stmt_stat->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

$nama_bulan_list = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$nama_bulan_ini = $nama_bulan_list[str_pad($bulan, 2, '0', STR_PAD_LEFT)] ?? 'Bulan ' . $bulan;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Bulanan - Panel Admin</title>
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

            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-file-earmark-bar-graph text-primary me-2"></i> Rekap Absensi Bulanan</h4>
                    <p class="text-muted mb-0">Periode: <strong><?= $nama_bulan_ini; ?> <?= $tahun; ?></strong> (<?= $total_hari_bulan; ?> Hari Kalender)</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('admin/rekap/export_excel.php?type=bulanan&bulan=' . $bulan . '&tahun=' . $tahun); ?>" class="btn btn-success fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                    </a>
                    <a href="<?= base_url('admin/rekap/export_pdf.php?type=bulanan&bulan=' . $bulan . '&tahun=' . $tahun); ?>" target="_blank" class="btn btn-danger fw-semibold shadow-sm">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </div>
            </div>

            <!-- Filter Bulan & Tahun -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form action="" method="GET" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <label class="form-label small fw-semibold text-muted mb-0">Pilih Periode:</label>
                        </div>
                        <div class="col-auto">
                            <select class="form-select form-select-sm" name="bulan">
                                <?php foreach ($nama_bulan_list as $key => $val): ?>
                                    <option value="<?= $key; ?>" <?= ((int)$bulan === (int)$key) ? 'selected' : ''; ?>><?= $val; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <select class="form-select form-select-sm" name="tahun">
                                <?php 
                                $curr_yr = (int)date('Y');
                                for ($y = $curr_yr - 3; $y <= $curr_yr + 1; $y++): ?>
                                    <option value="<?= $y; ?>" <?= ((int)$tahun === $y) ? 'selected' : ''; ?>><?= $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary btn-sm px-3">
                                <i class="bi bi-funnel me-1"></i> Tampilkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Rekap Bulanan -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-table me-2 text-primary"></i> Akumulasi Kehadiran Bulanan</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th class="text-start">Nama Karyawan</th>
                                    <th>Tepat Waktu</th>
                                    <th>Terlambat</th>
                                    <th>WFH</th>
                                    <th>Dinas Luar</th>
                                    <th>Tidak Hadir</th>
                                    <th>Total Hadir</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($karyawan_list)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">Belum ada karyawan aktif.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($karyawan_list as $k): 
                                        $u_id = $k['id'];
                                        $st = $stat_map[$u_id] ?? null;

                                        $hadir     = $st ? (int)$st['total_hadir'] : 0;
                                        $terlambat = $st ? (int)$st['total_terlambat'] : 0;
                                        $wfh       = $st ? (int)$st['total_wfh'] : 0;
                                        $dinas     = $st ? (int)$st['total_dinas'] : 0;
                                        $total_masuk = $st ? (int)$st['total_hari_absen'] : 0;

                                        $alpa = max(0, $total_hari_bulan - $total_masuk);
                                        $persen = ($total_hari_bulan > 0) ? round(($total_masuk / $total_hari_bulan) * 100) : 0;
                                    ?>
                                        <tr>
                                            <td class="text-center text-muted"><?= $no++; ?></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($k['nama']); ?></div>
                                                <small class="text-muted">@<?= htmlspecialchars($k['username']); ?></small>
                                            </td>
                                            <td class="text-center font-monospace fw-bold text-success"><?= $hadir; ?> Hari</td>
                                            <td class="text-center font-monospace fw-bold text-warning"><?= $terlambat; ?> Hari</td>
                                            <td class="text-center font-monospace text-info"><?= $wfh; ?> Hari</td>
                                            <td class="text-center font-monospace text-secondary"><?= $dinas; ?> Hari</td>
                                            <td class="text-center font-monospace fw-bold text-danger"><?= $alpa; ?> Hari</td>
                                            <td class="text-center font-monospace fw-bold text-primary"><?= $total_masuk; ?> Hari</td>
                                            <td class="text-center">
                                                <div class="progress" style="height: 18px;">
                                                    <div class="progress-bar bg-<?= ($persen >= 80) ? 'success' : (($persen >= 50) ? 'warning' : 'danger'); ?>" role="progressbar" style="width: <?= $persen; ?>%;">
                                                        <?= $persen; ?>%
                                                    </div>
                                                </div>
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
