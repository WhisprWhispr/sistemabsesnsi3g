<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

// Tambah / Update Shift
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_input($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $nama_shift = clean_input($_POST['nama_shift'] ?? '');
    $jam_masuk = clean_input($_POST['jam_masuk'] ?? '');
    $jam_batas_terlambat = clean_input($_POST['jam_batas_terlambat'] ?? '');
    $jam_pulang = clean_input($_POST['jam_pulang'] ?? '');
    $keterangan = clean_input($_POST['keterangan'] ?? '');

    if (empty($nama_shift) || empty($jam_masuk) || empty($jam_batas_terlambat) || empty($jam_pulang)) {
        set_flash('danger', 'Semua kolom jam dan nama shift wajib diisi!');
    } else {
        try {
            if ($action === 'tambah') {
                $stmt = $pdo->prepare("INSERT INTO shift_kerja (nama_shift, jam_masuk, jam_batas_terlambat, jam_pulang, keterangan) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nama_shift, $jam_masuk, $jam_batas_terlambat, $jam_pulang, $keterangan]);
                set_flash('success', 'Shift kerja baru berhasil ditambahkan.');
            } elseif ($action === 'edit' && $id) {
                $stmt = $pdo->prepare("UPDATE shift_kerja SET nama_shift = ?, jam_masuk = ?, jam_batas_terlambat = ?, jam_pulang = ?, keterangan = ? WHERE id = ?");
                $stmt->execute([$nama_shift, $jam_masuk, $jam_batas_terlambat, $jam_pulang, $keterangan, $id]);

                // Jika yang diedit adalah shift utama, otomatis sinkronkan ke jam absensi sistem
                if ($id == 1) {
                    $jadwal_aktif = get_jadwal_absensi();
                    $pagi_selesai = $jadwal_aktif['pagi']['jam_selesai'] ?? '12:00:00';
                    $pulang_selesai = $jadwal_aktif['pulang']['jam_selesai'] ?? '21:00:00';
                    simpan_jadwal_absensi($jam_masuk, $jam_batas_terlambat, $pagi_selesai, $jam_pulang, $jam_pulang, $pulang_selesai);
                }

                set_flash('success', 'Data shift kerja berhasil diperbarui dan jadwal absensi otomatis disinkronkan.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal memproses data: ' . $e->getMessage());
        }
    }
    header('Location: shift.php');
    exit;
}

// Hapus Shift
$hapus_id = filter_input(INPUT_GET, 'hapus', FILTER_VALIDATE_INT);
if ($hapus_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM shift_kerja WHERE id = ?");
        $stmt->execute([$hapus_id]);
        set_flash('success', 'Shift kerja berhasil dihapus.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal menghapus shift: ' . $e->getMessage());
    }
    header('Location: shift.php');
    exit;
}

// Ambil semua shift
$shifts = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM users WHERE shift_id = s.id) as total_user FROM shift_kerja s ORDER BY s.id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Shift Kerja - Panel Admin</title>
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
                            <i class="bi bi-clock-history text-primary me-2"></i>Master Shift Kerja Karyawan
                        </h4>
                        <p class="text-muted mb-0">Kelola jadwal shift kerja harian untuk karyawan dan departemen.</p>
                    </div>
                    <button type="button" class="btn btn-primary px-4 py-2 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalTambahShift">
                        <i class="bi bi-plus-circle-fill me-2"></i>Tambah Shift Baru
                    </button>
                </div>

                <!-- Info Alert -->
                <div class="alert alert-info border-0 rounded-4 shadow-sm mb-4">
                    <div class="d-flex gap-2">
                        <i class="bi bi-info-circle-fill fs-5 text-primary"></i>
                        <div>
                            <strong>Pengaturan Jam Shift Karyawan:</strong>
                            <div class="small text-secondary">
                                Setiap karyawan dapat dihubungkan ke salah satu shift kerja di menu <strong>Data Karyawan</strong>. Waktu keterlambatan dihitung otomatis dari jam batas toleransi shift masing-masing.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daftar Shift Card/Table -->
                <div class="row g-4 mb-4">
                    <?php foreach ($shifts as $s): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white border-top border-4 border-primary">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($s['nama_shift']); ?></h5>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">
                                            <i class="bi bi-people-fill me-1"></i><?= $s['total_user']; ?> Karyawan
                                        </span>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light rounded-circle" type="button" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                                            <li>
                                                <button class="dropdown-item text-primary" data-bs-toggle="modal" data-bs-target="#modalEditShift<?= $s['id']; ?>">
                                                    <i class="bi bi-pencil-square me-2"></i>Edit Shift
                                                </button>
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-danger" href="shift.php?hapus=<?= $s['id']; ?>" onclick="return confirm('Hapus shift <?= htmlspecialchars($s['nama_shift']); ?>?')">
                                                    <i class="bi bi-trash me-2"></i>Hapus Shift
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="bg-light p-3 rounded-3 mb-3">
                                    <div class="d-flex justify-content-between small mb-2">
                                        <span class="text-muted"><i class="bi bi-box-arrow-in-right text-success me-1"></i> Jam Masuk:</span>
                                        <strong class="text-dark font-monospace"><?= substr($s['jam_masuk'], 0, 5); ?> WIB</strong>
                                    </div>
                                    <div class="d-flex justify-content-between small mb-2">
                                        <span class="text-muted"><i class="bi bi-exclamation-circle text-warning me-1"></i> Batas Telat:</span>
                                        <strong class="text-warning font-monospace"><?= substr($s['jam_batas_terlambat'], 0, 5); ?> WIB</strong>
                                    </div>
                                    <div class="d-flex justify-content-between small">
                                        <span class="text-muted"><i class="bi bi-box-arrow-right text-danger me-1"></i> Jam Pulang:</span>
                                        <strong class="text-dark font-monospace"><?= substr($s['jam_pulang'], 0, 5); ?> WIB</strong>
                                    </div>
                                </div>

                                <p class="text-muted small mb-0 mt-auto">
                                    <i class="bi bi-card-text me-1"></i><?= htmlspecialchars($s['keterangan'] ?? 'Tidak ada keterangan.'); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Modal Edit Shift -->
                        <div class="modal fade" id="modalEditShift<?= $s['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                    <form action="shift.php" method="POST">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $s['id']; ?>">
                                        <div class="modal-header bg-primary text-white py-3 px-4">
                                            <h5 class="modal-title fw-bold">
                                                <i class="bi bi-pencil-square me-2"></i>Edit Shift Kerja
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Nama Shift <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control rounded-3" name="nama_shift" value="<?= htmlspecialchars($s['nama_shift']); ?>" required>
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-4">
                                                    <label class="form-label small fw-semibold">Jam Masuk</label>
                                                    <input type="time" class="form-control form-control-sm rounded-3" name="jam_masuk" value="<?= substr($s['jam_masuk'], 0, 5); ?>" required>
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label small fw-semibold text-warning">Batas Telat</label>
                                                    <input type="time" class="form-control form-control-sm rounded-3 border-warning" name="jam_batas_terlambat" value="<?= substr($s['jam_batas_terlambat'], 0, 5); ?>" required>
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label small fw-semibold">Jam Pulang</label>
                                                    <input type="time" class="form-control form-control-sm rounded-3" name="jam_pulang" value="<?= substr($s['jam_pulang'], 0, 5); ?>" required>
                                                </div>
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Keterangan Shift</label>
                                                <input type="text" class="form-control rounded-3" name="keterangan" value="<?= htmlspecialchars($s['keterangan'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Modal Tambah Shift -->
                <div class="modal fade" id="modalTambahShift" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                            <form action="shift.php" method="POST">
                                <input type="hidden" name="action" value="tambah">
                                <div class="modal-header bg-primary text-white py-3 px-4">
                                    <h5 class="modal-title fw-bold">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah Shift Kerja Baru
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Shift <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control rounded-3" name="nama_shift" placeholder="Contoh: Shift Pagi / Shift Reguler" required>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-4">
                                            <label class="form-label small fw-semibold">Jam Masuk</label>
                                            <input type="time" class="form-control form-control-sm rounded-3" name="jam_masuk" value="08:00" required>
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small fw-semibold text-warning">Batas Telat</label>
                                            <input type="time" class="form-control form-control-sm rounded-3 border-warning" name="jam_batas_terlambat" value="08:15" required>
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small fw-semibold">Jam Pulang</label>
                                            <input type="time" class="form-control form-control-sm rounded-3" name="jam_pulang" value="17:00" required>
                                        </div>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label fw-semibold">Keterangan Shift</label>
                                        <input type="text" class="form-control rounded-3" name="keterangan" placeholder="Contoh: Shift operasional normal staff administrasi">
                                    </div>
                                </div>
                                <div class="modal-footer bg-light px-4 py-3">
                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary rounded-pill px-4">Tambahkan Shift</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            <?php include __DIR__ . '/../../components/footer.php'; ?>
