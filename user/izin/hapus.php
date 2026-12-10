<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['karyawan', 'admin']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$user_id = $_SESSION['user_id'];

if (!$id) {
    header('Location: index.php');
    exit;
}

// Cek data izin
$stmt = $pdo->prepare("SELECT * FROM pengajuan_izin WHERE id = :id AND user_id = :uid AND status = 'pending'");
$stmt->execute([':id' => $id, ':uid' => $user_id]);
$izin = $stmt->fetch();

if (!$izin) {
    set_flash('danger', 'Pengajuan tidak ditemukan atau sudah diproses oleh Admin!');
    header('Location: index.php');
    exit;
}

// Hapus file bukti jika ada
if (!empty($izin['bukti_foto'])) {
    $file_path = __DIR__ . '/../../uploads/izin/' . $izin['bukti_foto'];
    if (file_exists($file_path) && basename($file_path) !== '.gitkeep') {
        @unlink($file_path);
    }
}

// Hapus record
$del_stmt = $pdo->prepare("DELETE FROM pengajuan_izin WHERE id = :id");
$del_stmt->execute([':id' => $id]);

set_flash('success', 'Pengajuan izin berhasil dibatalkan dan dihapus.');
header('Location: index.php');
exit;
