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
        // Hapus foto profil jika bukan default
        if (!empty($user['foto']) && $user['foto'] !== 'default-user.png') {
            $foto_path = __DIR__ . '/../../uploads/profile/' . $user['foto'];
            if (file_exists($foto_path)) unlink($foto_path);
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
