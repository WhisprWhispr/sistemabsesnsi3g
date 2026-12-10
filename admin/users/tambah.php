<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

// Ambil data shift untuk dropdown
$shifts = $pdo->query("SELECT * FROM shift_kerja ORDER BY id ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nik          = clean_input($_POST['nik'] ?? '');
    $nama         = clean_input($_POST['nama'] ?? '');
    $username     = clean_input($_POST['username'] ?? '');
    $email        = clean_input($_POST['email'] ?? '');
    $no_wa        = clean_input($_POST['no_wa'] ?? '');
    $password     = $_POST['password'] ?? '';
    $role         = clean_input($_POST['role'] ?? 'karyawan');
    $jabatan      = clean_input($_POST['jabatan'] ?? 'Staff');
    $departemen   = clean_input($_POST['departemen'] ?? 'Teknologi Informasi');
    $status_kerja = clean_input($_POST['status_kerja'] ?? 'Tetap');
    $shift_id     = filter_input(INPUT_POST, 'shift_id', FILTER_VALIDATE_INT) ?: 1;
    $status       = clean_input($_POST['status'] ?? 'aktif');

    if (empty($nama) || empty($username) || empty($email) || empty($password)) {
        set_flash('danger', 'Semua kolom bertanda bintang (*) wajib diisi.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Format alamat email tidak valid.');
    } elseif (strlen($password) < 6) {
        set_flash('danger', 'Kata sandi minimal 6 karakter.');
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                set_flash('danger', 'Username atau Email sudah terdaftar pada sistem.');
            } else {
                $foto_nama = 'default-user.png';

                // Handle Upload Foto
                if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp  = $_FILES['foto']['tmp_name'];
                    $file_name = $_FILES['foto']['name'];
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

                    if (in_array($ext, $allowed_ext)) {
                        $foto_nama = 'user_' . uniqid() . '.' . $ext;
                        $upload_dir = __DIR__ . '/../../uploads/profile/';
                        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                        move_uploaded_file($file_tmp, $upload_dir . $foto_nama);
                    }
                }

                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $insert = $pdo->prepare("INSERT INTO users (nik, nama, username, email, no_wa, password, foto, role, jabatan, departemen, status_kerja, shift_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insert->execute([$nik, $nama, $username, $email, $no_wa, $password_hash, $foto_nama, $role, $jabatan, $departemen, $status_kerja, $shift_id, $status]);

                catat_log('Tambah Karyawan', 'Manajemen User', "Menambahkan akun karyawan baru: {$nama} (@{$username}).");
                set_flash('success', "Akun karyawan <strong>{$nama}</strong> berhasil ditambahkan.");
                header('Location: ' . base_url('admin/users/index.php'));
                exit;
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Karyawan - Panel Admin</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body class="bg-light">
<div class="app-layout">
    <?php include __DIR__ . '/../../components/sidebar_admin.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../../components/navbar.php'; ?>

        <div class="content-wrapper p-3 p-md-4">
            <?php include __DIR__ . '/../../components/alert.php'; ?>

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-person-plus-fill text-primary me-2"></i> Tambah Karyawan Baru</h4>
                    <p class="text-muted mb-0">Daftarkan akun karyawan, jabatan, departemen, dan shift kerja</p>
                </div>
                <div>
                    <a href="<?= base_url('admin/users/index.php'); ?>" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">NIK / ID Karyawan</label>
                            <input type="text" class="form-control rounded-3" name="nik" placeholder="Contoh: 12710202930001">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control rounded-3" name="nama" placeholder="Contoh: Muhammad Farhan" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Username Login <span class="text-danger">*</span></label>
                            <input type="text" class="form-control rounded-3" name="username" placeholder="Contoh: mfarhan" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control rounded-3" name="email" placeholder="Contoh: farhan@potensi-utama.ac.id" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nomor WhatsApp / HP</label>
                            <input type="text" class="form-control rounded-3" name="no_wa" placeholder="Contoh: 081234567890">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                            <input type="password" class="form-control rounded-3" name="password" placeholder="Minimal 6 karakter" minlength="6" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Peran (Role) <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" name="role" id="roleSelect" required onchange="toggleRoleFields()">
                                <option value="karyawan" selected>Karyawan</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status Akun <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" name="status" required>
                                <option value="aktif" selected>Aktif</option>
                                <option value="pending">Pending (Menunggu Persetujuan)</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>

                        <div class="col-md-6 employee-field" id="wrapStatusKerja">
                            <label class="form-label fw-semibold">Status Kepegawaian</label>
                            <select class="form-select rounded-3" name="status_kerja">
                                <option value="Tetap" selected>Karyawan Tetap</option>
                                <option value="Kontrak">Karyawan Kontrak</option>
                                <option value="Magang">Magang / Intern</option>
                                <option value="Harian">Pekerja Harian</option>
                            </select>
                        </div>

                        <div class="col-md-6 employee-field" id="wrapShiftKerja">
                            <label class="form-label fw-semibold">Shift Kerja <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" name="shift_id">
                                <?php foreach ($shifts as $sh): ?>
                                    <option value="<?= $sh['id']; ?>">
                                        <?= htmlspecialchars($sh['nama_shift']); ?> (<?= substr($sh['jam_masuk'], 0, 5); ?> - <?= substr($sh['jam_pulang'], 0, 5); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jabatan / Posisi</label>
                            <input type="text" class="form-control rounded-3" name="jabatan" placeholder="Contoh: Dosen / Staff IT / Admin" value="Staff IT">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Departemen / Divisi</label>
                            <input type="text" class="form-control rounded-3" name="departemen" placeholder="Contoh: Fakultas Teknik / Biro Akademik" value="Teknologi Informasi">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Foto Profil (Master Biometrik) <small class="text-muted">(Disarankan untuk scan wajah absensi)</small></label>
                            <input type="file" class="form-control rounded-3" name="foto" accept="image/png, image/jpeg, image/webp">
                        </div>

                        <div class="col-12 mt-4 pt-3 border-top d-flex gap-2">
                            <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-pill shadow-sm">
                                <i class="bi bi-save me-1"></i> Simpan Data Karyawan
                            </button>
                            <a href="<?= base_url('admin/users/index.php'); ?>" class="btn btn-light px-4 py-2 rounded-pill border">Batal</a>
                        </div>
                    </div>
                </form>
            </div>
            <?php include __DIR__ . '/../../components/footer.php'; ?>
        </div>
    </div>
</div>

<script>
function toggleRoleFields() {
    const role = document.getElementById('roleSelect').value;
    const wrapStatusKerja = document.getElementById('wrapStatusKerja');
    const wrapShiftKerja = document.getElementById('wrapShiftKerja');
    if (role === 'admin') {
        if (wrapStatusKerja) wrapStatusKerja.style.display = 'none';
        if (wrapShiftKerja) wrapShiftKerja.style.display = 'none';
    } else {
        if (wrapStatusKerja) wrapStatusKerja.style.display = 'block';
        if (wrapShiftKerja) wrapShiftKerja.style.display = 'block';
    }
}
document.addEventListener('DOMContentLoaded', toggleRoleFields);
</script>
</body>
</html>

