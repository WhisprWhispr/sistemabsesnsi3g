<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

// Inisialisasi Filter
$tgl_mulai = clean_input($_GET['tgl_mulai'] ?? date('Y-m-01'));
$tgl_selesai = clean_input($_GET['tgl_selesai'] ?? date('Y-m-d'));
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
$jenis_absensi = clean_input($_GET['jenis_absensi'] ?? '');
$jenis_kerja = clean_input($_GET['jenis_kerja'] ?? '');
$status = clean_input($_GET['status'] ?? '');
$departemen = clean_input($_GET['departemen'] ?? '');

// Bangun Query Filter
$query = "SELECT a.*, u.nama, u.username, u.foto as user_foto, u.jabatan, u.departemen 
          FROM absensi a 
          JOIN users u ON a.user_id = u.id 
          WHERE a.tanggal BETWEEN :tgl_mulai AND :tgl_selesai";
$params = [
    ':tgl_mulai' => $tgl_mulai,
    ':tgl_selesai' => $tgl_selesai
];

if (!empty($user_id)) {
    $query .= " AND a.user_id = :user_id";
    $params[':user_id'] = $user_id;
}
if (!empty($jenis_absensi) && in_array($jenis_absensi, ['pagi', 'siang', 'pulang'])) {
    $query .= " AND a.jenis_absensi = :jenis_absensi";
    $params[':jenis_absensi'] = $jenis_absensi;
}
if (!empty($jenis_kerja) && in_array($jenis_kerja, ['kantor', 'wfh', 'dinas_luar'])) {
    $query .= " AND a.jenis_kerja = :jenis_kerja";
    $params[':jenis_kerja'] = $jenis_kerja;
}
if (!empty($status) && in_array($status, ['hadir', 'terlambat', 'tidak_hadir', 'ditolak'])) {
    $query .= " AND a.status = :status";
    $params[':status'] = $status;
}
if (!empty($departemen)) {
    $query .= " AND u.departemen = :departemen";
    $params[':departemen'] = $departemen;
}

$query .= " ORDER BY a.tanggal DESC, a.jam_absen DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data_absensi = $stmt->fetchAll();

// Daftar karyawan untuk dropdown
$karyawan_list = $pdo->query("SELECT id, nama, username, jabatan, departemen FROM users WHERE role = 'karyawan' ORDER BY nama ASC")->fetchAll();

// Daftar departemen unik
$dept_list = $pdo->query("SELECT DISTINCT departemen FROM users WHERE departemen IS NOT NULL AND departemen != '' ORDER BY departemen ASC")->fetchAll(PDO::FETCH_COLUMN);

// Statistik Filter
$total_data = count($data_absensi);
$total_tepat_waktu = 0;
$total_terlambat = 0;
$total_kantor = 0;
$total_wfh_dinas = 0;

foreach ($data_absensi as $d) {
    if ($d['status'] === 'hadir') $total_tepat_waktu++;
    if ($d['status'] === 'terlambat') $total_terlambat++;
    if ($d['jenis_kerja'] === 'kantor') $total_kantor++;
    if ($d['jenis_kerja'] === 'wfh' || $d['jenis_kerja'] === 'dinas_luar') $total_wfh_dinas++;
}

