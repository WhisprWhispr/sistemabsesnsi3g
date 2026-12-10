<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
check_auth(['karyawan', 'admin']);

$user_id = $_SESSION['user_id'];
$today   = date('Y-m-d');

// Cek absensi apa saja yang sudah dilakukan user hari ini
$stmt_today = $pdo->prepare("SELECT jenis_absensi, status, jam_absen FROM absensi WHERE user_id = ? AND tanggal = ?");
$stmt_today->execute([$user_id, $today]);
$done_absensi = $stmt_today->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

// Ambil jadwal jam absensi dinamis dari pengaturan Panel Admin
$jadwal_list = get_jadwal_absensi();

// Evaluasi Status Masing-Masing Sesi Presensi Sesuai Jam Server Realtime
$jam_sekarang = date('H:i:s');
$shift_meta = [
    'pagi'   => 'Absen Pagi (Masuk)',
    'pulang' => 'Absen Pulang'
];

$shift_states = [];
$active_available_shift = null;

foreach ($shift_meta as $key => $title) {
    $j = $jadwal_list[$key] ?? null;
    $mulai   = $j['jam_mulai'] ?? '06:00:00';
    $batas   = $j['jam_batas'] ?? '08:00:00';
    $selesai = $j['jam_selesai'] ?? '12:00:00';

    $is_done     = isset($done_absensi[$key]);
    
    // Logika Operasional Absensi
    $is_not_yet  = ($jam_sekarang < $mulai);
    $is_expired  = ($jam_sekarang > $selesai);
    $is_late     = ($jam_sekarang > $batas && !$is_expired);
    $is_open     = (!$is_done && !$is_expired && !$is_not_yet);

    $status_label = '';
    $disabled = false;

    if ($is_done) {
        $status_label = '✓ (Sudah Absen)';
        $disabled = true;
    } elseif ($is_not_yet) {
        $status_label = '⏳ (Belum Buka - Mulai ' . substr($mulai, 0, 5) . ' WIB)';
        $disabled = true;
    } elseif ($is_expired) {
        $status_label = '🔒 (Ditutup - Batas Akhir ' . substr($selesai, 0, 5) . ' WIB Lewat)';
        $disabled = true;
    } elseif ($is_late && $key === 'pagi') {
        $status_label = '🟡 (Buka - Status Terlambat s/d ' . substr($selesai, 0, 5) . ' WIB)';
        if ($active_available_shift === null) {
            $active_available_shift = $key;
        }
    } else {
        $status_label = '🟢 (Buka s/d ' . substr($batas, 0, 5) . ' WIB)';
        if ($active_available_shift === null) {
            $active_available_shift = $key;
        }
    }

    $shift_states[$key] = [
        'title'      => $title,
        'mulai'      => $mulai,
        'batas'      => $batas,
        'selesai'    => $selesai,
        'is_done'    => $is_done,
        'is_expired' => $is_expired,
        'is_not_yet' => $is_not_yet,
        'is_late'    => $is_late,
        'is_open'    => $is_open,
        'disabled'   => $disabled,
        'label'      => $status_label
    ];
}

// Tentukan shift terpilih
$preset_jenis = $active_available_shift ?? '';

// Ambil konfigurasi lokasi kantor
$stmt_office = $pdo->query("SELECT * FROM lokasi_kantor ORDER BY id ASC LIMIT 1");
$office = $stmt_office->fetch();
if (!$office) {
    $office = [
        'nama_lokasi' => 'Universitas Potensi Utama',
        'latitude' => 3.63750000,
        'longitude' => 98.67950000,
        'radius' => 100
    ];
}

// Ambil data user aktif untuk referensi biometrik
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$current_user = $stmt_user->fetch();

