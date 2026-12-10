<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

// Ambil data lokasi saat ini
$stmt_office = $pdo->query("SELECT * FROM lokasi_kantor ORDER BY id ASC LIMIT 1");
$office = $stmt_office->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lokasi = clean_input($_POST['nama_lokasi'] ?? 'Kantor Pusat');
    $latitude    = clean_input($_POST['latitude'] ?? '-6.17539240');
    $longitude   = clean_input($_POST['longitude'] ?? '106.82715280');
    $radius      = (int) ($_POST['radius'] ?? 100);

    if (empty($nama_lokasi) || empty($latitude) || empty($longitude) || $radius <= 0) {
        set_flash('danger', 'Semua kolom lokasi dan radius wajib diisi dengan benar.');
    } else {
        try {
            if ($office) {
                $stmt = $pdo->prepare("UPDATE lokasi_kantor SET nama_lokasi = ?, latitude = ?, longitude = ?, radius = ? WHERE id = ?");
                $stmt->execute([$nama_lokasi, $latitude, $longitude, $radius, $office['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO lokasi_kantor (nama_lokasi, latitude, longitude, radius) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_lokasi, $latitude, $longitude, $radius]);
            }
            set_flash('success', 'Pengaturan lokasi kantor dan radius presensi berhasil diperbarui.');
            header('Location: ' . base_url('admin/pengaturan/lokasi_kantor.php'));
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal memperbarui lokasi kantor: ' . $e->getMessage());
        }
    }
}

$lat_val = $office ? $office['latitude'] : -6.17539240;
$lng_val = $office ? $office['longitude'] : 106.82715280;
$radius_val = $office ? $office['radius'] : 100;
$nama_val = $office ? $office['nama_lokasi'] : 'Kantor Pusat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Lokasi & Radius - Panel Admin</title>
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
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-building-fill text-primary me-2"></i> Pengaturan Lokasi & Radius Kantor</h4>
                    <p class="text-muted mb-0">Tentukan titik koordinat kantor acuan dan jarak radius presensi valid</p>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm shadow-sm" onclick="setOfficeToMyGPS()">
                        <i class="bi bi-crosshair me-1"></i> Gunakan Posisi GPS Saya
                    </button>
                </div>
            </div>

            <form action="" method="POST">
                <div class="row g-4">
                    <!-- Form Koordinat & Radius -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-sliders me-2 text-primary"></i> Data Titik Kantor</h6>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Nama Kantor / Lokasi <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nama_lokasi" id="inputNamaLokasi" value="<?= htmlspecialchars($nama_val); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Latitude <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control font-monospace" name="latitude" id="inputLat" value="<?= htmlspecialchars($lat_val); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Longitude <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control font-monospace" name="longitude" id="inputLng" value="<?= htmlspecialchars($lng_val); ?>" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-semibold d-flex justify-content-between">
                                        <span>Radius Valid (Meter) <span class="text-danger">*</span></span>
                                        <span class="badge bg-primary" id="radiusBadge"><?= $radius_val; ?> m</span>
                                    </label>
                                    <input type="range" class="form-range" id="inputRadiusRange" min="20" max="1000" step="10" value="<?= $radius_val; ?>" oninput="updateRadiusFromRange(this.value)">
                                    <input type="number" class="form-control" name="radius" id="inputRadiusNum" min="10" max="10000" value="<?= $radius_val; ?>" oninput="updateRadiusFromNum(this.value)" required>
                                    <small class="text-muted mt-1 d-block">Jarak maksimal absensi yang diizinkan sistem.</small>
                                </div>
                            </div>

                            <div class="pt-3 border-top">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
                                    <i class="bi bi-save me-1"></i> Simpan Lokasi Kantor
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Peta Interaktif Point Picker -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-pin-map-fill text-danger me-2"></i> Klik atau Geser Pin di Peta</h6>
                                <small class="text-muted">Klik pada peta untuk mengubah koordinat</small>
                            </div>

                            <div id="pickerMap" class="map-container shadow-sm border" style="height: 420px;"></div>
                        </div>
                    </div>
                </div>
            </form>

<script>
    let pickerMap, pickerMarker, pickerCircle;
    let currentLat = <?= (float)$lat_val; ?>;
    let currentLng = <?= (float)$lng_val; ?>;
    let currentRadius = <?= (int)$radius_val; ?>;

    document.addEventListener('DOMContentLoaded', () => {
        // Inisialisasi peta picker
        pickerMap = L.map('pickerMap').setView([currentLat, currentLng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(pickerMap);

        const officeIcon = L.divIcon({
            className: 'custom-map-icon',
            html: `<div style="background-color:#2563eb; color:white; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid white;"><i class="bi bi-building-fill" style="font-size:18px;"></i></div>`,
            iconSize: [36, 36],
            iconAnchor: [18, 18]
        });

        // Marker draggable
        pickerMarker = L.marker([currentLat, currentLng], { icon: officeIcon, draggable: true }).addTo(pickerMap);
        pickerCircle = L.circle([currentLat, currentLng], {
            color: '#2563eb',
            fillColor: '#3b82f6',
            fillOpacity: 0.18,
            radius: currentRadius
        }).addTo(pickerMap);

        // Event saat marker digeser (drag)
        pickerMarker.on('dragend', function (e) {
            const pos = e.target.getLatLng();
            updateCoordinates(pos.lat, pos.lng);
        });

        // Event saat peta diklik
        pickerMap.on('click', function (e) {
            updateCoordinates(e.latlng.lat, e.latlng.lng);
        });
    });

    function updateCoordinates(lat, lng) {
        currentLat = lat;
        currentLng = lng;
        document.getElementById('inputLat').value = lat.toFixed(8);
        document.getElementById('inputLng').value = lng.toFixed(8);

        pickerMarker.setLatLng([lat, lng]);
        pickerCircle.setLatLng([lat, lng]);
    }

    function updateRadiusFromRange(val) {
        currentRadius = parseInt(val);
        document.getElementById('inputRadiusNum').value = currentRadius;
        document.getElementById('radiusBadge').innerText = currentRadius + ' m';
        if (pickerCircle) pickerCircle.setRadius(currentRadius);
    }

    function updateRadiusFromNum(val) {
        currentRadius = parseInt(val) || 100;
        document.getElementById('inputRadiusRange').value = currentRadius;
        document.getElementById('radiusBadge').innerText = currentRadius + ' m';
        if (pickerCircle) pickerCircle.setRadius(currentRadius);
    }

    function setOfficeToMyGPS() {
        dapatkanLokasiGPS(
            (coords) => {
                updateCoordinates(coords.latitude, coords.longitude);
                pickerMap.setView([coords.latitude, coords.longitude], 17);
                alert('Koordinat kantor berhasil disesuaikan dengan posisi GPS Anda saat ini.');
            },
            (err) => {
                alert(err);
            }
        );
    }
</script>

<?php include __DIR__ . '/../../components/footer.php'; ?>