// Build query string untuk cetak dan export
$query_params = http_build_query($_GET);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap & Laporan Absensi - Panel Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body class="bg-light">
    <div class="app-layout">
        <?php include __DIR__ . '/../../components/sidebar_admin.php'; ?>

        <div class="app-main">
            <?php include __DIR__ . '/../../components/navbar.php'; ?>

            <div class="content-body">
                <?php include __DIR__ . '/../../components/alert.php'; ?>

                <!-- Header Halaman -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="bi bi-file-earmark-bar-graph-fill text-primary me-2"></i>Rekapitulasi & Laporan Absensi
                        </h4>
                        <p class="text-muted mb-0">Filter lengkap dan cetak laporan absensi civitas / karyawan Universitas Potensi Utama.</p>
                    </div>
                    <!-- Action Export Buttons -->
                    <div class="d-flex flex-wrap gap-2">
                        <a href="cetak.php?<?= $query_params; ?>" target="_blank" class="btn btn-dark rounded-pill px-3 shadow-sm">
                            <i class="bi bi-printer-fill me-1"></i> Cetak Dokumen
                        </a>
                        <a href="export_pdf.php?<?= $query_params; ?>" target="_blank" class="btn btn-danger rounded-pill px-3 shadow-sm">
                            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                        </a>
                        <a href="export_excel.php?<?= $query_params; ?>" class="btn btn-success rounded-pill px-3 shadow-sm">
                            <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
                        </a>
                    </div>
                </div>

                <!-- Form Filter Lanjutan -->
                <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
                    <form method="GET" action="index.php" class="row g-3">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Tanggal Mulai</label>
                            <input type="date" name="tgl_mulai" class="form-control rounded-3" value="<?= htmlspecialchars($tgl_mulai); ?>" required>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Tanggal Selesai</label>
                            <input type="date" name="tgl_selesai" class="form-control rounded-3" value="<?= htmlspecialchars($tgl_selesai); ?>" required>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Pilih Karyawan</label>
                            <select name="user_id" class="form-select rounded-3">
                                <option value="">-- Semua Karyawan --</option>
                                <?php foreach ($karyawan_list as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= $user_id == $k['id'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($k['nama']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Departemen / Divisi</label>
                            <select name="departemen" class="form-select rounded-3">
                                <option value="">-- Semua Departemen --</option>
                                <?php foreach ($dept_list as $dp): ?>
                                    <option value="<?= $dp; ?>" <?= $departemen === $dp ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($dp); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Sesi Absensi</label>
                            <select name="jenis_absensi" class="form-select rounded-3">
                                <option value="">-- Semua Sesi --</option>
                                <option value="pagi" <?= $jenis_absensi === 'pagi' ? 'selected' : ''; ?>>Absen Pagi (Masuk)</option>
                                <option value="siang" <?= $jenis_absensi === 'siang' ? 'selected' : ''; ?>>Absen Siang</option>
                                <option value="pulang" <?= $jenis_absensi === 'pulang' ? 'selected' : ''; ?>>Absen Pulang</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Jenis Kerja</label>
                            <select name="jenis_kerja" class="form-select rounded-3">
                                <option value="">-- Semua Jenis Kerja --</option>
                                <option value="kantor" <?= $jenis_kerja === 'kantor' ? 'selected' : ''; ?>>Kantor / WFO</option>
                                <option value="wfh" <?= $jenis_kerja === 'wfh' ? 'selected' : ''; ?>>WFH (Work From Home)</option>
                                <option value="dinas_luar" <?= $jenis_kerja === 'dinas_luar' ? 'selected' : ''; ?>>Dinas Luar</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-muted">Status Kehadiran</label>
                            <select name="status" class="form-select rounded-3">
                                <option value="">-- Semua Status --</option>
                                <option value="hadir" <?= $status === 'hadir' ? 'selected' : ''; ?>>Hadir Tepat Waktu</option>
                                <option value="terlambat" <?= $status === 'terlambat' ? 'selected' : ''; ?>>Terlambat</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 flex-grow-1">
                                <i class="bi bi-funnel-fill me-1"></i> Terapkan Filter
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary rounded-pill px-3" title="Reset">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Kartu Statistik Filter -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center">
                            <span class="text-muted small fw-semibold">Total Log Absensi</span>
                            <h3 class="fw-bold text-dark my-1"><?= $total_data; ?></h3>
                            <small class="text-secondary"><i class="bi bi-list-check me-1"></i>Baris Rekap</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-success border-4">
                            <span class="text-muted small fw-semibold">Tepat Waktu</span>
                            <h3 class="fw-bold text-success my-1"><?= $total_tepat_waktu; ?></h3>
                            <small class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Hadir Normal</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-danger border-4">
                            <span class="text-muted small fw-semibold">Terlambat</span>
                            <h3 class="fw-bold text-danger my-1"><?= $total_terlambat; ?></h3>
                            <small class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Lewat Batas</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-info border-4">
                            <span class="text-muted small fw-semibold">WFH / Dinas</span>
                            <h3 class="fw-bold text-info my-1"><?= $total_wfh_dinas; ?></h3>
                            <small class="text-info"><i class="bi bi-laptop me-1"></i>Remote & Lapangan</small>
                        </div>
                    </div>
                </div>

                <!-- Tabel Data Rekapitulasi -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-table me-2 text-primary"></i>Tabel Rekap Absensi
                        </h6>
                        <small class="text-muted">Periode: <strong><?= date('d M Y', strtotime($tgl_mulai)); ?></strong> s/d <strong><?= date('d M Y', strtotime($tgl_selesai)); ?></strong></small>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4" style="width: 50px;">No</th>
                                        <th>Karyawan</th>
                                        <th>Tanggal & Jam</th>
                                        <th>Sesi Absen</th>
                                        <th>Jenis Kerja</th>
                                        <th>Status</th>
                                        <th>Jarak Kantor</th>
                                        <th>Foto</th>
                                        <th class="text-center pe-4" style="width: 100px;">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data_absensi)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                                                Tidak ada data absensi yang sesuai filter.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $no = 1;
                                        foreach ($data_absensi as $row): 
                                            $foto_absen = !empty($row['foto']) && file_exists(__DIR__ . '/../../uploads/absensi/' . $row['foto'])
                                                ? base_url('uploads/absensi/' . $row['foto'])
                                                : 'https://via.placeholder.com/80?text=No+Photo';
                                        ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-muted"><?= $no++; ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']); ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($row['jabatan'] ?? 'Staff'); ?> • <?= htmlspecialchars($row['departemen'] ?? 'Umum'); ?></small>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></div>
                                                    <small class="text-muted"><i class="bi bi-clock me-1"></i><?= $row['jam_absen']; ?> WIB</small>
                                                </td>
                                                <td>
                                                    <?php if ($row['jenis_absensi'] === 'pagi'): ?>
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill">Pagi (Masuk)</span>
                                                    <?php elseif ($row['jenis_absensi'] === 'siang'): ?>
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-1 rounded-pill">Siang</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-1 rounded-pill">Pulang</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($row['jenis_kerja'] === 'kantor'): ?>
                                                        <span class="badge bg-light text-dark border">Kantor / WFO</span>
                                                    <?php elseif ($row['jenis_kerja'] === 'wfh'): ?>
                                                        <span class="badge bg-secondary text-white">WFH</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-dark text-white">Dinas Luar</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($row['status'] === 'hadir'): ?>
                                                        <span class="badge bg-success px-3 py-1 rounded-pill"><i class="bi bi-check-circle me-1"></i>Tepat Waktu</span>
                                                    <?php elseif ($row['status'] === 'terlambat'): ?>
                                                        <span class="badge bg-danger px-3 py-1 rounded-pill"><i class="bi bi-exclamation-circle me-1"></i>Terlambat</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary px-3 py-1 rounded-pill"><?= ucfirst($row['status']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">
                                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                                        <?= isset($row['jarak']) ? number_format($row['jarak'], 1) . ' m' : '-'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="<?= $foto_absen; ?>" target="_blank">
                                                        <img src="<?= $foto_absen; ?>" alt="Foto" class="rounded-3 border object-fit-cover shadow-sm" style="width: 42px; height: 42px;">
                                                    </a>
                                                </td>
                                                <td class="text-center pe-4">
                                                    <a href="<?= base_url('admin/absensi/detail.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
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

            <?php include __DIR__ . '/../../components/footer.php'; ?>