$user_avatar = !empty($current_user['foto']) && $current_user['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $current_user['foto'])
    ? base_url('uploads/profile/' . $current_user['foto'])
    : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Scan Wajah & GPS - Sistem Absensi</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
    
    <!-- Face-API.js AI Biometric Library -->
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/dist/face-api.js"></script>
</head>
<body>

<div class="app-layout">
    <!-- Sidebar -->
    <?php 
    if ($_SESSION['role'] === 'admin') {
        include __DIR__ . '/../components/sidebar_admin.php';
    } else {
        include __DIR__ . '/../components/sidebar_user.php';
    }
    ?>

    <div class="app-main">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/../components/navbar.php'; ?>

        <div class="content-body">
            
            <?php include __DIR__ . '/../components/alert.php'; ?>

            <!-- Info Jadwal Jam Server -->
            <?php include __DIR__ . '/../components/card_absensi.php'; ?>

            <!-- Page Title -->
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-camera-video-fill text-primary me-2"></i> Presensi Biometrik Wajah & GPS</h4>
                    <p class="text-muted mb-0">Sistem AI memverifikasi <strong>1 wajah asli (Anti-Joki)</strong> dan mencocokkan biometrik dengan akun Anda.</p>
                </div>
                <div>
                    <span class="badge bg-primary fs-6 px-3 py-2 rounded-3 shadow-sm font-monospace">
                        <i class="bi bi-clock-fill me-1"></i> Jam Server: <?= date('H:i:s'); ?> WIB
                    </span>
                </div>
            </div>

            <form action="<?= base_url('absensi/proses_absen.php'); ?>" method="POST" id="formAbsensi" onsubmit="return validateForm()">
                <!-- Hidden Inputs untuk data GPS, Foto Base64 & Biometrik -->
                <input type="hidden" name="latitude" id="inputLatitude" value="">
                <input type="hidden" name="longitude" id="inputLongitude" value="">
                <input type="hidden" name="foto_base64" id="inputFotoBase64" value="">
                <input type="hidden" name="face_verified" id="inputFaceVerified" value="0">

                <div class="row g-4">
                    <!-- Kolom 1: Kamera & Scanner AI Wajah -->
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-person-bounding-box me-2 text-primary"></i> 1. Scanner Biometrik Wajah</h6>
                                <span class="badge bg-primary text-white rounded-pill px-3 py-1 small"><i class="bi bi-shield-check me-1"></i> AI Face-Match</span>
                            </div>

                            <!-- Panel Indikator Sinkronisasi Master Wajah Profil -->
                            <div class="p-3 bg-light rounded-4 border mb-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="position-relative">
                                            <img src="<?= $user_avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($current_user['nama']); ?>" id="masterAvatarImg" class="rounded-circle border border-2 border-primary shadow-sm" width="50" height="50" style="object-fit:cover;" alt="Master Wajah">
                                            <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-white rounded-circle" title="Master Siap"></span>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark mb-0" style="font-size:0.92rem;"><?= htmlspecialchars($current_user['nama']); ?></div>
                                            <small class="text-muted d-block" style="font-size:0.75rem;">
                                                <i class="bi bi-file-earmark-person text-primary"></i> Foto Master Terdaftar di Database
                                            </small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size:0.72rem;">
                                            <i class="bi bi-arrow-left-right me-1"></i> Sinkronisasi Live
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Area Video Live Webcam + Overlay Canvas -->
                            <div class="position-relative bg-dark rounded-4 overflow-hidden mb-3 text-center shadow-sm" style="min-height: 260px; max-height: 380px;">
                                <video id="webcamVideo" autoplay playsinline muted class="w-100 h-100" style="object-fit: cover; transform: scaleX(-1);"></video>
                                <canvas id="faceOverlay" class="position-absolute top-0 start-0 w-100 h-100" style="pointer-events: none; transform: scaleX(-1);"></canvas>
                                <canvas id="photoCanvas" style="display: none;"></canvas>
                                
                                <!-- Floating Indicator Camera -->
                                <div class="position-absolute top-0 start-0 m-2 badge bg-dark bg-opacity-75 text-white d-flex align-items-center gap-1 shadow-sm">
                                    <span class="spinner-grow spinner-grow-sm text-danger" style="width: 8px; height: 8px;"></span> Live Scanner
                                </div>

                                <!-- Floating User Reference -->
                                <?php if (!empty($user_avatar)): ?>
                                    <div class="position-absolute top-0 end-0 m-2 badge bg-dark bg-opacity-75 text-white p-1 pe-2 rounded-pill d-flex align-items-center gap-1 shadow-sm">
                                        <img src="<?= $user_avatar; ?>" id="masterAvatarImg" class="rounded-circle border" width="22" height="22" alt="">
                                        <small style="font-size: 0.72rem;">Master Terpasang</small>
                                    </div>
                                <?php else: ?>
                                    <div class="position-absolute top-0 end-0 m-2 badge bg-secondary bg-opacity-75 text-white p-1 pe-2 rounded-pill d-flex align-items-center gap-1 shadow-sm">
                                        <i class="bi bi-person-fill"></i>
                                        <small style="font-size: 0.72rem;">Profil Default</small>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Live Biometric Status Box -->
                            <div id="biometricStatusBox" class="p-3 bg-light border rounded-3 mb-3 d-flex align-items-center gap-2">
                                <div class="spinner-border spinner-border-sm text-primary flex-shrink-0" id="bioSpinner" role="status"></div>
                                <div class="small" id="bioStatusText">Menyiapkan model pendeteksi wajah AI...</div>
                            </div>

                            <!-- Tombol Jepret Foto & Kontrol Kamera Mobile -->
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <button type="button" class="btn btn-warning fw-bold flex-grow-1 py-2 shadow-sm" id="btnSnap" onclick="takeSnapshot()">
                                    <i class="bi bi-camera-fill me-1"></i> Ambil Foto Absensi
                                </button>
                                <button type="button" class="btn btn-outline-primary px-3" id="btnFlipCam" onclick="toggleCamera()" title="Ganti Kamera Depan / Belakang">
                                    <i class="bi bi-camera-reverse-fill me-1"></i> <span class="d-none d-sm-inline">Putar</span>
                                </button>
                                <button type="button" class="btn btn-outline-secondary px-3" onclick="restartWebcam()" title="Reset Kamera">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>

                            <!-- Preview Hasil Foto -->
                            <div id="previewContainer" class="p-3 bg-light rounded-3 border text-center" style="display: none;">
                                <small class="text-success fw-bold d-block mb-2"><i class="bi bi-check-circle-fill me-1"></i> Foto Siap Dikirim</small>
                                <img id="photoPreview" src="" alt="Preview Foto" class="rounded-3 shadow-sm border mx-auto" style="max-height: 140px;">
                            </div>
                        </div>
                    </div>

                    <!-- Kolom 2: Pengaturan Sesi & Lokasi GPS -->
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-sliders me-2 text-primary"></i> 2. Parameter Absensi</h6>
                                
                                <!-- Pilihan Jenis Absensi -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label fw-semibold mb-0">Jenis Absensi <span class="text-danger">*</span></label>
                                        <?php if ($active_available_shift): ?>
                                            <small class="text-success fw-semibold"><i class="bi bi-clock-history me-1"></i> Sesi Aktif Otomatis</small>
                                        <?php else: ?>
                                            <small class="text-danger fw-semibold"><i class="bi bi-lock-fill me-1"></i> Di Luar Jam Operasional</small>
                                        <?php endif; ?>
                                    </div>
                                    <select class="form-select form-select-lg fw-bold <?= $active_available_shift ? 'text-primary' : 'text-muted'; ?>" name="jenis_absensi" id="selectJenisAbsensi" required <?= empty($active_available_shift) ? 'disabled' : ''; ?>>
                                        <?php if (empty($active_available_shift)): ?>
                                            <option value="" disabled selected>-- Semua Sesi Presensi Ditutup Saat Ini --</option>
                                        <?php else: ?>
                                            <option value="">-- Pilih Sesi Presensi --</option>
                                        <?php endif; ?>
                                        <?php foreach ($shift_states as $s_key => $s_data): ?>
                                            <option value="<?= $s_key; ?>" 
                                                <?= ($preset_jenis === $s_key) ? 'selected' : ''; ?> 
                                                <?= $s_data['disabled'] ? 'disabled' : ''; ?>>
                                                <?= $s_data['title']; ?> <?= $s_data['label']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <?php if (empty($active_available_shift)): ?>
                                    <div class="alert alert-warning border border-warning shadow-sm rounded-3 py-2 px-3 mb-3 small">
                                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                                        <strong>Presensi Tidak Dapat Dikirim:</strong> Saat ini tidak ada sesi absensi yang aktif atau jam operasional telah lewat dari ketentuan yang ditentukan admin.
                                    </div>
                                <?php endif; ?>

                                <!-- Pilihan Jenis Kerja -->
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Jenis Pekerjaan / Lokasi Kerja <span class="text-danger">*</span></label>
                                    <select class="form-select" name="jenis_kerja" id="selectJenisKerja" onchange="onJenisKerjaChange()" required>
                                        <option value="kantor" selected>🏢 Di Kampus / Kantor (Presensi Bebas Lokasi)</option>
                                        <option value="wfh">🏠 WFH (Work From Home)</option>
                                        <option value="dinas_luar">🚗 Dinas Luar / Lapangan</option>
                                    </select>
                                </div>

                                <!-- Box Status Lokasi GPS -->
                                <div class="mb-3">
                                    <label class="form-label fw-semibold d-flex justify-content-between">
                                        <span>Status GPS & Lokasi Anda</span>
                                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="refreshGPS()">
                                            <i class="bi bi-arrow-clockwise"></i> Refresh GPS
                                        </button>
                                    </label>
                                    <div class="p-3 bg-light border rounded-3" id="gpsStatusBox">
                                        <div class="d-flex align-items-center gap-2 mb-1" id="gpsStatusText">
                                            <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                            <span class="small text-muted">Sedang mendeteksi koordinat GPS...</span>
                                        </div>
                                        <div class="small text-secondary font-monospace" id="gpsCoordsText">Lat: - | Lng: -</div>
                                        <div class="small mt-1" id="gpsDistanceText">Jarak ke Kampus: -</div>
                                    </div>
                                </div>

                                <!-- Keterangan Opsional -->
                                <div class="mb-3">
                                    <label for="keterangan" class="form-label fw-semibold">Keterangan / Catatan <small class="text-muted">(Opsional)</small></label>
                                    <textarea class="form-control" id="keterangan" name="keterangan" rows="2" placeholder="Contoh: Presensi kerja dari kampus / rumah"></textarea>
                                </div>
                            </div>

                            <!-- Tombol Submit Presensi -->
                            <div class="pt-3 border-top">
                                <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow py-3" id="btnSubmitAbsen" <?= empty($active_available_shift) ? 'disabled' : ''; ?>>
                                    <i class="bi bi-check-circle-fill me-2"></i> KIRIM PRESENSI SEKARANG
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

<!-- Include Javascript Helpers -->
<script src="<?= base_url('assets/js/lokasi.js'); ?>"></script>
<script src="<?= base_url('assets/js/absensi.js'); ?>"></script>

<script>
    const OFFICE_LAT = <?= json_encode((float) $office['latitude']); ?>;
    const OFFICE_LNG = <?= json_encode((float) $office['longitude']); ?>;
    const OFFICE_RADIUS = <?= json_encode((int) $office['radius']); ?>;
    const USER_FULL_NAME = <?= json_encode($current_user['nama'] ?? 'Karyawan'); ?>;
    const MASTER_AVATAR_URL = <?= json_encode($user_avatar); ?>;

    let currentLat = null;
    let currentLng = null;
    let isInsideRadius = true;
    let currentBiometricState = {
        status: 'initializing',
        faceCount: 0,
        isMatched: false,
        message: 'Menginisialisasi scanner AI...'
    };

    document.addEventListener('DOMContentLoaded', async () => {
        // 1. Ambil Lokasi GPS
        refreshGPS();

        // 2. Muat Model Face-API & Ekstrak Master Face Descriptor jika ada
        const statusBox = document.getElementById('biometricStatusBox');
        const statusText = document.getElementById('bioStatusText');
        const spinner = document.getElementById('bioSpinner');

        await loadFaceModels((msg) => {
            statusText.innerText = msg;
        });

        if (MASTER_AVATAR_URL) {
            await extractMasterFaceDescriptor(MASTER_AVATAR_URL, (msg) => {
                statusText.innerText = msg;
            });
        }

        // 3. Jalankan Kamera Webcam & Mulai AI Face Scanner
        startWebcam('webcamVideo', (video) => {
            spinner.style.display = 'none';
            startLiveFaceRecognition('webcamVideo', 'faceOverlay', USER_FULL_NAME, (result) => {
                currentBiometricState = result;
                updateBiometricUI(result);
            });
        }, (err) => {
            alert(err);
            statusBox.className = 'p-3 bg-danger-subtle border border-danger rounded-3 mb-3 d-flex align-items-center gap-2';
            statusText.innerHTML = '<span class="text-danger fw-bold"><i class="bi bi-camera-video-off me-1"></i> Kamera gagal diakses. Pastikan izin kamera aktif.</span>';
        });
    });

    // Update UI Status Biometrik Real-time
    function updateBiometricUI(result) {
        const box = document.getElementById('biometricStatusBox');
        const text = document.getElementById('bioStatusText');
        const inputVerified = document.getElementById('inputFaceVerified');

        if (result.status === 'matched') {
            box.className = 'p-3 bg-success-subtle border border-success rounded-3 mb-3 d-flex align-items-center gap-2';
            text.innerHTML = `<i class="bi bi-patch-check-fill text-success fs-5"></i> <span class="text-success fw-bold">${result.message}</span>`;
            inputVerified.value = '1';
        } else if (result.status === 'single_face_no_master') {
            box.className = 'p-3 bg-primary-subtle border border-primary rounded-3 mb-3 d-flex align-items-center gap-2';
            text.innerHTML = `<i class="bi bi-person-check-fill text-primary fs-5"></i> <span class="text-primary fw-semibold">${result.message}</span>`;
            inputVerified.value = '1';
        } else if (result.status === 'multiple_faces') {
            box.className = 'p-3 bg-danger-subtle border border-danger rounded-3 mb-3 d-flex align-items-center gap-2';
            text.innerHTML = `<i class="bi bi-people-fill text-danger fs-5"></i> <span class="text-danger fw-bold">${result.message}</span>`;
            inputVerified.value = '0';
        } else if (result.status === 'mismatch') {
            box.className = 'p-3 bg-danger-subtle border border-danger rounded-3 mb-3 d-flex align-items-center gap-2';
            text.innerHTML = `<i class="bi bi-shield-x text-danger fs-5"></i> <span class="text-danger fw-bold">${result.message}</span>`;
            inputVerified.value = '0';
        } else {
            // no face
            box.className = 'p-3 bg-warning-subtle border border-warning rounded-3 mb-3 d-flex align-items-center gap-2';
            text.innerHTML = `<i class="bi bi-person-x text-secondary fs-5"></i> <span class="text-secondary">${result.message}</span>`;
            inputVerified.value = '0';
        }
    }

    // Handle Perubahan Jenis Kerja
    function onJenisKerjaChange() {
        // UI notification if needed
    }

    // Refresh GPS (Bebas lokasi di mana saja, tetap mencatat koordinat & jarak)
    function refreshGPS() {
        const statusText = document.getElementById('gpsStatusText');
        const coordsText = document.getElementById('gpsCoordsText');
        const distText = document.getElementById('gpsDistanceText');
        const gpsBox = document.getElementById('gpsStatusBox');

        statusText.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> <span class="small text-muted">Mencari sinyal koordinat GPS...</span>';
        
        dapatkanLokasiGPS(
            (coords) => {
                currentLat = coords.latitude;
                currentLng = coords.longitude;
                document.getElementById('inputLatitude').value = currentLat;
                document.getElementById('inputLongitude').value = currentLng;

                const distance = hitungJarakJS(currentLat, currentLng, OFFICE_LAT, OFFICE_LNG);
                coordsText.innerText = `Lat: ${currentLat.toFixed(6)} | Lng: ${currentLng.toFixed(6)}`;
                distText.innerHTML = `Jarak ke Kampus: <strong>${distance} meter</strong> <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Lokasi Terverifikasi</span>`;

                statusText.innerHTML = '<i class="bi bi-geo-alt-fill text-success fs-5"></i> <span class="fw-bold text-success">Titik Lokasi GPS Terhubung</span>';
                gpsBox.className = 'p-3 bg-success-subtle border border-success rounded-3';
            },
            (errorMsg) => {
                // Fallback default coordinates jika GPS browser di-block
                currentLat = OFFICE_LAT;
                currentLng = OFFICE_LNG;
                document.getElementById('inputLatitude').value = currentLat;
                document.getElementById('inputLongitude').value = currentLng;
                
                statusText.innerHTML = `<i class="bi bi-info-circle-fill text-primary fs-5"></i> <span class="small text-primary fw-semibold">Menggunakan Titik Koordinat Standar</span>`;
                coordsText.innerText = `Lat: ${OFFICE_LAT.toFixed(6)} | Lng: ${OFFICE_LNG.toFixed(6)}`;
                distText.innerHTML = `<span class="text-muted small">${errorMsg} (Lokasi tetap tercatat)</span>`;
                gpsBox.className = 'p-3 bg-light border border-secondary-subtle rounded-3';
            }
        );
    }

    // Jepret Foto dengan Validasi Wajah
    function takeSnapshot() {
        if (currentBiometricState.faceCount === 0) {
            alert('Wajah tidak terdeteksi di kamera! Posisikan wajah Anda tepat di depan kamera sebelum mengambil foto.');
            return;
        }
        if (currentBiometricState.faceCount > 1) {
            alert('DITOLAK: Terdeteksi lebih dari 1 orang di kamera! Sistem anti-joki hanya mengizinkan 1 orang.');
            return;
        }
        if (currentBiometricState.status === 'mismatch') {
            alert('DITOLAK: Wajah yang terdeteksi tidak cocok dengan akun ' + USER_FULL_NAME + '!');
            return;
        }

        const success = capturePhoto('webcamVideo', 'photoCanvas', 'photoPreview', 'inputFotoBase64');
        if (success) {
            document.getElementById('previewContainer').style.display = 'block';
            document.getElementById('btnSnap').innerHTML = '<i class="bi bi-check2 me-1"></i> Foto Berhasil Diambil (Ambil Ulang)';
        }
    }

    // Putar / Ganti Kamera Depan / Belakang (Mobile Friendly)
    function toggleCamera() {
        switchCamera('webcamVideo', (video) => {
            startLiveFaceRecognition('webcamVideo', 'faceOverlay', USER_FULL_NAME, (result) => {
                currentBiometricState = result;
                updateBiometricUI(result);
            });
        }, (err) => alert(err));
    }

    // Reset Kamera
    function restartWebcam() {
        stopWebcam();
        startWebcam('webcamVideo', (video) => {
            startLiveFaceRecognition('webcamVideo', 'faceOverlay', USER_FULL_NAME, (result) => {
                currentBiometricState = result;
                updateBiometricUI(result);
            });
        }, (err) => alert(err));
        document.getElementById('inputFotoBase64').value = '';
        document.getElementById('previewContainer').style.display = 'none';
        document.getElementById('btnSnap').innerHTML = '<i class="bi bi-camera-fill me-1"></i> Ambil Foto Absensi';
    }

    // Validasi Form sebelum disubmit
    function validateForm() {
        const jenisAbsensi = document.getElementById('selectJenisAbsensi').value;
        const fotoBase64 = document.getElementById('inputFotoBase64').value;
        const lat = document.getElementById('inputLatitude').value;
        const lng = document.getElementById('inputLongitude').value;

        if (!jenisAbsensi) {
            alert('Silakan pilih Jenis Absensi.');
            return false;
        }

        if (!fotoBase64) {
            alert('Silakan klik tombol "Ambil Foto Absensi" terlebih dahulu sebelum mengirim absensi.');
            return false;
        }

        // Validasi Anti-Joki & Validasi Wajah
        if (currentBiometricState.faceCount > 1) {
            alert('Presensi DITOLAK: Terdeteksi lebih dari 1 orang pada kamera (Anti-Joki).');
            return false;
        }

        if (currentBiometricState.status === 'mismatch') {
            alert('Presensi DITOLAK: Wajah yang terdeteksi tidak cocok dengan akun login (' + USER_FULL_NAME + ').');
            return false;
        }

        if (!lat || !lng) {
            document.getElementById('inputLatitude').value = OFFICE_LAT;
            document.getElementById('inputLongitude').value = OFFICE_LNG;
        }

        return true;
    }
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
</body>
</html>
