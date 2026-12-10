<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

$filter_tgl = clean_input($_GET['tgl'] ?? date('Y-m-d'));

//(Universitas Potensi Utama)
$stmt_office = $pdo->query("SELECT * FROM lokasi_kantor ORDER BY id ASC LIMIT 1");
$office = $stmt_office->fetch();
$office_lat = $office ? (float)$office['latitude'] : 3.63750000;
$office_lng = $office ? (float)$office['longitude'] : 98.67950000;
$office_radius = $office ? (int)$office['radius'] : 100;
$office_name = $office ? $office['nama_lokasi'] : 'Universitas Potensi Utama (Jl. K.L. Yos Sudarso Km. 6,5 No. 3-A, Tanjung Mulia)';


// Ambil seluruh titik absensi yang memiliki latitude & longitude pada tanggal ini
$stmt_points = $pdo->prepare("
    SELECT a.*, u.nama, u.username, u.foto as foto_profil
    FROM absensi a
    JOIN users u ON a.user_id = u.id
    WHERE a.tanggal = ? AND a.latitude IS NOT NULL AND a.longitude IS NOT NULL
");
$stmt_points->execute([$filter_tgl]);
$points = $stmt_points->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Titik Absensi Karyawan - Panel Admin</title>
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
    <!-- Sidebar Admin -->
    <?php include __DIR__ . '/../../components/sidebar_admin.php'; ?>

    <div class="app-main">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/../../components/navbar.php'; ?>

        <div class="content-body">
            
            <?php include __DIR__ . '/../../components/alert.php'; ?>

            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-geo-alt-fill text-danger me-2"></i> Peta Persebaran Titik Presensi</h4>
                    <p class="text-muted mb-0">Visualisasi lokasi geografis seluruh karyawan saat melakukan absensi</p>
                </div>
                <!-- Filter Tanggal -->
                <form action="" method="GET" class="d-flex gap-2">
                    <input type="date" class="form-control form-control-sm" name="tgl" value="<?= htmlspecialchars($filter_tgl); ?>">
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-search me-1"></i> Tampilkan</button>
                </form>
            </div>

            <!-- Card Ringkasan Titik Peta -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted fw-bold">TOTAL TITIK GPS TEREKAM</small>
                        <h4 class="fw-bold text-dark mb-0"><?= count($points); ?> Titik Koordinat</h4>
                        <small class="text-secondary">Tanggal: <?= date('d F Y', strtotime($filter_tgl)); ?></small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted fw-bold">TITIK KANTOR ACUAN</small>
                        <h6 class="fw-bold text-dark mb-0"><?= htmlspecialchars($office_name); ?></h6>
                        <small class="text-primary">Radius: <?= $office_radius; ?> Meter</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <small class="text-muted fw-bold">KETERANGAN WARNA MARKER</small>
                        <div class="small mt-1">
                            <span class="badge bg-success me-1">Hijau: Hadir Tepat Waktu</span>
                            <span class="badge bg-warning text-dark">Kuning: Terlambat</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Container Peta Leaflet -->
            <div class="card border-0 shadow-sm rounded-4 p-2 p-md-3 mb-4">
                <div id="allAttendanceMap" class="map-container shadow-sm border" style="min-height: 320px; height: 50vh; max-height: 520px;"></div>
            </div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const OFFICE_LAT = <?= json_encode($office_lat); ?>;
        const OFFICE_LNG = <?= json_encode($office_lng); ?>;
        const OFFICE_RADIUS = <?= json_encode($office_radius); ?>;
        const OFFICE_NAME = <?= json_encode($office_name); ?>;

        const pointsData = <?= json_encode($points); ?>;

        // Inisialisasi peta
        const map = initAttendanceMap('allAttendanceMap', OFFICE_LAT, OFFICE_LNG, OFFICE_RADIUS, OFFICE_NAME);

        const markersGroup = [officeMarker, officeCircle];

        // Loop untuk menambahkan pin absensi setiap karyawan
        pointsData.forEach(p => {
            const userLat = parseFloat(p.latitude);
            const userLng = parseFloat(p.longitude);
            const userColor = p.status === 'hadir' ? '#10b981' : '#f59e0b';

            const userIcon = L.divIcon({
                className: 'custom-map-icon',
                html: `<div style="background-color:${userColor}; color:white; width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid white;"><i class="bi bi-person-fill" style="font-size:16px;"></i></div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            let fotoHtml = '';
            if (p.foto) {
                fotoHtml = `<div class="mt-2"><img src="<?= base_url('uploads/absensi/'); ?>${p.foto}" style="width:100%; max-height:90px; object-fit:cover; border-radius:6px;"></div>`;
            }

            const popupContent = `
                <div style="min-width:180px;">
                    <strong style="font-size:0.95rem; color:#1e293b;">${p.nama}</strong><br>
                    <span style="font-size:0.8rem; color:#64748b;">Shift: <b>${p.jenis_absensi.toUpperCase()}</b> (${p.jenis_kerja.toUpperCase()})</span><br>
                    <span style="font-size:0.8rem; color:#64748b;">Jam: <b>${p.jam_absen} WIB</b></span><br>
                    <span style="font-size:0.8rem; color:#64748b;">Jarak: <b>${p.jarak ? p.jarak + ' m' : '-'}</b></span><br>
                    <span class="badge" style="background:${userColor}; color:white; font-size:0.75rem; margin-top:4px;">${p.status.toUpperCase()}</span>
                    ${fotoHtml}
                </div>
            `;

            const m = L.marker([userLat, userLng], { icon: userIcon })
                .addTo(map)
                .bindPopup(popupContent);

            markersGroup.push(m);
        });

        if (pointsData.length > 0) {
            const group = new L.featureGroup(markersGroup);
            map.fitBounds(group.getBounds().pad(0.15));
        }
    });
</script>

<?php include __DIR__ . '/../../components/footer.php'; ?>
