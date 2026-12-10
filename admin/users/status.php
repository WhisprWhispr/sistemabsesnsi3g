<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

$id     = clean_input($_GET['id'] ?? '');
$action = clean_input($_GET['action'] ?? '');

if (empty($id) || !in_array($action, ['aktif', 'nonaktif', 'pending', 'setujui', 'tolak'])) {
    set_flash('danger', 'Parameter perubahan status tidak valid.');
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

// Cek apakah user yang ingin diubah adalah admin sendiri
if ($id == $_SESSION['user_id'] && ($action === 'nonaktif' || $action === 'pending' || $action === 'tolak')) {
    set_flash('danger', 'Anda tidak dapat menonaktifkan akun Administrator Anda sendiri.');
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, nama, username, no_wa, role, status FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        set_flash('danger', 'Data karyawan tidak ditemukan.');
        header('Location: ' . base_url('admin/users/index.php'));
        exit;
    }

    $new_status = 'aktif';
    $message = '';
    $alasan = clean_input($_REQUEST['alasan'] ?? '');
    $wa_btn = '';

    if (!empty($user['no_wa'])) {
        $wa_num = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $user['no_wa']));
        if ($action === 'setujui' || $action === 'aktif') {
            $pesan_wa = urlencode("Halo {$user['nama']},\nAkun pendaftaran Anda di Sistem Absensi telah DISETUJUI & DIAKTIFKAN oleh Administrator.\nSilakan login di: " . base_url('auth/login.php') . "\nUsername: {$user['username']}");
            $wa_btn = "<br><a href='https://wa.me/{$wa_num}?text={$pesan_wa}' target='_blank' class='btn btn-sm btn-success mt-2 rounded-pill px-3 shadow-sm'><i class='bi bi-whatsapp me-1'></i> Kirim Notifikasi Persetujuan ke WhatsApp ({$user['no_wa']})</a>";
        } elseif ($action === 'tolak' || $action === 'nonaktif') {
            $pesan_wa = urlencode("Halo {$user['nama']},\nMohon maaf, pendaftaran akun Anda di Sistem Absensi ditolak/dinonaktifkan oleh Administrator.\nAlasan: " . ($alasan ?: 'Tidak memenuhi kriteria'));
            $wa_btn = "<br><a href='https://wa.me/{$wa_num}?text={$pesan_wa}' target='_blank' class='btn btn-sm btn-danger mt-2 rounded-pill px-3 shadow-sm'><i class='bi bi-whatsapp me-1'></i> Kirim Notifikasi Penolakan ke WhatsApp ({$user['no_wa']})</a>";
        }
    }

    if ($action === 'setujui' || $action === 'aktif') {
        $new_status = 'aktif';
        $message = "Akun <strong>" . htmlspecialchars($user['nama']) . "</strong> berhasil disetujui & diaktifkan! {$wa_btn}";
        $update = $pdo->prepare("UPDATE users SET status = ?, catatan_penolakan = NULL WHERE id = ?");
        $update->execute([$new_status, $id]);
        catat_log('Persetujuan Akun', 'Manajemen User', "Menyetujui akun karyawan {$user['nama']} (#{$id}).");
    } elseif ($action === 'tolak' || $action === 'nonaktif') {
        $new_status = 'nonaktif';
        $message = "Status akun <strong>" . htmlspecialchars($user['nama']) . "</strong> telah ditolak / dinonaktifkan." . ($alasan ? " (Alasan: {$alasan})" : "") . " {$wa_btn}";
        $update = $pdo->prepare("UPDATE users SET status = ?, catatan_penolakan = ? WHERE id = ?");
        $update->execute([$new_status, $alasan, $id]);
        catat_log('Penolakan Akun', 'Manajemen User', "Menolak/menonaktifkan akun {$user['nama']} (#{$id}). Alasan: " . ($alasan ?: 'Tidak disebutkan'));
    } elseif ($action === 'pending') {
        $new_status = 'pending';
        $message = "Status akun <strong>" . htmlspecialchars($user['nama']) . "</strong> telah diubah menjadi pending.";
        $update = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $update->execute([$new_status, $id]);
        catat_log('Pending Akun', 'Manajemen User', "Mengubah status akun {$user['nama']} (#{$id}) menjadi pending.");
    }

    set_flash('success', $message);
    
    // Kembalikan ke halaman referer jika ada
    $ref = $_SERVER['HTTP_REFERER'] ?? base_url('admin/users/index.php');
    header('Location: ' . $ref);
    exit;

} catch (PDOException $e) {
    set_flash('danger', 'Terjadi kesalahan sistem: ' . $e->getMessage());
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}
