<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'Data karyawan tidak ditemukan.');
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

// Ambil list shift kerja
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

    if (empty($nama) || empty($username) || empty($email)) {
        set_flash('danger', 'Nama, Username, dan Email wajib diisi.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Format alamat email tidak valid.');
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt_check->execute([$username, $email, $id]);
            if ($stmt_check->fetch()) {
                set_flash('danger', 'Username atau Email sudah dipakai oleh akun lain.');
            } else {
                $foto_nama = $user['foto'];

                if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp  = $_FILES['foto']['tmp_name'];
                    $file_name = $_FILES['foto']['name'];
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

                    if (in_array($ext, $allowed_ext)) {
                        $foto_nama = 'user_' . $id . '_' . uniqid() . '.' . $ext;
                        $upload_dir = __DIR__ . '/../../uploads/profile/';
                        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                        if (move_uploaded_file($file_tmp, $upload_dir . $foto_nama)) {
                            if (!empty($user['foto']) && $user['foto'] !== 'default-user.png' && basename($user['foto']) !== '.gitkeep' && file_exists($upload_dir . $user['foto'])) {
                                @unlink($upload_dir . $user['foto']);
                            }
                        }
                    }
                }

                if (!empty($password)) {
                    if (strlen($password) < 6) {
                        set_flash('danger', 'Kata sandi baru minimal 6 karakter.');
                    } else {
                        $password_hash = password_hash($password, PASSWORD_BCRYPT);
                        $update = $pdo->prepare("UPDATE users SET nik = ?, nama = ?, username = ?, email = ?, no_wa = ?, password = ?, foto = ?, role = ?, jabatan = ?, departemen = ?, status_kerja = ?, shift_id = ?, status = ? WHERE id = ?");
                        $update->execute([$nik, $nama, $username, $email, $no_wa, $password_hash, $foto_nama, $role, $jabatan, $departemen, $status_kerja, $shift_id, $status, $id]);
                        catat_log('Edit User & Password', 'Manajemen User', "Mengubah data dan password karyawan {$nama} (#{$id}).");
                        set_flash('success', "Data dan kata sandi akun <strong>{$nama}</strong> berhasil diperbarui.");
                        header('Location: ' . base_url('admin/users/index.php'));
                        exit;
                    }
                } else {
                    $update = $pdo->prepare("UPDATE users SET nik = ?, nama = ?, username = ?, email = ?, no_wa = ?, foto = ?, role = ?, jabatan = ?, departemen = ?, status_kerja = ?, shift_id = ?, status = ? WHERE id = ?");
                    $update->execute([$nik, $nama, $username, $email, $no_wa, $foto_nama, $role, $jabatan, $departemen, $status_kerja, $shift_id, $status, $id]);
                    catat_log('Edit User', 'Manajemen User', "Mengubah data karyawan {$nama} (#{$id}).");
                    set_flash('success', "Data akun <strong>{$nama}</strong> berhasil diperbarui.");
                    header('Location: ' . base_url('admin/users/index.php'));
                    exit;
                }
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
}

$foto_user = !empty($user['foto']) && $user['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../../uploads/profile/' . $user['foto']) 
    ? base_url('uploads/profile/' . $user['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) . '&background=2563eb&color=fff&bold=true';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Karyawan - Panel Admin</title>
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
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> Edit Akun Karyawan</h4>
                    <p class="text-muted mb-0">Kelola identitas, jabatan, departemen, shift kerja, dan status akun karyawan</p>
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
                        <div class="col-md-4 text-center border-end">
                            <label class="form-label fw-bold d-block">Foto Profil</label>
                            <img src="<?= $foto_user; ?>" alt="Avatar" class="rounded-circle shadow border border-3 border-primary mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                            <input type="file" class="form-control form-control-sm rounded-3" name="foto" accept="image/png, image/jpeg, image/webp">
                            <small class="text-muted d-block mt-1">Kosongkan jika tidak mengganti foto</small>
                        </div>

                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">NIK / ID Karyawan</label>
                                    <input type="text" class="form-control rounded-3" name="nik" value="<?= htmlspecialchars($user['nik'] ?? ''); ?>" placeholder="Contoh: 12710202930001">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control rounded-3" name="nama" value="<?= htmlspecialchars($user['nama']); ?>" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Username Login <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control rounded-3" name="username" value="<?= htmlspecialchars($user['username']); ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control rounded-3" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Nomor WhatsApp / HP</label>
                                    <input type="text" class="form-control rounded-3" name="no_wa" value="<?= htmlspecialchars($user['no_wa'] ?? ''); ?>" placeholder="Contoh: 081234567890">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Ganti Kata Sandi <small class="text-muted">(Kosongkan jika tetap)</small></label>
                                    <input type="password" class="form-control rounded-3" name="password" placeholder="Minimal 6 karakter" minlength="6">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Peran (Role) <span class="text-danger">*</span></label>
                                    <select class="form-select rounded-3" name="role" id="roleSelect" required onchange="toggleRoleFields()">
                                        <option value="karyawan" <?= ($user['role'] === 'karyawan') ? 'selected' : ''; ?>>Karyawan</option>
                                        <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Status Akun <span class="text-danger">*</span></label>
                                    <select class="form-select rounded-3" name="status" required>
                                        <option value="aktif" <?= ($user['status'] === 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="pending" <?= ($user['status'] === 'pending') ? 'selected' : ''; ?>>Pending (Menunggu Persetujuan)</option>
                                        <option value="nonaktif" <?= ($user['status'] === 'nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                    </select>
                                </div>

                                <div class="col-md-6 employee-field" id="wrapStatusKerja">
                                    <label class="form-label fw-semibold">Status Kepegawaian</label>
                                    <select class="form-select rounded-3" name="status_kerja">
                                        <option value="Tetap" <?= (($user['status_kerja'] ?? '') === 'Tetap') ? 'selected' : ''; ?>>Karyawan Tetap</option>
                                        <option value="Kontrak" <?= (($user['status_kerja'] ?? '') === 'Kontrak') ? 'selected' : ''; ?>>Karyawan Kontrak</option>
                                        <option value="Magang" <?= (($user['status_kerja'] ?? '') === 'Magang') ? 'selected' : ''; ?>>Magang / Intern</option>
                                        <option value="Harian" <?= (($user['status_kerja'] ?? '') === 'Harian') ? 'selected' : ''; ?>>Pekerja Harian</option>
                                    </select>
                                </div>

                                <div class="col-md-6 employee-field" id="wrapShiftKerja">
                                    <label class="form-label fw-semibold">Shift Kerja</label>
                                    <select class="form-select rounded-3" name="shift_id">
                                        <?php foreach ($shifts as $sh): ?>
                                            <option value="<?= $sh['id']; ?>" <?= ($user['shift_id'] == $sh['id']) ? 'selected' : ''; ?>>
                                                <?= htmlspecialchars($sh['nama_shift']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Jabatan</label>
                                    <input type="text" class="form-control rounded-3" name="jabatan" value="<?= htmlspecialchars($user['jabatan'] ?? 'Staff'); ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Departemen / Divisi</label>
                                    <input type="text" class="form-control rounded-3" name="departemen" value="<?= htmlspecialchars($user['departemen'] ?? 'Teknologi Informasi'); ?>">
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top d-flex gap-2">
                                <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-pill shadow-sm">
                                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                                </button>
                                <a href="<?= base_url('admin/users/index.php'); ?>" class="btn btn-light px-4 py-2 rounded-pill border">Batal</a>
                            </div>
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

