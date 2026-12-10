<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

// Proses Update Jadwal Jam Absensi dari Panel Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pagi_mulai   = clean_input($_POST["jam_mulai_pagi"] ?? '06:00');
    $pagi_batas   = clean_input($_POST["jam_batas_pagi"] ?? '08:00');
    $pagi_selesai = clean_input($_POST["jam_selesai_pagi"] ?? '12:00');

    $pulang_mulai   = clean_input($_POST["jam_mulai_pulang"] ?? '16:00');
    $pulang_batas   = clean_input($_POST["jam_batas_pulang"] ?? '17:00');
    $pulang_selesai = clean_input($_POST["jam_selesai_pulang"] ?? '21:00');

    try {
        $saved = simpan_jadwal_absensi($pagi_mulai, $pagi_batas, $pagi_selesai, $pulang_mulai, $pulang_batas, $pulang_selesai);
        
        catat_log('Ubah Jam Absensi', 'Pengaturan', "Admin mengubah jadwal absensi: Pagi ({$pagi_mulai} - {$pagi_batas} - {$pagi_selesai}) & Pulang ({$pulang_mulai} - {$pulang_batas} - {$pulang_selesai}).");

        set_flash('success', '<strong>Pengaturan jam absensi berhasil disimpan!</strong> Jadwal absensi otomatis langsung berubah dan aktif seketika di seluruh sistem.');
    } catch (Exception $e) {
        set_flash('danger', 'Gagal memperbarui pengaturan jam: ' . $e->getMessage());
    }

    header('Location: ' . base_url('admin/pengaturan/jam_absensi.php'));
    exit;
}

// Ambil data jadwal aktif saat ini secara dinamis (langsung mencerminkan pengaturan panel admin)
$jadwal = get_jadwal_absensi();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Jam Absensi - Panel Admin</title>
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
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-clock-fill text-warning me-2"></i> Pengaturan Jam Absensi</h4>
                    <p class="text-muted mb-0">Atur rentang jam operasional shift dan batas toleransi tepat waktu</p>
                </div>
                <div>
                    <span class="badge bg-primary fs-6 px-3 py-2 rounded-3 shadow-sm font-monospace">
                        <i class="bi bi-clock-history me-1"></i> Waktu Server: <?= date('H:i:s'); ?> WIB
                    </span>
                </div>
            </div>

            <!-- Petunjuk Pengaturan Jam -->
            <div class="alert alert-info border shadow-sm rounded-3 mb-4">
                <div class="d-flex gap-2">
                    <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
                    <div class="small">
                        <strong>Ketentuan Logika Waktu Server:</strong>
                        <ul class="mb-0 ps-3">
                            <li><strong>Jam Mulai:</strong> Waktu paling awal absensi periode tersebut dapat diterima oleh sistem.</li>
                            <li><strong>Batas Tepat Waktu:</strong> Absen sebelum/sama dengan jam ini &rarr; Berstatus <strong>Hadir Tepat Waktu (Hijau)</strong>. Jika melewati jam ini s/d Jam Selesai &rarr; Karyawan tetap bisa absen dan berstatus <strong>Terlambat (Kuning)</strong>.</li>
                            <li><strong>Jam Selesai:</strong> Waktu batas akhir mutlak penutupan absensi (lewat dari jam ini baru ditutup).</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Preset Cepat Pengaturan Jam -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white p-3">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div>
                        <strong class="text-dark"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Preset Cepat Instan:</strong>
                        <div class="small text-muted">Klik salah satu tombol untuk mengisi jam secara otomatis sesuai kebutuhan operasional / tes.</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="applyPreset('normal')">
                            <i class="bi bi-building me-1"></i> Jam Normal Kantor
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="applyPreset('test_buka')">
                            <i class="bi bi-play-circle-fill me-1"></i> Buka Sekarang (Tes Absen)
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="applyPreset('24jam')">
                            <i class="bi bi-infinity me-1"></i> Buka 24 Jam
                        </button>
                    </div>
                </div>
            </div>

            <!-- Formulir Pengaturan Jam Shift -->
            <form action="" method="POST">
                <div class="row g-4 mb-4">
                    <!-- Shift 1: Absen Pagi -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 border-top border-4 border-primary">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="card-stat-icon bg-primary-subtle text-primary"><i class="bi bi-sun-fill"></i></div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">1. Absen Pagi (Masuk)</h6>
                                    <small class="text-muted">Presensi kedatangan</small>
                                </div>
                            </div>

                            <?php $p = $jadwal['pagi'] ?? ['jam_mulai' => '06:00', 'jam_batas' => '08:00', 'jam_selesai' => '10:00']; ?>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jam Mulai</label>
                                <input type="time" class="form-control" name="jam_mulai_pagi" value="<?= substr($p['jam_mulai'], 0, 5); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-success">Batas Tepat Waktu</label>
                                <input type="time" class="form-control border-success" name="jam_batas_pagi" value="<?= substr($p['jam_batas'], 0, 5); ?>" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Jam Selesai (Batas Akhir Absen)</label>
                                <input type="time" class="form-control" name="jam_selesai_pagi" value="<?= substr($p['jam_selesai'], 0, 5); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Shift 2: Absen Pulang -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 border-top border-4 border-success">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="card-stat-icon bg-success-subtle text-success"><i class="bi bi-moon-stars-fill"></i></div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">2. Absen Pulang</h6>
                                    <small class="text-muted">Presensi kepulangan</small>
                                </div>
                            </div>

                            <?php $plg = $jadwal['pulang'] ?? ['jam_mulai' => '16:00', 'jam_batas' => '17:00', 'jam_selesai' => '20:00']; ?>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jam Mulai</label>
                                <input type="time" class="form-control" name="jam_mulai_pulang" value="<?= substr($plg['jam_mulai'], 0, 5); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-success">Batas Tepat Waktu</label>
                                <input type="time" class="form-control border-success" name="jam_batas_pulang" value="<?= substr($plg['jam_batas'], 0, 5); ?>" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Jam Selesai (Batas Akhir Absen)</label>
                                <input type="time" class="form-control" name="jam_selesai_pulang" value="<?= substr($plg['jam_selesai'], 0, 5); ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2 shadow-sm">
                        <i class="bi bi-save me-1"></i> Simpan Pengaturan Jam
                    </button>
                </div>
            </form>

