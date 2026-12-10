<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

// Inisialisasi Filter
$tgl_mulai = clean_input($_GET['tgl_mulai'] ?? date('Y-m-01'));
$tgl_selesai = clean_input($_GET['tgl_selesai'] ?? date('Y-m-d'));
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
$jenis_absensi = clean_input($_GET['jenis_absensi'] ?? '');
$jenis_kerja = clean_input($_GET['jenis_kerja'] ?? '');
$status = clean_input($_GET['status'] ?? '');
$departemen = clean_input($_GET['departemen'] ?? '');

// Bangun Query
$query = "SELECT a.*, u.nama, u.username, u.email, u.jabatan, u.departemen 
          FROM absensi a 
          JOIN users u ON a.user_id = u.id 
          WHERE a.tanggal BETWEEN :tgl_mulai AND :tgl_selesai";
$params = [
    ':tgl_mulai' => $tgl_mulai,
    ':tgl_selesai' => $tgl_selesai
];

if (!empty($user_id)) {
    $query .= " AND a.user_id = :user_id";
    $params[':user_id'] = $user_id;
}
if (!empty($jenis_absensi) && in_array($jenis_absensi, ['pagi', 'siang', 'pulang'])) {
    $query .= " AND a.jenis_absensi = :jenis_absensi";
    $params[':jenis_absensi'] = $jenis_absensi;
}
if (!empty($jenis_kerja) && in_array($jenis_kerja, ['kantor', 'wfh', 'dinas_luar'])) {
    $query .= " AND a.jenis_kerja = :jenis_kerja";
    $params[':jenis_kerja'] = $jenis_kerja;
}
if (!empty($status) && in_array($status, ['hadir', 'terlambat', 'tidak_hadir', 'ditolak'])) {
    $query .= " AND a.status = :status";
    $params[':status'] = $status;
}
if (!empty($departemen)) {
    $query .= " AND u.departemen = :departemen";
    $params[':departemen'] = $departemen;
}

$query .= " ORDER BY a.tanggal ASC, a.jam_absen ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data_absensi = $stmt->fetchAll();

// Header HTTP untuk download file Excel
$filename = "Rekap_Absensi_Karyawan_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    <table border="0">
        <tr>
            <th colspan="11" style="font-size: 16px; font-weight: bold; text-align: center;">UNIVERSITAS POTENSI UTAMA - MEDAN</th>
        </tr>
        <tr>
            <th colspan="11" style="font-size: 13px; font-weight: bold; text-align: center;">LAPORAN REKAPITULASI DATA ABSENSI KARYAWAN</th>
        </tr>
        <tr>
            <th colspan="11" style="text-align: center;">Periode: <?= $tgl_mulai; ?> s/d <?= $tgl_selesai; ?></th>
        </tr>
        <tr>
            <th colspan="11" style="text-align: center;">Diexport pada: <?= date('d-m-Y H:i:s'); ?> WIB</th>
        </tr>
        <tr><td colspan="11"></td></tr>
    </table>

    <table border="1">
        <thead>
            <tr style="background-color: #1e3a8a; color: #ffffff; font-weight: bold;">
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Karyawan</th>
                <th>Username</th>
                <th>Jabatan</th>
                <th>Departemen</th>
                <th>Sesi Absensi</th>
                <th>Jam Absen</th>
                <th>Jenis Kerja</th>
                <th>Status Kehadiran</th>
                <th>Jarak ke Kampus (Meter)</th>
                <th>Perangkat / Browser</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data_absensi)): ?>
                <tr>
                    <td colspan="12" style="text-align: center;">Tidak ada data yang ditemukan.</td>
                </tr>
            <?php else: ?>
                <?php 
                $no = 1;
                foreach ($data_absensi as $row): 
                ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++; ?></td>
                        <td style="text-align: center;"><?= $row['tanggal']; ?></td>
                        <td><?= htmlspecialchars($row['nama']); ?></td>
                        <td><?= htmlspecialchars($row['username']); ?></td>
                        <td><?= htmlspecialchars($row['jabatan'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['departemen'] ?? '-'); ?></td>
                        <td style="text-align: center;"><?= ucfirst($row['jenis_absensi']); ?></td>
                        <td style="text-align: center;"><?= $row['jam_absen']; ?></td>
                        <td style="text-align: center;"><?= strtoupper($row['jenis_kerja']); ?></td>
                        <td style="text-align: center;"><?= strtoupper($row['status']); ?></td>
                        <td style="text-align: right;"><?= isset($row['jarak']) ? number_format($row['jarak'], 1) : '-'; ?></td>
                        <td><?= htmlspecialchars($row['device_info'] ?? '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
