<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
check_auth(['karyawan', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('absensi/index.php'));
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. WAKTU ABSENSI WAJIB BERASAL DARI SERVER PHP
$tanggal_server = date('Y-m-d');
$jam_server     = date('H:i:s');

// 2. Ambil Input Form
$jenis_absensi = clean_input($_POST['jenis_absensi'] ?? '');
$jenis_kerja   = clean_input($_POST['jenis_kerja'] ?? 'kantor');
$latitude      = !empty($_POST['latitude']) ? (float) $_POST['latitude'] : null;
$longitude     = !empty($_POST['longitude']) ? (float) $_POST['longitude'] : null;
$foto_base64   = $_POST['foto_base64'] ?? '';
$keterangan    = clean_input($_POST['keterangan'] ?? '');

// Validasi Pilihan Sesi (2 Sesi: Pagi / Masuk dan Pulang)
if (!in_array($jenis_absensi, ['pagi', 'pulang'])) {
    set_flash('danger', 'Jenis absensi tidak valid.');
    header('Location: ' . base_url('absensi/index.php'));
    exit;
}

if (!in_array($jenis_kerja, ['kantor', 'wfh', 'dinas_luar'])) {
    $jenis_kerja = 'kantor';
}

try {
    // 3. Cek Duplikasi: Apakah user sudah pernah absen untuk jenis & tanggal ini?
    $stmt_check = $pdo->prepare("SELECT id FROM absensi WHERE user_id = ? AND tanggal = ? AND jenis_absensi = ?");
    $stmt_check->execute([$user_id, $tanggal_server, $jenis_absensi]);
    if ($stmt_check->fetch()) {
        set_flash('warning', "Anda sudah melakukan <strong>Absen " . ucfirst($jenis_absensi) . "</strong> hari ini.");
        header('Location: ' . base_url('user/dashboard.php'));
        exit;
    }

    // 4. Validasi Foto Bukti
    if (empty($foto_base64)) {
        set_flash('danger', 'Foto absensi wajah wajib diambil sebelum mengirimkan data.');
        header('Location: ' . base_url('absensi/index.php?jenis=' . $jenis_absensi));
        exit;
    }

    // 5. Ambil Pengaturan Lokasi Kantor dari Database
    $stmt_office = $pdo->query("SELECT * FROM lokasi_kantor ORDER BY id ASC LIMIT 1");
    $office = $stmt_office->fetch();
    $office_lat = $office ? (float) $office['latitude'] : -6.17539240;
    $office_lng = $office ? (float) $office['longitude'] : 106.82715280;
    $office_radius = $office ? (int) $office['radius'] : 100;

    // 6. Hitung Jarak Menggunakan Formula Haversine di Server
    $jarak = null;
    if ($latitude !== null && $longitude !== null) {
        $jarak = hitung_jarak($latitude, $longitude, $office_lat, $office_lng);
    } else {
        $latitude = $office_lat;
        $longitude = $office_lng;
        $jarak = 0;
    }

    // 8. Ambil Pengaturan Jam Absensi Dinamis dari Panel Admin
    $semua_jadwal = get_jadwal_absensi();
    $jam_rule = $semua_jadwal[$jenis_absensi] ?? null;

    $status = 'hadir';
    $pesan_sukses = "Absensi " . ucfirst($jenis_absensi) . " berhasil dicatat. Anda hadir tepat waktu.";

    if ($jam_rule) {
        $jam_mulai   = $jam_rule['jam_mulai'];
        $jam_batas   = $jam_rule['jam_batas'];
        $jam_selesai = $jam_rule['jam_selesai'];
        
        // 8a. Validasi Apakah Sesi Sudah Buka
        if ($jam_server < $jam_mulai) {
            set_flash('danger', "Presensi <strong>" . ucfirst($jenis_absensi) . "</strong> belum dibuka. Sesi dibuka mulai pukul <strong>" . substr($jam_mulai, 0, 5) . " WIB</strong>.");
            header('Location: ' . base_url('absensi/index.php'));
            exit;
        }

        // 8b. Validasi Apakah Sesi Sudah Melewati Batas Akhir Penutupan
        if ($jam_server > $jam_selesai) {
            set_flash('danger', "Presensi <strong>" . ucfirst($jenis_absensi) . "</strong> telah ditutup. Batas akhir absensi adalah pukul <strong>" . substr($jam_selesai, 0, 5) . " WIB</strong>.");
            header('Location: ' . base_url('absensi/index.php'));
            exit;
        }

        // 8c. Tentukan Status Kehadiran (Tepat Waktu vs Terlambat)
        if ($jenis_absensi === 'pagi') {
            if ($jam_server > $jam_batas) {
                $status = 'terlambat';
                $pesan_sukses = "Absensi Pagi berhasil dicatat. Status: <strong class='text-warning'>Terlambat</strong> (Pukul " . substr($jam_server, 0, 5) . " WIB, batas tepat waktu: " . substr($jam_batas, 0, 5) . " WIB).";
            } else {
                $status = 'hadir';
                $pesan_sukses = "Absensi Pagi berhasil dicatat. Status: <strong class='text-success'>Hadir Tepat Waktu</strong>.";
            }
        } else {
            $status = 'hadir';
            $pesan_sukses = "Absensi Pulang berhasil dicatat pada pukul " . substr($jam_server, 0, 5) . " WIB. Terima kasih.";
        }
    }

    // 9. Simpan File Foto dari Base64 ke Folder uploads/absensi/
    $foto_nama = null;
    if (preg_match('/^data:image\/(\w+);base64,/', $foto_base64, $type)) {
        $foto_data = substr($foto_base64, strpos($foto_base64, ',') + 1);
        $foto_data = base64_decode($foto_data);

        if ($foto_data !== false) {
            $ext = strtolower($type[1]) === 'jpeg' ? 'jpg' : strtolower($type[1]);
            $foto_nama = 'absen_' . $user_id . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext;
            $upload_dir = __DIR__ . '/../uploads/absensi/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            file_put_contents($upload_dir . $foto_nama, $foto_data);
        }
    }

    // 10. Ambil Informasi Perangkat (Device & User Agent)
    $device_info = get_device_info();
    $user_agent  = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown User Agent';

    // 11. Simpan Transaksi ke Database MySQL
    $stmt_insert = $pdo->prepare("
        INSERT INTO absensi (
            user_id, tanggal, jenis_absensi, jenis_kerja, jam_absen, 
            latitude, longitude, jarak, status, foto, 
            device_info, user_agent, keterangan
        ) VALUES (
            ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, 
            ?, ?, ?
        )
    ");

    $stmt_insert->execute([
        $user_id,
        $tanggal_server,
        $jenis_absensi,
        $jenis_kerja,
        $jam_server,
        $latitude,
        $longitude,
        $jarak,
        $status,
        $foto_nama,
        $device_info,
        $user_agent,
        $keterangan
    ]);

    // 12. Notifikasi & Redirect ke Dashboard
    catat_log('Presensi ' . ucfirst($jenis_absensi), 'Absensi', "Presensi {$jenis_absensi} berhasil dicatat (Status: {$status}, Kerja: {$jenis_kerja}, Jarak: {$jarak}m).", $user_id, $_SESSION['nama'] ?? 'Karyawan');
    set_flash($status === 'hadir' ? 'success' : 'warning', $pesan_sukses);
    header('Location: ' . base_url('user/dashboard.php'));
    exit;

} catch (PDOException $e) {
    set_flash('danger', 'Terjadi kesalahan sistem saat memproses absensi: ' . $e->getMessage());
    header('Location: ' . base_url('absensi/index.php'));
    exit;
}
