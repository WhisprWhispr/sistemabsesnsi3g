<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

// Filter parameters
$filter_user   = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
$filter_status = clean_input($_GET['status'] ?? '');
$filter_jenis  = clean_input($_GET['jenis'] ?? '');
$filter_dari   = clean_input($_GET['dari'] ?? '');
$filter_sampai = clean_input($_GET['sampai'] ?? '');

$query = "SELECT i.*, u.nama, u.username, u.foto as user_foto, u.jabatan, u.departemen 
          FROM pengajuan_izin i
          JOIN users u ON i.user_id = u.id
          WHERE 1=1";
$params = [];

if (!empty($filter_user)) {
    $query .= " AND i.user_id = :user_id";
    $params[':user_id'] = $filter_user;
}
if (!empty($filter_status) && in_array($filter_status, ['pending', 'disetujui', 'ditolak'])) {
    $query .= " AND i.status = :status";
    $params[':status'] = $filter_status;
}
if (!empty($filter_jenis) && in_array($filter_jenis, ['izin', 'sakit', 'cuti'])) {
    $query .= " AND i.jenis = :jenis";
    $params[':jenis'] = $filter_jenis;
}
if (!empty($filter_dari)) {
    $query .= " AND i.tanggal_mulai >= :dari";
    $params[':dari'] = $filter_dari;
}
if (!empty($filter_sampai)) {
    $query .= " AND i.tanggal_selesai <= :sampai";
    $params[':sampai'] = $filter_sampai;
}

$query .= " ORDER BY CASE WHEN i.status = 'pending' THEN 1 ELSE 2 END, i.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$daftar_izin = $stmt->fetchAll();

// Daftar semua karyawan untuk filter dropdown
$users_list = $pdo->query("SELECT id, nama, username FROM users WHERE role = 'karyawan' ORDER BY nama ASC")->fetchAll();

