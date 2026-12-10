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
$query = "SELECT a.*, u.nama, u.username, u.jabatan, u.departemen 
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

// Statistik
$total_data = count($data_absensi);
$total_tepat_waktu = 0;
$total_terlambat = 0;
$total_kantor = 0;
$total_wfh_dinas = 0;

foreach ($data_absensi as $d) {
    if ($d['status'] === 'hadir') $total_tepat_waktu++;
    if ($d['status'] === 'terlambat') $total_terlambat++;
    if ($d['jenis_kerja'] === 'kantor') $total_kantor++;
    if ($d['jenis_kerja'] === 'wfh' || $d['jenis_kerja'] === 'dinas_luar') $total_wfh_dinas++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Rekapitulasi Absensi - Universitas Potensi Utama</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #fff;
            color: #1a1a1a;
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 12px;
            padding: 20px;
        }
        .kop-surat {
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .kop-surat h2 {
            font-size: 18px;
            font-weight: 800;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .kop-surat h3 {
            font-size: 14px;
            font-weight: 700;
            margin: 4px 0;
        }
        .kop-surat p {
            margin: 0;
            font-size: 11px;
            color: #333;
        }
        .table-laporan {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .table-laporan th, .table-laporan td {
            border: 1px solid #000;
            padding: 6px 8px;
            font-size: 11px;
        }
        .table-laporan th {
            background-color: #f2f2f2 !important;
            font-weight: bold;
            text-align: center;
        }
        .summary-box {
            border: 1px solid #ccc;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            background: #fafafa;
        }
        .tanda-tangan {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 250px;
            text-align: center;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
            @page {
                size: A4 portrait;
                margin: 1.5cm;
            }
        }
    </style>
</head>
<body>

    <!-- Floating Action Toolbar (Non-Printable) -->
    <div class="no-print bg-dark text-white p-3 rounded-3 shadow mb-4 d-flex justify-content-between align-items-center">
        <div>
            <strong class="fs-6">Pratinjau Cetak Dokumen Resmi</strong>
            <div class="small text-white-50">Gunakan tombol di samping untuk mencetak atau simpan ke PDF.</div>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm px-4 rounded-pill">
                <i class="bi bi-printer-fill me-1"></i> Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                Tutup
            </button>
        </div>
    </div>

    <!-- KOP SURAT RESMI -->
    <div class="kop-surat">
        <h2>UNIVERSITAS POTENSI UTAMA</h2>
        <h3>BIRO ADMINISTRASI SUMBER DAYA MANUSIA & KEPEGAWAIAN</h3>
        <p>Jl. K.L. Yos Sudarso Km. 6,5 No. 3-A, Tanjung Mulia, Kec. Medan Deli, Kota Medan, Sumatera Utara 20241</p>
        <p>Telepon: (061) 6640525 | Email: info@potensi-utama.ac.id | Website: https://potensi-utama.ac.id</p>
    </div>

    <div class="text-center mb-3">
        <h4 style="font-size: 15px; font-weight: bold; text-decoration: underline; margin-bottom: 3px;">
            LAPORAN REKAPITULASI KEHADIRAN KARYAWAN
        </h4>
        <div>Periode: <strong><?= date('d F Y', strtotime($tgl_mulai)); ?></strong> s/d <strong><?= date('d F Y', strtotime($tgl_selesai)); ?></strong></div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="summary-box">
        <table style="width: 100%; font-size: 11px;">
            <tr>
                <td style="width: 25%;"><strong>Total Data Absensi:</strong> <?= $total_data; ?> Record</td>
                <td style="width: 25%;"><strong>Hadir Tepat Waktu:</strong> <?= $total_tepat_waktu; ?> Log</td>
                <td style="width: 25%;"><strong>Terlambat:</strong> <?= $total_terlambat; ?> Log</td>
                <td style="width: 25%;"><strong>WFH / Dinas Luar:</strong> <?= $total_wfh_dinas; ?> Log</td>
            </tr>
            <tr>
                <td colspan="4" class="pt-1 text-muted">
                    Filter: <?= !empty($departemen) ? "Departemen: $departemen | " : ""; ?>
                            <?= !empty($jenis_absensi) ? "Sesi: " . ucfirst($jenis_absensi) . " | " : ""; ?>
                            <?= !empty($jenis_kerja) ? "Jenis Kerja: " . strtoupper($jenis_kerja) : "Semua Karyawan & Sesi"; ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Tabel Data Rekap -->
    <table class="table-laporan">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Tanggal</th>
                <th>Nama Karyawan</th>
                <th>Jabatan / Dept</th>
                <th>Sesi</th>
                <th>Jam Absen</th>
                <th>Jenis Kerja</th>
                <th>Status</th>
                <th>Jarak GPS</th>
                <th>Perangkat</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data_absensi)): ?>
                <tr>
                    <td colspan="10" style="text-align: center; padding: 20px; font-style: italic;">
                        Tidak ada data absensi untuk periode yang dipilih.
                    </td>
                </tr>
            <?php else: ?>
                <?php 
                $no = 1;
                foreach ($data_absensi as $row): 
                ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++; ?></td>
                        <td style="text-align: center;"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                        <td><strong><?= htmlspecialchars($row['nama']); ?></strong></td>
                        <td><?= htmlspecialchars($row['jabatan'] ?? '-'); ?> (<?= htmlspecialchars($row['departemen'] ?? '-'); ?>)</td>
                        <td style="text-align: center;"><?= ucfirst($row['jenis_absensi']); ?></td>
                        <td style="text-align: center; font-weight: bold;"><?= $row['jam_absen']; ?> WIB</td>
                        <td style="text-align: center;"><?= strtoupper($row['jenis_kerja']); ?></td>
                        <td style="text-align: center;">
                            <?= $row['status'] === 'hadir' ? 'Tepat Waktu' : ($row['status'] === 'terlambat' ? 'Terlambat' : ucfirst($row['status'])); ?>
                        </td>
                        <td style="text-align: right;"><?= isset($row['jarak']) ? number_format($row['jarak'], 1) . ' m' : '-'; ?></td>
                        <td><?= htmlspecialchars($row['device_info'] ?? 'Web Browser'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Tanda Tangan Resmi -->
    <div class="tanda-tangan">
        <div class="ttd-box">
            <p>Mengetahui,<br><strong>Kepala Biro Administrasi Umum</strong></p>
            <br><br><br>
            <p><u>_________________________</u><br>NIP: 198504122010011002</p>
        </div>
        <div class="ttd-box">
            <p>Medan, <?= date('d F Y'); ?><br><strong>Administrator Sistem Absensi</strong></p>
            <br><br><br>
            <p><u><strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator'); ?></strong></u><br>Super Administrator</p>
        </div>
    </div>

    <!-- Proteksi Anti Klik Kanan -->
    <script src="<?= base_url('assets/js/anti_click.js'); ?>"></script>
</body>
</html>
