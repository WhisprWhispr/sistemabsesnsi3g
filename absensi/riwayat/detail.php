<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth(['karyawan', 'admin']);

$user_id = $_SESSION['user_id'];
$absensi_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Ambil data absensi (pastikan jika role karyawan hanya bisa membuka datanya sendiri)
if ($_SESSION['role'] === 'admin') {
    $stmt = $pdo->prepare("SELECT a.*, u.nama, u.username, u.email FROM absensi a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
    $stmt->execute([$absensi_id]);
} else {
    $stmt = $pdo->prepare("SELECT a.*, u.nama, u.username, u.email FROM absensi a JOIN users u ON a.user_id = u.id WHERE a.id = ? AND a.user_id = ?");
    $stmt->execute([$absensi_id, $user_id]);
}

$absen = $stmt->fetch();

if (!$absen) {
    set_flash('danger', 'Data detail absensi tidak ditemukan atau Anda tidak memiliki akses.');
    header('Location: ' . base_url('absensi/riwayat/index.php'));
    exit;
}

// Ambil data kantor
$stmt_office = $pdo->query("SELECT * FROM lokasi_kantor ORDER BY id ASC LIMIT 1");
$office = $stmt_office->fetch();
$office_lat = $office ? (float) $office['latitude'] : -6.17539240;
$office_lng = $office ? (float) $office['longitude'] : 106.82715280;
$office_radius = $office ? (int) $office['radius'] : 100;
$office_name = $office ? $office['nama_lokasi'] : 'Kantor Pusat';

$foto_absen = !empty($absen['foto']) && file_exists(__DIR__ . '/../../uploads/absensi/' . $absen['foto'])
    ? base_url('uploads/absensi/' . $absen['foto'])
    : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Presensi #<?= $absen['id']; ?> - Sistem Absensi</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
    
    <!-- Maps Assets -->
    <?php include __DIR__ . '/../../components/maps.php'; ?>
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

            <!-- Page Title -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-file-earmark-person text-primary me-2"></i> Rincian Detail Presensi</h4>
                    <p class="text-muted mb-0">ID Transaksi: <strong>#ABS-<?= str_pad($absen['id'], 5, '0', STR_PAD_LEFT); ?></strong></p>
                </div>
                <div>
                    <a href="<?= ($_SESSION['role'] === 'admin') ? base_url('admin/absensi/index.php') : base_url('absensi/riwayat/index.php'); ?>" class="btn btn-outline-secondary shadow-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <!-- Kolom Kiri: Foto Bukti & Ringkasan Status -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 text-center p-4 mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Foto Bukti Kehadiran</h6>
                        
                        <?php if ($foto_absen): ?>
                            <div class="position-relative d-inline-block mb-3">
                                <img src="<?= $foto_absen; ?>" alt="Bukti Foto" class="img-fluid rounded-4 shadow-sm border" style="max-height: 280px; width: 100%; object-fit: cover;">
                            </div>
                            <a href="<?= $foto_absen; ?>" target="_blank" class="btn btn-sm btn-light border text-primary">
                                <i class="bi bi-arrows-fullscreen me-1"></i> Buka Foto Ukuran Penuh
                            </a>
                        <?php else: ?>
                            <div class="p-5 bg-light rounded-4 border text-muted">
                                <i class="bi bi-image fs-1 d-block mb-2"></i>
                                Tidak ada foto bukti yang terlampir.
                            </div>
                        <?php endif; ?>

                        <div class="mt-4 pt-3 border-top text-start">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Status Verifikasi:</span>
                                <span class="badge badge-<?= $absen['status']; ?> text-capitalize px-3 py-2 fs-6">
                                    <i class="bi bi-check-circle-fill me-1"></i> <?= $absen['status']; ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Jenis Shift:</span>
                                <span class="fw-bold text-dark text-capitalize"><?= $absen['jenis_absensi']; ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Perangkat (Device Information) -->
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-laptop me-2 text-primary"></i> Data Perangkat (Device Info)</h6>
                        
                        <div class="mb-3">
                            <small class="text-muted d-block fw-semibold">Sistem Operasi & Browser:</small>
                            <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($absen['device_info'] ?? 'Tidak diketahui'); ?></span>
                        </div>

                        <div class="mb-0">
                            <small class="text-muted d-block fw-semibold">User Agent String:</small>
                            <div class="p-2 bg-light rounded border text-secondary font-monospace" style="font-size: 0.75rem; word-break: break-all;">
                                <?= htmlspecialchars($absen['user_agent'] ?? '-'); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Detail Waktu, Lokasi GPS & Maps -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-3 mb-3"><i class="bi bi-info-circle text-primary me-2"></i> Parameter Transaksi Presensi</h6>
                        
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="text-muted small fw-semibold">Nama Karyawan</label>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($absen['nama']); ?> (@<?= htmlspecialchars($absen['username']); ?>)</div>
                            </div>

                            <div class="col-sm-6">
                                <label class="text-muted small fw-semibold">Tanggal Absen</label>
                                <div class="fw-bold text-dark"><?= date('l, d F Y', strtotime($absen['tanggal'])); ?></div>
                            </div>

                            <div class="col-sm-6">
                                <label class="text-muted small fw-semibold">Waktu Server (WIB)</label>
                                <div class="fw-bold font-monospace text-primary fs-5"><?= date('H:i:s', strtotime($absen['jam_absen'])); ?> WIB</div>
                            </div>

                            <div class="col-sm-6">
                                <label class="text-muted small fw-semibold">Jenis Pekerjaan</label>
                                <div>
                                    <span class="badge bg-info-subtle text-info border text-uppercase px-2 py-1">
                                        <?= str_replace('_', ' ', $absen['jenis_kerja']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="text-muted small fw-semibold">Koordinat GPS Pengguna</label>
                                <div class="font-monospace text-secondary">
                                    <?= ($absen['latitude'] !== null && $absen['longitude'] !== null) ? "{$absen['latitude']}, {$absen['longitude']}" : 'Tidak terekam'; ?>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="text-muted small fw-semibold">Jarak ke Kantor</label>
                                <div class="fw-bold text-dark">
                                    <?= ($absen['jarak'] !== null) ? number_format($absen['jarak'], 1) . ' Meter (Batas: ' . $office_radius . 'm)' : '-'; ?>
                                </div>
                            </div>

                            <?php if (!empty($absen['keterangan'])): ?>
                            <div class="col-12">
                                <label class="text-muted small fw-semibold">Catatan / Keterangan</label>
                                <div class="p-2 bg-light rounded border text-dark"><?= nl2br(htmlspecialchars($absen['keterangan'])); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Peta Titik Koordinat Presensi -->
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-geo-alt-fill text-danger me-2"></i> Peta Posisi Saat Absen</h6>
                            <span class="badge bg-light text-secondary border">OpenStreetMap / Leaflet</span>
                        </div>
                        
                        <?php if ($absen['latitude'] !== null && $absen['longitude'] !== null): ?>
                            <div id="detailMap" class="map-container shadow-sm border" style="height: 320px;"></div>
                        <?php else: ?>
                            <div class="p-4 bg-light rounded-3 text-center text-muted border">
                                <i class="bi bi-geo-alt-slash fs-2 d-block mb-1"></i>
                                Absensi ini tidak memiliki data koordinat GPS yang terekam.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

<?php if ($absen['latitude'] !== null && $absen['longitude'] !== null): ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const OFFICE_LAT = <?= json_encode($office_lat); ?>;
        const OFFICE_LNG = <?= json_encode($office_lng); ?>;
        const OFFICE_RADIUS = <?= json_encode($office_radius); ?>;
        const OFFICE_NAME = <?= json_encode($office_name); ?>;

        const USER_LAT = <?= json_encode((float) $absen['latitude']); ?>;
        const USER_LNG = <?= json_encode((float) $absen['longitude']); ?>;

        // Inisialisasi peta
        initAttendanceMap('detailMap', OFFICE_LAT, OFFICE_LNG, OFFICE_RADIUS, OFFICE_NAME);
        updateUserPositionOnMap(USER_LAT, USER_LNG, OFFICE_LAT, OFFICE_LNG, OFFICE_RADIUS);
    });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../components/footer.php'; ?>
