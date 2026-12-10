<?php
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('auth/register.php'));
    exit;
}

$nik        = clean_input($_POST['nik'] ?? '');
$nama       = clean_input($_POST['nama'] ?? '');
$username   = clean_input($_POST['username'] ?? '');
$email      = clean_input($_POST['email'] ?? '');
$no_wa      = clean_input($_POST['no_wa'] ?? '');
$jabatan    = clean_input($_POST['jabatan'] ?? 'Staff');
$departemen = clean_input($_POST['departemen'] ?? 'Teknologi Informasi');
$password   = $_POST['password'] ?? '';

// Validasi Kelengkapan Data
if (empty($nama) || empty($username) || empty($email) || empty($password)) {
    set_flash('danger', 'Semua kolom yang bertanda bintang (*) wajib diisi.');
    header('Location: ' . base_url('auth/register.php'));
    exit;
}

// Validasi Persetujuan Syarat & Ketentuan serta Kebijakan Privasi
if (empty($_POST['agree_terms'])) {
    set_flash('danger', 'Anda wajib menyetujui <strong>Syarat & Ketentuan Tegas</strong> serta <strong>Kebijakan Privasi</strong> untuk mendaftar akun.');
    header('Location: ' . base_url('auth/register.php'));
    exit;
}

// Validasi Format Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('danger', 'Format alamat email tidak valid.');
    header('Location: ' . base_url('auth/register.php'));
    exit;
}

// Validasi Panjang Password
if (strlen($password) < 6) {
    set_flash('danger', 'Kata sandi minimal harus 6 karakter.');
    header('Location: ' . base_url('auth/register.php'));
    exit;
}

try {
    // Cek apakah username atau email sudah pernah terdaftar
    $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$username, $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if (strcasecmp($existing['username'], $username) === 0) {
            set_flash('danger', 'Username sudah digunakan oleh akun lain. Silakan pilih username lain.');
        } else {
            set_flash('danger', 'Alamat email sudah terdaftar. Silakan gunakan email lain atau langsung login.');
        }
        header('Location: ' . base_url('auth/register.php'));
        exit;
    }

    // 2. Validasi & Wajib Upload Foto Wajah (Master Biometrik)
    if (empty($_FILES['foto']['name']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', '<strong>Foto Wajah Wajib Diunggah!</strong> Harap pilih dan unggah foto wajah asli tampak depan untuk master biometrik absensi.');
        header('Location: ' . base_url('auth/register.php'));
        exit;
    }

    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_ext)) {
        set_flash('danger', 'Format foto tidak didukung. Harap unggah file foto berformat JPG, JPEG, PNG, atau WEBP.');
        header('Location: ' . base_url('auth/register.php'));
        exit;
    }

    if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
        set_flash('danger', 'Ukuran foto terlalu besar. Maksimal ukuran foto adalah 5 MB.');
        header('Location: ' . base_url('auth/register.php'));
        exit;
    }

    // Pindahkan foto ke direktori uploads/profile
    $foto_nama = 'user_' . time() . '_' . uniqid() . '.' . $file_ext;
    $upload_dir = __DIR__ . '/../uploads/profile/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $foto_nama)) {
        set_flash('danger', 'Gagal mengunggah foto wajah ke server hosting. Silakan coba kembali.');
        header('Location: ' . base_url('auth/register.php'));
        exit;
    }

    // Hash kata sandi
    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    // Simpan ke database dengan role 'karyawan' dan status 'pending' (membutuhkan izin admin)
    $insert = $pdo->prepare("INSERT INTO users (nik, nama, username, email, no_wa, password, jabatan, departemen, foto, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'karyawan', 'pending')");
    $insert->execute([$nik, $nama, $username, $email, $no_wa, $password_hash, $jabatan, $departemen, $foto_nama]);

    catat_log('Pendaftaran Karyawan', 'Autentikasi', "Pendaftaran mandiri akun baru: {$nama} (@{$username}) dengan status Pending.");

    set_flash('info', '<strong>Pendaftaran Berhasil!</strong> Akun Anda telah terdaftar dengan status <strong>PENDING</strong>. Mohon tunggu persetujuan dan verifikasi dari Administrator sebelum Anda dapat login.');
    header('Location: ' . base_url('auth/login.php'));
    exit;

} catch (PDOException $e) {
    set_flash('danger', 'Terjadi kesalahan sistem saat mendaftar: ' . $e->getMessage());
    header('Location: ' . base_url('auth/register.php'));
    exit;
}
