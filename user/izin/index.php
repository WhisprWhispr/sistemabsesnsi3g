<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['karyawan', 'admin']);

$user_id = $_SESSION['user_id'];
$nama_user = $_SESSION['nama'];

// Filter status
$filter_status = clean_input($_GET['status'] ?? '');
$query = "SELECT * FROM pengajuan_izin WHERE user_id = :user_id";
$params = [':user_id' => $user_id];

if (!empty($filter_status) && in_array($filter_status, ['pending', 'disetujui', 'ditolak'])) {
    $query .= " AND status = :status";
    $params[':status'] = $filter_status;
}
$query .= " ORDER BY id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$daftar_izin = $stmt->fetchAll();

// Statistik
$stat_stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak
    FROM pengajuan_izin WHERE user_id = :uid");
$stat_stmt->execute([':uid' => $user_id]);
$stats = $stat_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Izin / Sakit / Cuti - Sistem Absensi</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body class="bg-light">
    <div class="app-layout">
        <?php 
        if ($_SESSION['role'] === 'admin') {
            include __DIR__ . '/../../components/sidebar_admin.php';
        } else {
            include __DIR__ . '/../../components/sidebar_user.php';
        }
        ?>

        <div class="app-main">
            <?php include __DIR__ . '/../../components/navbar.php'; ?>

            <div class="content-body">
                <?php include __DIR__ . '/../../components/alert.php'; ?>

                <!-- Header Halaman -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="bi bi-file-earmark-medical-fill text-primary me-2"></i>Pengajuan Izin & Cuti
                        </h4>
                        <p class="text-muted mb-0">Kelola dan ajukan permohonan Izin, Sakit, atau Cuti kerja Anda.</p>
                    </div>
                    <button type="button" class="btn btn-primary px-4 py-2 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalAjukanIzin">
                        <i class="bi bi-plus-circle-fill me-2"></i>Buat Pengajuan Baru
                    </button>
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
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-warning border-4">
                            <span class="text-muted small fw-semibold">Menunggu Review</span>
                            <h3 class="fw-bold text-warning my-1"><?= (int)($stats['pending'] ?? 0); ?></h3>
                            <small class="text-warning"><i class="bi bi-hourglass-split me-1"></i>Pending</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-success border-4">
                            <span class="text-muted small fw-semibold">Disetujui</span>
                            <h3 class="fw-bold text-success my-1"><?= (int)($stats['disetujui'] ?? 0); ?></h3>
                            <small class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Diterima</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center border-start border-danger border-4">
                            <span class="text-muted small fw-semibold">Ditolak</span>
                            <h3 class="fw-bold text-danger my-1"><?= (int)($stats['ditolak'] ?? 0); ?></h3>
                            <small class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>Tidak Disetujui</small>
                        </div>
                    </div>
                </div>

                <!-- Filter & Data Table -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                    <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-secondary">
                            <i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Pengajuan Saya
                        </h6>
                        <div class="d-flex gap-2">
                            <a href="index.php" class="btn btn-sm <?= empty($filter_status) ? 'btn-primary' : 'btn-outline-secondary'; ?> rounded-pill">Semua</a>
                            <a href="index.php?status=pending" class="btn btn-sm <?= $filter_status === 'pending' ? 'btn-warning text-white' : 'btn-outline-warning'; ?> rounded-pill">Pending</a>
                            <a href="index.php?status=disetujui" class="btn btn-sm <?= $filter_status === 'disetujui' ? 'btn-success text-white' : 'btn-outline-success'; ?> rounded-pill">Disetujui</a>
                            <a href="index.php?status=ditolak" class="btn btn-sm <?= $filter_status === 'ditolak' ? 'btn-danger text-white' : 'btn-outline-danger'; ?> rounded-pill">Ditolak</a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4" style="width: 50px;">No</th>
                                        <th>Jenis</th>
                                        <th>Periode Tanggal</th>
                                        <th>Durasi</th>
                                        <th>Keterangan / Alasan</th>
                                        <th>Bukti / Surat</th>
                                        <th>Status</th>
                                        <th>Catatan Admin</th>
                                        <th class="text-center pe-4" style="width: 120px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($daftar_izin)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                                Belum ada data pengajuan izin/cuti.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $no = 1;
                                        foreach ($daftar_izin as $row): 
                                            $tgl1 = new DateTime($row['tanggal_mulai']);
                                            $tgl2 = new DateTime($row['tanggal_selesai']);
                                            $durasi = $tgl1->diff($tgl2)->days + 1;
                                        ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-muted"><?= $no++; ?></td>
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
                                                    <div class="fw-bold text-dark"><?= date('d M Y', strtotime($row['tanggal_mulai'])); ?></div>
                                                    <small class="text-muted">s/d <?= date('d M Y', strtotime($row['tanggal_selesai'])); ?></small>
                                                </td>
                                                <td><span class="badge bg-light text-dark border"><?= $durasi; ?> Hari</span></td>
                                                <td style="max-width: 250px;">
                                                    <div class="text-truncate" title="<?= htmlspecialchars($row['keterangan']); ?>">
                                                        <?= htmlspecialchars($row['keterangan']); ?>
                                                    </div>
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
                                                    <?php if ($row['status'] === 'pending'): ?>
                                                        <a href="hapus.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Batalkan pengajuan izin ini?')">
                                                            <i class="bi bi-trash me-1"></i> Batalkan
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted small"><i class="bi bi-lock-fill"></i> Terkunci</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal Form Ajukan Izin -->
                <div class="modal fade" id="modalAjukanIzin" tabindex="-1" aria-labelledby="modalAjukanIzinLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                            <form action="proses.php" method="POST" enctype="multipart/form-data">
                                <div class="modal-header bg-primary text-white py-3 px-4">
                                    <h5 class="modal-title fw-bold" id="modalAjukanIzinLabel">
                                        <i class="bi bi-pencil-square me-2"></i>Form Pengajuan Izin / Sakit / Cuti
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <div class="alert alert-info border-0 rounded-3 small">
                                        <i class="bi bi-info-circle-fill me-1"></i>
                                        Pastikan data dan tanggal pengajuan sudah benar. Jika sakit, harap sertakan foto surat keterangan dokter.
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-semibold">Jenis Pengajuan <span class="text-danger">*</span></label>
                                            <div class="d-flex flex-wrap gap-2 gap-sm-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="jenis" id="jenis_izin" value="izin" checked>
                                                    <label class="form-check-label fw-medium" for="jenis_izin">
                                                        <i class="bi bi-info-circle text-warning me-1"></i> Izin Keperluan
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="jenis" id="jenis_sakit" value="sakit">
                                                    <label class="form-check-label fw-medium" for="jenis_sakit">
                                                        <i class="bi bi-heart-pulse text-danger me-1"></i> Sakit
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="jenis" id="jenis_cuti" value="cuti">
                                                    <label class="form-check-label fw-medium" for="jenis_cuti">
                                                        <i class="bi bi-airplane text-info me-1"></i> Cuti Tahunan / Khusus
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="tanggal_mulai" class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control rounded-3" id="tanggal_mulai" name="tanggal_mulai" value="<?= date('Y-m-d'); ?>" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="tanggal_selesai" class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control rounded-3" id="tanggal_selesai" name="tanggal_selesai" value="<?= date('Y-m-d'); ?>" required>
                                        </div>

                                        <div class="col-md-12">
                                            <label for="keterangan" class="form-label fw-semibold">Keterangan / Alasan Lengkap <span class="text-danger">*</span></label>
                                            <textarea class="form-control rounded-3" id="keterangan" name="keterangan" rows="3" placeholder="Jelaskan alasan izin / sakit / cuti secara jelas..." required></textarea>
                                        </div>

                                        <div class="col-md-12">
                                            <label for="bukti_foto" class="form-label fw-semibold">Upload Bukti Dokumen / Surat Dokter (Opsional)</label>
                                            <input type="file" class="form-control rounded-3" id="bukti_foto" name="bukti_foto" accept="image/*,application/pdf">
                                            <small class="text-muted d-block mt-1">Format diperbolehkan: JPG, PNG, JPEG, PDF (Maks. 3MB)</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light px-4 py-3">
                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                                        <i class="bi bi-send-fill me-1"></i> Kirim Pengajuan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            <?php include __DIR__ . '/../../components/footer.php'; ?>
