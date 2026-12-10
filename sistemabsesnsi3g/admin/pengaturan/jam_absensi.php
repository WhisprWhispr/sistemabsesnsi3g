<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

// Proses Update Jadwal Jam Absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shifts = ['pagi', 'siang', 'pulang'];
    $success = true;

    try {
        $pdo->beginTransaction();

        foreach ($shifts as $s) {
            $mulai   = clean_input($_POST["jam_mulai_{$s}"] ?? '');
            $batas   = clean_input($_POST["jam_batas_{$s}"] ?? '');
            $selesai = clean_input($_POST["jam_selesai_{$s}"] ?? '');

            if (!empty($mulai) && !empty($batas) && !empty($selesai)) {
                $stmt = $pdo->prepare("
                    UPDATE jam_absensi 
                    SET jam_mulai = ?, jam_batas = ?, jam_selesai = ? 
                    WHERE jenis_absensi = ?
                ");
                $stmt->execute([$mulai, $batas, $selesai, $s]);
            }
        }

        $pdo->commit();
        set_flash('success', 'Pengaturan jadwal jam operasional absensi berhasil disimpan.');
    } catch (PDOException $e) {
        $pdo->rollBack();
        set_flash('danger', 'Gagal memperbarui pengaturan jam: ' . $e->getMessage());
    }

    header('Location: ' . base_url('admin/pengaturan/jam_absensi.php'));
    exit;
}

// Ambil data jadwal saat ini
$stmt_jam = $pdo->query("SELECT * FROM jam_absensi ORDER BY id ASC");
$jadwal = $stmt_jam->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Jam Absensi - Panel Admin</title>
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
                            <li><strong>Batas Tepat Waktu:</strong> Jika absen sebelum/sama dengan jam ini $\rightarrow$ Berstatus <strong>Hadir Tepat Waktu (Hijau)</strong>. Jika melewati jam ini $\rightarrow$ Berstatus <strong>Terlambat (Kuning)</strong>.</li>
                            <li><strong>Jam Selesai:</strong> Waktu batas akhir penutupan absensi periode tersebut.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Formulir Pengaturan Jam Shift -->
            <form action="" method="POST">
                <div class="row g-4 mb-4">
                    <!-- Shift 1: Absen Pagi -->
                    <div class="col-lg-4">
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
                                <label class="form-label small fw-semibold">Jam Selesai</label>
                                <input type="time" class="form-control" name="jam_selesai_pagi" value="<?= substr($p['jam_selesai'], 0, 5); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Shift 2: Absen Siang -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 border-top border-4 border-warning">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="card-stat-icon bg-warning-subtle text-warning"><i class="bi bi-brightness-high-fill"></i></div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">2. Absen Siang (Monitoring)</h6>
                                    <small class="text-muted">Presensi tengah hari</small>
                                </div>
                            </div>

                            <?php $s = $jadwal['siang'] ?? ['jam_mulai' => '11:30', 'jam_batas' => '12:30', 'jam_selesai' => '14:00']; ?>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jam Mulai</label>
                                <input type="time" class="form-control" name="jam_mulai_siang" value="<?= substr($s['jam_mulai'], 0, 5); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-success">Batas Tepat Waktu</label>
                                <input type="time" class="form-control border-success" name="jam_batas_siang" value="<?= substr($s['jam_batas'], 0, 5); ?>" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Jam Selesai</label>
                                <input type="time" class="form-control" name="jam_selesai_siang" value="<?= substr($s['jam_selesai'], 0, 5); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Shift 3: Absen Pulang -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 border-top border-4 border-success">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="card-stat-icon bg-success-subtle text-success"><i class="bi bi-moon-stars-fill"></i></div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">3. Absen Pulang</h6>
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
                                <label class="form-label small fw-semibold">Jam Selesai</label>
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

<!-- Footer Component -->
<?php include __DIR__ . '/../../components/footer.php'; ?>