// Statistik Total (hanya untuk karyawan yang aktif/ada)
$stats = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN i.status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN i.status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
    SUM(CASE WHEN i.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak
    FROM pengajuan_izin i
    JOIN users u ON i.user_id = u.id")->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Izin & Cuti Karyawan - Panel Admin</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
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
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="bi bi-file-earmark-check-fill text-warning me-2"></i>Persetujuan Izin & Cuti
                        </h4>
                        <p class="text-muted mb-0">Kelola dan tinjau seluruh permohonan izin, surat sakit dokter, dan cuti karyawan.</p>
                    </div>
                </div>

                <!-- Kartu Statistik -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center">
                            <span class="text-muted small fw-semibold">Total Pengajuan</span>
                            <h3 class="fw-bold text-dark my-1"><?= (int)($stats['total'] ?? 0); ?></h3>
                            <small class="text-secondary"><i class="bi bi-folder-fill me-1"></i>Keseluruhan</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-warning border-4 <?= ($stats['pending'] ?? 0) > 0 ? 'bg-warning-subtle' : ''; ?>">
                            <span class="text-dark small fw-semibold">Butuh Review</span>
                            <h3 class="fw-bold text-warning my-1"><?= (int)($stats['pending'] ?? 0); ?></h3>
                            <small class="text-warning fw-bold"><i class="bi bi-bell-fill me-1"></i>Menunggu Respon</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-success border-4">
                            <span class="text-muted small fw-semibold">Disetujui</span>
                            <h3 class="fw-bold text-success my-1"><?= (int)($stats['disetujui'] ?? 0); ?></h3>
                            <small class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Approved</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-danger border-4">
                            <span class="text-muted small fw-semibold">Ditolak</span>
                            <h3 class="fw-bold text-danger my-1"><?= (int)($stats['ditolak'] ?? 0); ?></h3>
                            <small class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>Rejected</small>
                        </div>
                    </div>
                </div>

                <!-- Form Filter -->
                <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
                    <form method="GET" action="index.php" class="row g-3">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small text-muted fw-semibold">Pilih Karyawan</label>
                            <select name="user_id" class="form-select rounded-3">
                                <option value="">-- Semua Karyawan --</option>
                                <?php foreach ($users_list as $u): ?>
                                    <option value="<?= $u['id']; ?>" <?= $filter_user == $u['id'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($u['nama']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small text-muted fw-semibold">Status Review</label>
                            <select name="status" class="form-select rounded-3">
                                <option value="">-- Semua Status --</option>
                                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : ''; ?>>Pending (Menunggu)</option>
                                <option value="disetujui" <?= $filter_status === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                                <option value="ditolak" <?= $filter_status === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small text-muted fw-semibold">Jenis Pengajuan</label>
                            <select name="jenis" class="form-select rounded-3">
                                <option value="">-- Semua Jenis --</option>
                                <option value="izin" <?= $filter_jenis === 'izin' ? 'selected' : ''; ?>>Izin Keperluan</option>
                                <option value="sakit" <?= $filter_jenis === 'sakit' ? 'selected' : ''; ?>>Sakit</option>
                                <option value="cuti" <?= $filter_jenis === 'cuti' ? 'selected' : ''; ?>>Cuti Kerja</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small text-muted fw-semibold">Dari Tanggal</label>
                            <input type="date" name="dari" class="form-control rounded-3" value="<?= htmlspecialchars($filter_dari); ?>">
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small text-muted fw-semibold">Sampai Tanggal</label>
                            <input type="date" name="sampai" class="form-control rounded-3" value="<?= htmlspecialchars($filter_sampai); ?>">
                        </div>
                        <div class="col-md-1 col-sm-6 d-flex align-items-end gap-1">
                            <button type="submit" class="btn btn-primary rounded-3 w-100" title="Terapkan Filter">
                                <i class="bi bi-funnel-fill"></i>
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary rounded-3" title="Reset Filter">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Table Data Pengajuan Izin -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-list-check me-2 text-warning"></i>Daftar Permohonan Izin & Cuti
                        </h6>
                        <span class="badge bg-light text-dark border"><?= count($daftar_izin); ?> Data Ditemukan</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4" style="width: 50px;">No</th>
                                        <th>Karyawan</th>
                                        <th>Jenis</th>
                                        <th>Periode & Durasi</th>
                                        <th>Alasan / Keterangan</th>
                                        <th>Bukti Surat</th>
                                        <th>Status</th>
                                        <th>Catatan Admin</th>
                                        <th class="text-center pe-4" style="width: 120px;">Aksi Review</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($daftar_izin)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                                Tidak ada permohonan izin/cuti yang sesuai kriteria.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $no = 1;
                                        foreach ($daftar_izin as $row): 
                                            $tgl1 = new DateTime($row['tanggal_mulai']);
                                            $tgl2 = new DateTime($row['tanggal_selesai']);
                                            $durasi = $tgl1->diff($tgl2)->days + 1;

                                            $avatar = !empty($row['user_foto']) && $row['user_foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../../uploads/profile/' . $row['user_foto'])
                                                ? base_url('uploads/profile/' . $row['user_foto'])
                                                : 'https://ui-avatars.com/api/?name=' . urlencode($row['nama']) . '&background=2563eb&color=fff&bold=true';
                                        ?>
                                            <tr class="<?= $row['status'] === 'pending' ? 'table-warning bg-opacity-25' : ''; ?>">
                                                <td class="ps-4 fw-bold text-muted"><?= $no++; ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="<?= $avatar; ?>" alt="<?= htmlspecialchars($row['nama']); ?>" class="rounded-circle object-fit-cover shadow-sm" style="width: 38px; height: 38px;">
                                                        <div>
                                                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']); ?></div>
                                                            <small class="text-muted"><?= htmlspecialchars($row['jabatan'] ?? 'Karyawan'); ?> • <?= htmlspecialchars($row['departemen'] ?? 'Umum'); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($row['jenis'] === 'sakit'): ?>
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">
                                                            <i class="bi bi-heart-pulse-fill me-1"></i>Sakit
                                                        </span>
                                                    <?php elseif ($row['jenis'] === 'cuti'): ?>
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-1 rounded-pill">
                                                            <i class="bi bi-airplane-fill me-1"></i>Cuti
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-1 rounded-pill">
                                                            <i class="bi bi-info-circle-fill me-1"></i>Izin
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= date('d/m/Y', strtotime($row['tanggal_mulai'])); ?> - <?= date('d/m/Y', strtotime($row['tanggal_selesai'])); ?></div>
                                                    <small class="badge bg-light text-dark border"><?= $durasi; ?> Hari</small>
                                                </td>
                                                <td style="max-width: 250px;">
                                                    <div class="text-break"><?= nl2br(htmlspecialchars($row['keterangan'])); ?></div>
                                                    <small class="text-muted" style="font-size: 0.75rem;">Diajukan: <?= date('d/m/Y H:i', strtotime($row['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <?php if (!empty($row['bukti_foto']) && file_exists(__DIR__ . '/../../uploads/izin/' . $row['bukti_foto'])): ?>
                                                        <a href="<?= base_url('uploads/izin/' . $row['bukti_foto']); ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                            <i class="bi bi-image me-1"></i>Lihat Bukti
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Tidak ada</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($row['status'] === 'disetujui'): ?>
                                                        <span class="badge bg-success px-3 py-2 rounded-pill"><i class="bi bi-check-lg me-1"></i>Disetujui</span>
                                                    <?php elseif ($row['status'] === 'ditolak'): ?>
                                                        <span class="badge bg-danger px-3 py-2 rounded-pill"><i class="bi bi-x-lg me-1"></i>Ditolak</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="max-width: 180px;">
                                                    <?php if (!empty($row['catatan_admin'])): ?>
                                                        <small class="text-dark bg-light p-2 rounded d-block border"><?= htmlspecialchars($row['catatan_admin']); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center pe-4">
                                                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalReview<?= $row['id']; ?>">
                                                        <i class="bi bi-pencil-square me-1"></i> Review
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Modal Review Izin -->
                                            <div class="modal fade" id="modalReview<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                        <form action="proses.php" method="POST">
                                                            <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                                            <div class="modal-header bg-dark text-white py-3 px-4">
                                                                <h5 class="modal-title fw-bold">
                                                                    <i class="bi bi-shield-check text-warning me-2"></i>Review Pengajuan Izin
                                                                </h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body p-4 text-start">
                                                                <div class="p-3 bg-light rounded-3 mb-3 border">
                                                                    <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($row['nama']); ?></div>
                                                                    <small class="text-muted d-block"><?= ucfirst($row['jenis']); ?> • <?= date('d M Y', strtotime($row['tanggal_mulai'])); ?> s/d <?= date('d M Y', strtotime($row['tanggal_selesai'])); ?> (<?= $durasi; ?> Hari)</small>
                                                                    <div class="mt-2 small text-secondary">
                                                                        <strong>Alasan:</strong> <?= htmlspecialchars($row['keterangan']); ?>
                                                                    </div>
                                                                </div>

                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Keputusan Status <span class="text-danger">*</span></label>
                                                                    <div class="d-flex gap-3">
                                                                        <div class="form-check">
                                                                            <input class="form-check-input" type="radio" name="status" id="status_setujui_<?= $row['id']; ?>" value="disetujui" <?= $row['status'] === 'disetujui' || $row['status'] === 'pending' ? 'checked' : ''; ?>>
                                                                            <label class="form-check-label fw-bold text-success" for="status_setujui_<?= $row['id']; ?>">
                                                                                <i class="bi bi-check-circle-fill me-1"></i> Disetujui
                                                                            </label>
                                                                        </div>
                                                                        <div class="form-check">
                                                                            <input class="form-check-input" type="radio" name="status" id="status_tolak_<?= $row['id']; ?>" value="ditolak" <?= $row['status'] === 'ditolak' ? 'checked' : ''; ?>>
                                                                            <label class="form-check-label fw-bold text-danger" for="status_tolak_<?= $row['id']; ?>">
                                                                                <i class="bi bi-x-circle-fill me-1"></i> Tolak Pengajuan
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Catatan Admin (Opsional)</label>
                                                                    <textarea name="catatan_admin" class="form-control rounded-3" rows="3" placeholder="Contoh: Disetujui, lekas sembuh / Ditolak karena kuota cuti habis..."><?= htmlspecialchars($row['catatan_admin'] ?? ''); ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer bg-light px-4 py-3">
                                                                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary rounded-pill px-4">
                                                                    <i class="bi bi-save-fill me-1"></i> Simpan Keputusan
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php include __DIR__ . '/../../components/footer.php'; ?>
