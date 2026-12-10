require_once __DIR__ . '/../auth/cek_login.php';
check_auth(['admin', 'karyawan']);

// Proteksi Keamanan: Karyawan dilarang mengedit data profil sendiri demi integritas master biometrik
if ($_SESSION['role'] !== 'admin') {
    set_flash('warning', 'Akses Ditolak: Perubahan data identitas dan foto master biometrik hanya dapat dilakukan oleh Administrator.');
    header('Location: ' . base_url('user/profile.php'));
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data user saat ini
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Proses Update Profil jika Form Disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = clean_input($_POST['nama'] ?? '');
    $email    = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nama) || empty($email)) {
        set_flash('danger', 'Nama lengkap dan Email tidak boleh kosong.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Format email tidak valid.');
    } else {
        try {
            // Cek apakah email sudah digunakan akun lain
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt_check->execute([$email, $user_id]);
            if ($stmt_check->fetch()) {
                set_flash('danger', 'Email tersebut sudah digunakan oleh akun lain.');
            } else {
                $foto_nama = $user['foto'];

                // Handle Upload Foto Profil jika ada file baru diunggah
                if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp  = $_FILES['foto']['tmp_name'];
                    $file_size = $_FILES['foto']['size'];
                    $file_name = $_FILES['foto']['name'];
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                    $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $file_tmp);
                    finfo_close($finfo);

                    if (!in_array($ext, $allowed_ext) || !in_array($mime_type, $allowed_mime)) {
                        set_flash('danger', 'Format file foto harus JPG, PNG, atau WEBP.');
                    } elseif ($file_size > 2 * 1024 * 1024) { // Max 2MB
                        set_flash('danger', 'Ukuran foto maksimal adalah 2 MB.');
                    } else {
                        // Generate nama file unik
                        $foto_baru = 'user_' . $user_id . '_' . uniqid() . '.' . $ext;
                        $upload_dir = __DIR__ . '/../uploads/profile/';

                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }

                        if (move_uploaded_file($file_tmp, $upload_dir . $foto_baru)) {
                            // Hapus foto lama jika bukan default
                            if (!empty($user['foto']) && $user['foto'] !== 'default-user.png' && file_exists($upload_dir . $user['foto'])) {
                                unlink($upload_dir . $user['foto']);
                            }
                            $foto_nama = $foto_baru;
                        } else {
                            set_flash('danger', 'Gagal mengunggah foto profil.');
                        }
                    }
                }

                // Update Database
                if (empty($_SESSION['flash']) || $_SESSION['flash']['type'] !== 'danger') {
                    if (!empty($password)) {
                        if (strlen($password) < 6) {
                            set_flash('danger', 'Kata sandi baru minimal 6 karakter.');
                        } else {
                            $password_hash = password_hash($password, PASSWORD_BCRYPT);
                            $update = $pdo->prepare("UPDATE users SET nama = ?, email = ?, password = ?, foto = ? WHERE id = ?");
                            $update->execute([$nama, $email, $password_hash, $foto_nama, $user_id]);
                            $_SESSION['nama'] = $nama;
                            $_SESSION['email'] = $email;
                            $_SESSION['foto'] = $foto_nama;
                            set_flash('success', 'Profil dan kata sandi berhasil diperbarui.');
                            header('Location: ' . base_url('user/profile.php'));
                            exit;
                        }
                    } else {
                        $update = $pdo->prepare("UPDATE users SET nama = ?, email = ?, foto = ? WHERE id = ?");
                        $update->execute([$nama, $email, $foto_nama, $user_id]);
                        $_SESSION['nama'] = $nama;
                        $_SESSION['email'] = $email;
                        $_SESSION['foto'] = $foto_nama;
                        set_flash('success', 'Profil Anda berhasil diperbarui.');
                        header('Location: ' . base_url('user/profile.php'));
                        exit;
                    }
                }
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Terjadi kesalahan sistem database.');
        }
    }
}

$foto_user = !empty($user['foto']) && $user['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../uploads/profile/' . $user['foto']) 
    ? base_url('uploads/profile/' . $user['foto']) 
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) . '&background=2563eb&color=fff&size=200&bold=true';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Sistem Absensi</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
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

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> Edit Data Profil</h4>
                    <p class="text-muted mb-0">Perbarui informasi data pribadi dan kata sandi Anda</p>
                </div>
                <div>
                    <a href="<?= base_url('user/profile.php'); ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="row g-4">
                        <!-- Preview Foto & Upload -->
                        <div class="col-md-4 text-center border-end">
                            <label class="form-label fw-bold d-block">Foto Profil</label>
                            <img id="avatarPreview" src="<?= $foto_user; ?>" alt="Preview" class="rounded-circle shadow border border-3 border-primary mb-3" style="width: 140px; height: 140px; object-fit: cover;">
                            
                            <div class="mb-2">
                                <input type="file" class="form-control form-control-sm" id="fotoInput" name="foto" accept="image/png, image/jpeg, image/webp" onchange="previewImage(this)">
                            </div>
                            <small class="text-muted d-block">Format: JPG, PNG, WEBP (Maksimal 2 MB)</small>
                        </div>

                        <!-- Form Fields -->
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($user['nama']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="username" class="form-label fw-semibold">Username (Tidak dapat diubah)</label>
                                <input type="text" class="form-control bg-light" id="username" value="<?= htmlspecialchars($user['username']); ?>" readonly disabled>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Alamat Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold">Kata Sandi Baru <small class="text-muted fw-normal">(Kosongkan jika tidak ingin mengubah sandi)</small></label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" minlength="6">
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary fw-semibold px-4 py-2 shadow-sm">
                                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                                </button>
                                <a href="<?= base_url('user/profile.php'); ?>" class="btn btn-light px-4 py-2 border">Batal</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

<script>
    // Preview gambar sebelum diupload
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
