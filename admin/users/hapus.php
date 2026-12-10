<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id === (int)$_SESSION['user_id']) {
    set_flash('danger', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang aktif.');
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if ($user) {
        // Hapus file-file terkait user dari server
        // 1. Foto izin
        $stmt_izin = $pdo->prepare("SELECT bukti_foto FROM pengajuan_izin WHERE user_id = ? AND bukti_foto IS NOT NULL");
        $stmt_izin->execute([$id]);
        while ($iz = $stmt_izin->fetch()) {
            $f = __DIR__ . '/../../uploads/izin/' . $iz['bukti_foto'];
            if (file_exists($f)) @unlink($f);
        }

        // 2. Foto absensi
        $stmt_abs = $pdo->prepare("SELECT foto FROM absensi WHERE user_id = ? AND foto IS NOT NULL");
        $stmt_abs->execute([$id]);
        while ($ab = $stmt_abs->fetch()) {
            $f = __DIR__ . '/../../uploads/absensi/' . $ab['foto'];
            if (file_exists($f)) @unlink($f);
        }

        $delete = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $delete->execute([$id]);

        set_flash('success', "Akun karyawan <strong>{$user['nama']}</strong> berhasil dihapus.");
    } else {
        set_flash('danger', 'Data karyawan tidak ditemukan.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus akun: ' . $e->getMessage());
}

header('Location: ' . base_url('admin/users/index.php'));
exit;
