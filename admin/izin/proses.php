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
    // Ambil data pengajuan izin dan data pemohon terlebih dahulu
    $stmt_get = $pdo->prepare("
        SELECT pi.*, u.nama, u.no_wa, u.username 
        FROM pengajuan_izin pi 
        JOIN users u ON pi.user_id = u.id 
        WHERE pi.id = ?
    ");
    $stmt_get->execute([$id]);
    $izin = $stmt_get->fetch();

    if (!$izin) {
        set_flash('danger', 'Data pengajuan izin tidak ditemukan!');
        header('Location: index.php');
        exit;
    }

    // Update status permohonan izin
    $stmt = $pdo->prepare("UPDATE pengajuan_izin SET status = :status, catatan_admin = :catatan, updated_at = NOW() WHERE id = :id");
    $stmt->execute([
        ':status' => $status,
        ':catatan' => $catatan_admin,
        ':id' => $id
    ]);

    // Catat ke Audit Log sistem
    $admin_id = $_SESSION['user_id'] ?? null;
    $admin_nama = $_SESSION['nama'] ?? 'Administrator';
    $deskripsi_log = "Admin {$admin_nama} mengubah permohonan " . strtoupper($izin['jenis']) . " karyawan {$izin['nama']} (@{$izin['username']}) menjadi: " . strtoupper($status) . ($catatan_admin ? " [Catatan: {$catatan_admin}]" : "");
    catat_log('Persetujuan Izin & Cuti', 'Manajemen Izin', $deskripsi_log, $admin_id, $admin_nama);

    $pesan_flash = 'Permohonan ' . strtoupper($izin['jenis']) . ' karyawan ' . htmlspecialchars($izin['nama']) . ' berhasil ' . strtoupper($status) . '! Data telah disinkronkan ke dashboard admin & karyawan.';
    
    // Jika ada nomor WhatsApp karyawan, siapkan opsi notifikasi
    if (!empty($izin['no_wa'])) {
        $no_wa = preg_replace('/[^0-9]/', '', $izin['no_wa']);
        if (substr($no_wa, 0, 1) === '0') {
            $no_wa = '62' . substr($no_wa, 1);
        }
        $pesan_wa = urlencode("Halo {$izin['nama']},\n\nPermohonan {$izin['jenis']} Anda untuk periode " . date('d/m/Y', strtotime($izin['tanggal_mulai'])) . " s/d " . date('d/m/Y', strtotime($izin['tanggal_selesai'])) . " telah *" . strtoupper($status) . "* oleh Administrator." . ($catatan_admin ? "\nCatatan: " . $catatan_admin : "") . "\n\nTerima kasih.\n_Sistem Absensi Karyawan_");
        $link_wa = "https://api.whatsapp.com/send?phone={$no_wa}&text={$pesan_wa}";
        $pesan_flash .= " <a href='{$link_wa}' target='_blank' class='btn btn-sm btn-outline-success ms-2 py-0 px-2 fw-bold'><i class='bi bi-whatsapp'></i> Kirim WA ke Karyawan</a>";
    }

    set_flash('success', $pesan_flash);
} catch (PDOException $e) {
    set_flash('danger', 'Gagal memperbarui status: ' . $e->getMessage());
}

header('Location: index.php');
exit;

