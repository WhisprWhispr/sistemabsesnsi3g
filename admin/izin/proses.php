<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = clean_input($_POST['status'] ?? '');
$catatan_admin = clean_input($_POST['catatan_admin'] ?? '');

if (!$id || !in_array($status, ['disetujui', 'ditolak'])) {
    set_flash('danger', 'Data tidak valid!');
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE pengajuan_izin SET status = :status, catatan_admin = :catatan, updated_at = NOW() WHERE id = :id");
    $stmt->execute([
        ':status' => $status,
        ':catatan' => $catatan_admin,
        ':id' => $id
    ]);

    set_flash('success', 'Status pengajuan izin berhasil diperbarui menjadi: ' . strtoupper($status));
} catch (PDOException $e) {
    set_flash('danger', 'Gagal memperbarui status: ' . $e->getMessage());
}

header('Location: index.php');
exit;
