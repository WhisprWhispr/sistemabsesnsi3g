<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['karyawan', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$jenis = clean_input($_POST['jenis'] ?? '');
$tanggal_mulai = clean_input($_POST['tanggal_mulai'] ?? '');
$tanggal_selesai = clean_input($_POST['tanggal_selesai'] ?? '');
$keterangan = clean_input($_POST['keterangan'] ?? '');

// Validasi input
if (!in_array($jenis, ['izin', 'sakit', 'cuti'])) {
    set_flash('danger', 'Jenis pengajuan tidak valid!');
    header('Location: index.php');
    exit;
}

if (empty($tanggal_mulai) || empty($tanggal_selesai) || empty($keterangan)) {
    set_flash('danger', 'Harap lengkapi semua kolom yang wajib diisi!');
    header('Location: index.php');
    exit;
}

if (strtotime($tanggal_selesai) < strtotime($tanggal_mulai)) {
    set_flash('danger', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai!');
    header('Location: index.php');
    exit;
}

// Proses upload bukti (jika ada)
$bukti_nama = null;
if (isset($_FILES['bukti_foto']) && $_FILES['bukti_foto']['error'] === UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['bukti_foto']['tmp_name'];
    $file_name = $_FILES['bukti_foto']['name'];
    $file_size = $_FILES['bukti_foto']['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($file_ext, $allowed_ext)) {
        set_flash('danger', 'Format bukti tidak valid! Hanya diperbolehkan JPG, PNG, atau PDF.');
        header('Location: index.php');
        exit;
    }

    if ($file_size > 3 * 1024 * 1024) {
        set_flash('danger', 'Ukuran file bukti maksimal 3MB!');
        header('Location: index.php');
        exit;
    }

    $upload_dir = __DIR__ . '/../../uploads/izin/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $bukti_nama = 'izin_' . $user_id . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $file_ext;
    if (!move_uploaded_file($file_tmp, $upload_dir . $bukti_nama)) {
        set_flash('danger', 'Gagal mengupload berkas bukti!');
        header('Location: index.php');
        exit;
    }
}

try {
    $stmt = $pdo->prepare("INSERT INTO pengajuan_izin (user_id, jenis, tanggal_mulai, tanggal_selesai, keterangan, bukti_foto, status) 
                           VALUES (:user_id, :jenis, :tanggal_mulai, :tanggal_selesai, :keterangan, :bukti_foto, 'pending')");
    $stmt->execute([
        ':user_id' => $user_id,
        ':jenis' => $jenis,
        ':tanggal_mulai' => $tanggal_mulai,
        ':tanggal_selesai' => $tanggal_selesai,
        ':keterangan' => $keterangan,
        ':bukti_foto' => $bukti_nama
    ]);

    set_flash('success', 'Permohonan ' . ucfirst($jenis) . ' berhasil diajukan! Menunggu persetujuan dari Admin.');
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menyimpan pengajuan: ' . $e->getMessage());
}

header('Location: index.php');
exit;