<script>
function applyPreset(mode) {
    const inputPagiMulai = document.querySelector('input[name="jam_mulai_pagi"]');
    const inputPagiBatas = document.querySelector('input[name="jam_batas_pagi"]');
    const inputPagiSelesai = document.querySelector('input[name="jam_selesai_pagi"]');

    const inputPulangMulai = document.querySelector('input[name="jam_mulai_pulang"]');
    const inputPulangBatas = document.querySelector('input[name="jam_batas_pulang"]');
    const inputPulangSelesai = document.querySelector('input[name="jam_selesai_pulang"]');

    if (mode === 'normal') {
        inputPagiMulai.value = '06:00';
        inputPagiBatas.value = '08:00';
        inputPagiSelesai.value = '12:00';

        inputPulangMulai.value = '16:00';
        inputPulangBatas.value = '17:00';
        inputPulangSelesai.value = '21:00';
    } else if (mode === 'test_buka') {
        // Mode Buka Sekarang untuk Pengujian Langsung
        inputPagiMulai.value = '00:00';
        inputPagiBatas.value = '23:00';
        inputPagiSelesai.value = '23:59';

        inputPulangMulai.value = '00:00';
        inputPulangBatas.value = '23:00';
        inputPulangSelesai.value = '23:59';
    } else if (mode === '24jam') {
        inputPagiMulai.value = '00:00';
        inputPagiBatas.value = '12:00';
        inputPagiSelesai.value = '23:59';

        inputPulangMulai.value = '00:00';
        inputPulangBatas.value = '18:00';
        inputPulangSelesai.value = '23:59';
    }
}
</script>

<!-- Footer Component -->
<?php include __DIR__ . '/../../components/footer.php'; ?>
