<?php
require_once __DIR__ . '/../config/koneksi.php';
$active_tab = ($_GET['tab'] ?? '') === 'syarat' ? 'syarat' : 'privasi';

// Tentukan URL fallback tujuan tombol Kembali yang cerdas
$fallback_back_url = base_url('auth/login.php');

if (!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST']) !== false) {
    $fallback_back_url = $_SERVER['HTTP_REFERER'];
} elseif (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        $fallback_back_url = base_url('admin/dashboard.php');
    } else {
        $fallback_back_url = base_url('user/dashboard.php');
    }
} elseif (isset($_GET['from']) && $_GET['from'] === 'register') {
    $fallback_back_url = base_url('auth/register.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi & Syarat Ketentuan - Sistem Absensi Karyawan</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.1'); ?>">
    <style>
        .legal-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            padding: 40px 20px;
            text-align: center;
            border-radius: 0 0 24px 24px;
        }
        .legal-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--card-border);
            overflow: hidden;
            margin-top: -25px;
        }
        .nav-pills .nav-link {
            font-weight: 600;
            border-radius: 10px;
            padding: 10px 20px;
            color: #475569;
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary-color);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        }
    </style>
</head>
<body class="bg-light">

    <!-- Header Section -->
    <header class="legal-header">
        <div class="container" style="max-width: 860px;">
            <div class="mb-3">
                <img src="<?= base_url('assets/img/logo-icon.svg'); ?>" alt="Logo Absensi" width="56" height="56" class="rounded-3 shadow">
            </div>
            <h2 class="fw-bold mb-1">Kebijakan Privasi & Ketentuan Layanan</h2>
            <p class="text-white-50 mb-0">Sistem Absensi Karyawan &bull; Pedoman Kedisiplinan & Perlindungan Data</p>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="container mb-5" style="max-width: 860px;">
        <div class="legal-card p-4 p-md-5">
            
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center pb-4 mb-4 border-bottom gap-3">
                <ul class="nav nav-pills gap-2" id="legalTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $active_tab === 'privasi' ? 'active' : ''; ?>" id="tab-privasi" data-bs-toggle="pill" data-bs-target="#content-privasi" type="button" role="tab" aria-selected="<?= $active_tab === 'privasi' ? 'true' : 'false'; ?>">
                            <i class="bi bi-shield-lock-fill me-1"></i> Kebijakan Privasi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $active_tab === 'syarat' ? 'active' : ''; ?>" id="tab-syarat" data-bs-toggle="pill" data-bs-target="#content-syarat" type="button" role="tab" aria-selected="<?= $active_tab === 'syarat' ? 'true' : 'false'; ?>">
                            <i class="bi bi-exclamation-octagon-fill me-1"></i> Syarat & Ketentuan Tegas
                        </button>
                    </li>
                </ul>

                <div>
                    <a href="<?= htmlspecialchars($fallback_back_url); ?>" id="btnKembali" onclick="handleKembali(event)" class="btn btn-outline-secondary btn-sm px-3 rounded-pill fw-semibold shadow-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="tab-content" id="legalTabsContent">
                <!-- TAB 1: KEBIJAKAN PRIVASI -->
                <div class="tab-pane fade <?= $active_tab === 'privasi' ? 'show active' : ''; ?>" id="content-privasi" role="tabpanel">
                    <div class="alert alert-info border-0 rounded-4 mb-4 p-3 d-flex align-items-center gap-3">
                        <i class="bi bi-shield-check fs-2 text-info"></i>
                        <div>
                            <div class="fw-bold text-dark">Komitmen Keamanan & Perlindungan Privasi</div>
                            <small class="text-muted">Kami menjunjung tinggi kerahasiaan data karyawan dan mematuhi asas perlindungan data pribadi sesuai perundang-undangan di Republik Indonesia.</small>
                        </div>
                    </div>

                    <h5 class="fw-bold text-dark mt-4 mb-3">1. Informasi Data yang Dikumpulkan</h5>
                    <p class="text-secondary">Dalam memfasilitasi pencatatan kehadiran kerja dan manajemen kepegawaian, Sistem Absensi Karyawan memproses data berikut:</p>
                    <ul class="text-secondary mb-4 ps-3">
                        <li class="mb-2"><strong>Data Identitas Pribadi:</strong> Nama Lengkap, Nomor Induk Kependudukan (NIK), alamat surel (email), nomor telepon WhatsApp aktif, posisi jabatan, departemen, dan shift penugasan.</li>
                        <li class="mb-2"><strong>Data Lokasi Geografis (GPS):</strong> Titik koordinat garis lintang (latitude) dan garis bujur (longitude) perangkat pada saat karyawan melakukan absensi Masuk dan Pulang.</li>
                        <li class="mb-2"><strong>Data Biometrik & Visual:</strong> Foto profil akun karyawan dan swafoto wajah (selfie) real-time yang diambil langsung pada saat proses absensi atau lampiran bukti izin/cuti.</li>
                        <li class="mb-2"><strong>Informasi Log Teknis:</strong> Alamat IP (Internet Protocol), peramban (browser), sistem operasi, dan waktu aktivitas absensi untuk audit keamanan.</li>
                    </ul>

                    <h5 class="fw-bold text-dark mt-4 mb-3">2. Tujuan Penggunaan Data</h5>
                    <p class="text-secondary">Data yang dihimpun hanya digunakan secara eksklusif untuk kepentingan:</p>
                    <ul class="text-secondary mb-4 ps-3">
                        <li class="mb-2">Validasi kehadiran kerja harian (kehadiran tepat waktu, keterlambatan, dinas luar, atau bekerja dari rumah/WFH).</li>
                        <li class="mb-2">Penyusunan rekapitulasi presensi, evaluasi kinerja kedisiplinan, dan perhitungan hak tunjangan kehadiran dalam penggajian (payroll).</li>
                        <li class="mb-2">Verifikasi permohonan izin sakit, cuti tahunan, dan persetujuan lembur oleh pihak manajemen/HRD.</li>
                        <li class="mb-2">Pencegahan manipulasi lokasi fiktif dan pemalsuan data kehadiran.</li>
                    </ul>

                    <h5 class="fw-bold text-dark mt-4 mb-3">3. Keamanan Data & Larangan Distribusi</h5>
                    <p class="text-secondary">
                        Seluruh kata sandi akun dienkripsi secara aman searah menggunakan standar Bcrypt. Data absensi disimpan dalam basis data dengan proteksi akses berjenjang. Pihak manajemen <strong>TIDAK PERNAH</strong> dan <strong>TIDAK AKAN</strong> memperjualbelikan, menyewakan, atau menyebarkan data pribadi karyawan kepada entitas pihak ketiga di luar kepentingan operasional perusahaan.
                    </p>

                    <h5 class="fw-bold text-dark mt-4 mb-3">4. Hak Akses Karyawan</h5>
                    <p class="text-secondary">
                        Setiap karyawan memiliki hak penuh untuk mengakses dan memantau riwayat absensi pribadinya melalui dashboard sistem, serta mengajukan klarifikasi resmi kepada Administrator/HRD jika terdapat ketidaksesuaian data akibat kendala teknis perangkat.
                    </p>
                </div>

                <!-- TAB 2: SYARAT & KETENTUAN TEGAS -->
                <div class="tab-pane fade <?= $active_tab === 'syarat' ? 'show active' : ''; ?>" id="content-syarat" role="tabpanel">
                    <div class="alert alert-danger border-0 rounded-4 mb-4 p-3 d-flex align-items-center gap-3">
                        <i class="bi bi-exclamation-triangle-fill fs-2 text-danger"></i>
                        <div>
                            <div class="fw-bold text-dark">Ketentuan Integritas & Disiplin Kerja Mutlak</div>
                            <small class="text-muted">Setiap karyawan terikat pada aturan kedisiplinan tanpa toleransi (Zero Tolerance) terhadap kecurangan presensi.</small>
                        </div>
                    </div>

                    <h5 class="fw-bold text-dark mt-4 mb-3">1. Kewajiban & Tanggung Jawab Karyawan</h5>
                    <ul class="text-secondary mb-4 ps-3">
                        <li class="mb-2">Karyawan wajib melakukan absensi secara mandiri menggunakan akun dan perangkat pribadinya.</li>
                        <li class="mb-2">Karyawan wajib mengaktifkan izin GPS dengan akurasi tinggi dan izin akses kamera pada peramban web saat melakukan absensi.</li>
                        <li class="mb-2">Absensi WFO (Kantor) wajib dilakukan di dalam radius lokasi kantor yang telah ditentukan oleh perusahaan.</li>
                        <li class="mb-2">Absensi WFH atau Dinas Luar hanya diperbolehkan apabila telah mendapatkan izin/penugasan resmi dari atasan yang berwenang.</li>
                    </ul>

                    <h5 class="fw-bold text-danger mt-4 mb-3">2. Larangan Keras (Zero Tolerance Policy)</h5>
                    <p class="text-secondary">Pelanggaran berikut merupakan bentuk kecurangan berat dan dilarang keras:</p>
                    <div class="p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-4 mb-4">
                        <ul class="text-dark mb-0 ps-3">
                            <li class="mb-2"><strong>Dilarang Menggunakan Fake GPS:</strong> Penggunaan aplikasi Fake GPS, location mocking, spoofer, emulator, atau VPN/proxy untuk memalsukan posisi keberadaan.</li>
                            <li class="mb-2"><strong>Dilarang Praktik Joki / Titip Absen:</strong> Memberikan hak akses/kata sandi kepada pihak lain agar diabsenkan, atau melakukan absensi untuk karyawan lain.</li>
                            <li class="mb-2"><strong>Dilarang Memanipulasi Swafoto Kamera:</strong> Menyorot foto cetak, foto pada layar HP/laptop lain, foto orang lain, atau menggunakan perangkat lunak virtual camera.</li>
                            <li class="mb-2"><strong>Dilarang Meretas Sistem:</strong> Mencoba membobol keamanan sistem, mengubah skrip aplikasi, atau memanipulasi basis data server.</li>
                        </ul>
                    </div>

                    <h5 class="fw-bold text-danger mt-4 mb-3">3. Sanksi Disipliner yang Diterapkan</h5>
                    <p class="text-secondary">Karyawan yang terbukti melakukan pelanggaran terhadap ketentuan di atas akan dikenakan sanksi tegas secara berjenjang:</p>
                    <ol class="text-secondary mb-4 ps-3">
                        <li class="mb-2"><strong>Pembatalan Absensi (Alpha/Mangkir):</strong> Presensi yang terbukti curang langsung dibatalkan, dihitung sebagai alpa/mangkir tanpa hak tunjangan kehadiran hari tersebut.</li>
                        <li class="mb-2"><strong>Penerbitan Surat Peringatan (SP):</strong> Penerbitan SP 1, SP 2, atau SP 3 langsung sesuai tingkat keparahan pelanggaran integritas.</li>
                        <li class="mb-2"><strong>Pemotongan Insentif / Tunjangan Kinerja:</strong> Pemotongan tunjangan operasional bulanan sesuai kebijakan manajemen.</li>
                        <li class="mb-2"><strong>Pemutusan Hubungan Kerja (PHK) Secara Tidak Hormat:</strong> Pemecatan langsung atas dasar pelanggaran berat etika dan kejujuran kerja.</li>
                        <li class="mb-2"><strong>Tindakan Hukum Pidana:</strong> Tindakan pemalsuan identitas atau kerugian perusahaan akan dilaporkan kepada pihak Kepolisian berdasarkan UU ITE dan KUHP RI.</li>
                    </ol>

                    <h5 class="fw-bold text-dark mt-4 mb-3">4. Penerimaan & Kepatuhan</h5>
                    <p class="text-secondary mb-0">
                        Dengan mengakses dan menggunakan Sistem Absensi Karyawan, Anda secara sadar menyetujui untuk terikat dan patuh pada seluruh Syarat & Ketentuan ini demi menjunjung tinggi integritas, keadilan, dan profesionalitas bersama.
                    </p>
                </div>
            </div>

            <!-- Footer Card -->
            <div class="mt-5 pt-4 border-top text-center text-muted small">
                &copy; <?= date('Y'); ?> <strong>Sistem Absensi Karyawan</strong> - All rights reserved.
            </div>
        </div>
    </main>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Proteksi Anti Klik Kanan -->
    <script src="<?= base_url('assets/js/anti_click.js'); ?>"></script>

    <script>
        function handleKembali(e) {
            // 1. Jika ada riwayat halaman sebelumnya dalam sesi website yang sama, kembali secara native
            if (window.history.length > 1 && document.referrer && document.referrer.includes(window.location.hostname)) {
                e.preventDefault();
                window.history.back();
                return;
            }

            // 2. Jika dibuka di tab baru (via target="_blank"), coba tutup tab browser
            if (window.opener) {
                e.preventDefault();
                window.close();
                // Jika browser memblokir penutupan tab otomatis, arahkan ke fallback
                setTimeout(() => {
                    window.location.href = '<?= $fallback_back_url; ?>';
                }, 150);
                return;
            }

            // 3. Fallback jika dibuka langsung (direct link): arahkan ke halaman utama/asal
            window.location.href = '<?= $fallback_back_url; ?>';
        }
    </script>
</body>
</html>

