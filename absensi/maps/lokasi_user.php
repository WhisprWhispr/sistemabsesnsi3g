<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth(['karyawan', 'admin']);

// Ambil konfigurasi lokasi kantor aktif dari database
$stmt_office = $pdo->query("SELECT * FROM lokasi_kantor ORDER BY id ASC LIMIT 1");
$office = $stmt_office->fetch();

if (!$office) {
    // Fallback jika belum diset
    $office = [
        'nama_lokasi' => 'Kantor Pusat',
        'latitude' => -6.17539240,
        'longitude' => 106.82715280,
        'radius' => 100
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta & Lokasi Presensi - Sistem Absensi</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
    
    <!-- Leaflet & Maps Assets -->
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

            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-geo-alt-fill text-danger me-2"></i> Peta Lokasi & Radius Kantor</h4>
                    <p class="text-muted mb-0">Cek posisi GPS Anda dan jarak menuju area kantor sebelum melakukan absensi</p>
                </div>
                <div>
                    <button class="btn btn-primary fw-semibold shadow-sm" id="btnDetectGPS" onclick="detectGPS()">
                        <i class="bi bi-crosshair me-1"></i> Deteksi Posisi Saya
                    </button>
                </div>
            </div>

            <!-- Kartu Status GPS & Info Jarak -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div class="card-stat-icon bg-primary-subtle text-primary">
                                <i class="bi bi-building"></i>
                            </div>
                            <div>
                                <small class="text-muted fw-bold">KANTOR TUJUAN</small>
                                <h6 class="fw-bold text-dark mb-0"><?= htmlspecialchars($office['nama_lokasi']); ?></h6>
                                <small class="text-secondary">Radius: <strong><?= $office['radius']; ?> Meter</strong></small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div class="card-stat-icon bg-info-subtle text-info">
                                <i class="bi bi-pin-map-fill"></i>
                            </div>
                            <div>
                                <small class="text-muted fw-bold">JARAK KE KANTOR</small>
                                <h6 class="fw-bold text-dark mb-0" id="distanceText">Mendeteksi...</h6>
                                <small class="text-muted" id="accuracyText">Akurasi GPS: -</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                        <div class="d-flex align-items-center gap-3">
                            <div class="card-stat-icon bg-light text-secondary" id="statusIcon">
                                <i class="bi bi-shield-slash"></i>
                            </div>
                            <div>
                                <small class="text-muted fw-bold">STATUS RADIUS</small>
                                <h6 class="fw-bold text-dark mb-0" id="statusRadiusText">Menunggu GPS...</h6>
                                <small class="text-muted" id="statusDescText">Klik 'Deteksi Posisi'</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Peta Leaflet Interaktif -->
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
                <div id="mapUser" class="map-container shadow-sm border"></div>
            </div>

            <!-- Catatan Teknis / Bantuan -->
            <div class="alert alert-light border shadow-sm rounded-3">
                <div class="d-flex gap-2">
                    <i class="bi bi-info-circle-fill text-primary fs-5 mt-1"></i>
                    <div>
                        <strong class="d-block text-dark">Informasi Penggunaan GPS Geolocation:</strong>
                        <ul class="mb-0 small text-muted ps-3">
                            <li>Pastikan Anda memberikan izin akses lokasi saat browser meminta izin (<em>Allow Location Access</em>).</li>
                            <li>Pada lingkungan produksi, browser modern mengharuskan koneksi <strong>HTTPS</strong> untuk mengakses Geolocation API secara penuh.</li>
                            <li>Jika Anda memilih jenis kerja <strong>Di Kantor</strong>, posisi Anda wajib berada dalam lingkaran radius kantor berwarna biru.</li>
                        </ul>
                    </div>
                </div>
            </div>

<script>
    const OFFICE_LAT = <?= json_encode((float) $office['latitude']); ?>;
    const OFFICE_LNG = <?= json_encode((float) $office['longitude']); ?>;
    const OFFICE_RADIUS = <?= json_encode((int) $office['radius']); ?>;
    const OFFICE_NAME = <?= json_encode($office['nama_lokasi']); ?>;

    // 1. Inisialisasi peta pertama kali
    document.addEventListener('DOMContentLoaded', () => {
        initAttendanceMap('mapUser', OFFICE_LAT, OFFICE_LNG, OFFICE_RADIUS, OFFICE_NAME);
        // Otomatis minta deteksi lokasi saat halaman dibuka
        detectGPS();
    });

    // 2. Fungsi deteksi GPS
    function detectGPS() {
        const btn = document.getElementById('btnDetectGPS');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mencari Koordinat...';

        document.getElementById('distanceText').innerText = 'Mencari sinyal GPS...';
        document.getElementById('statusRadiusText').innerText = 'Sedang mengecek...';

        dapatkanLokasiGPS(
            (coords) => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-crosshair me-1"></i> Deteksi Posisi Saya';

                // Tampilkan pada peta & hitung jarak
                const result = updateUserPositionOnMap(coords.latitude, coords.longitude, OFFICE_LAT, OFFICE_LNG, OFFICE_RADIUS);

                document.getElementById('distanceText').innerText = result.distance + ' Meter';
                document.getElementById('accuracyText').innerText = 'Akurasi GPS: ±' + Math.round(coords.accuracy) + ' meter';

                const statusRadiusText = document.getElementById('statusRadiusText');
                const statusDescText = document.getElementById('statusDescText');
                const statusIcon = document.getElementById('statusIcon');

                if (result.isInsideRadius) {
                    statusRadiusText.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> DALAM RADIUS</span>';
                    statusDescText.innerText = 'Anda memenuhi syarat absensi di kantor.';
                    statusIcon.className = 'card-stat-icon bg-success-subtle text-success';
                } else {
                    statusRadiusText.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i> DI LUAR RADIUS</span>';
                    statusDescText.innerText = 'Anda berjarak ' + (result.distance - OFFICE_RADIUS).toFixed(0) + 'm di luar radius.';
                    statusIcon.className = 'card-stat-icon bg-danger-subtle text-danger';
                }
            },
            (errorMsg) => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-crosshair me-1"></i> Coba Lagi';
                alert(errorMsg);
                document.getElementById('distanceText').innerText = 'Gagal Deteksi';
                document.getElementById('statusRadiusText').innerText = 'GPS Dinonaktifkan';
                document.getElementById('statusDescText').innerText = 'Mohon aktifkan izin GPS browser.';
            }
        );
    }
</script>

<?php include __DIR__ . '/../../components/footer.php'; ?>
