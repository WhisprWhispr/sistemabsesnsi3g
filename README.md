# SISTEM ABSENSI KARYAWAN BERBASIS WEB

Aplikasi presensi dan pemantauan kehadiran karyawan berbasis web (*Web-Based Attendance Management System*) menggunakan **PHP Native**, **MySQL**, **Bootstrap 5**, **JavaScript Geolocation API**, **Leaflet.js (OpenStreetMap)**, **HTML5 Webcam/Canvas**, dan **Chart.js**.

Aplikasi ini dibangun dengan model pengembangan **Incremental** (Tahap 1 s.d. Tahap 8) sesuai standar Rekayasa Perangkat Lunak (RPL).

---

## 🚀 FITUR UTAMA SISTEM

### 1. Modul Pengguna / Karyawan
- **Pendaftaran & Autentikasi**: Registrasi akun baru, login dengan enkripsi kata sandi `password_hash()` (Bcrypt), dan logout.
- **Dashboard Karyawan**: Ringkasan status presensi harian (Pagi, Siang, Pulang), tombol aksi presensi cepat, dan 5 riwayat transaksi terakhir.
- **Profil Pengguna**: Lihat profil, ubah identitas diri, ganti kata sandi, dan unggah foto profil baru dengan *live image preview*.
- **Peta & Radius Kantor**: Memeriksa koordinat GPS (*Latitude* & *Longitude*), jarak aktual ke kantor (*Haversine formula*), dan status ketercakupan radius secara interaktif.
- **Presensi Multi-Periode & Multi-Tipe Kerja**:
  - Pilihan shift: **Absen Pagi**, **Absen Siang**, **Absen Pulang**.
  - Pilihan tipe kerja: **Di Kantor**, **WFH (Work From Home)**, **Dinas Luar**.
  - **Live Webcam Snapshot**: Pengambilan foto wajah langsung melalui kamera perangkat.
  - **Waktu Server PHP**: Waktu presensi dihitung berdasarkan jam server aktual (`Asia/Jakarta`).
  - **Pencegahan Duplikasi**: Mencegah absensi ganda pada jenis shift yang sama dalam 1 hari.
  - **Validasi Radius Kantor**: Menolak presensi tipe *Di Kantor* jika posisi berada di luar radius kantor.
- **Riwayat & Detail Presensi**: Riwayat presensi lengkap dengan filter tanggal/shift/status, foto bukti presensi, informasi perangkat browser (*Device Info*), dan peta titik presensi.

---

### 2. Modul Administrator
- **Dashboard Eksekutif**: 6 kartu indikator statistik harian (*Total Karyawan, Hadir Tepat Waktu, Terlambat, Tidak Hadir, WFH, Dinas Luar*), jam server digital, dan log aktivitas transaksi terbaru.
- **Grafik Statistik Interaktif (Chart.js)**:
  - Grafik Donat proporsi kehadiran hari ini.
  - Grafik Batang tren kehadiran 7 hari terakhir.
- **Manajemen Data Karyawan (CRUD)**: Lihat seluruh karyawan, cari & filter, tambah karyawan baru, edit data/ganti role/reset password, lihat rincian performa individu, dan hapus/nonaktifkan akun.
- **Monitoring Seluruh Data Presensi**: Pemantauan log absensi seluruh karyawan dengan filter dinamis.
- **Peta Titik Presensi Seluruh Karyawan**: Visualisasi sebaran seluruh pin GPS karyawan yang melakukan presensi hari ini pada peta Leaflet.
- **Rekapitulasi Laporan**:
  - **Rekap Harian**: Matriks kehadiran per tanggal lengkap dengan status shift.
  - **Rekap Mingguan**: Akumulasi kehadiran rentang 7 hari beserta bar persentase.
  - **Rekap Bulanan**: Akumulasi kehadiran per bulan dan tahun kalender.
- **Export Laporan**:
  - **Export Excel (.xls)**: Menghasilkan berkas spreadsheet berformat tabel rapi.
  - **Export PDF Resmi**: Format cetak laporan instansi lengkap dengan Kop Surat dan lembar tanda tangan pimpinan.
- **Pengaturan Sistem**:
  - **Pengaturan Jam Absensi**: Mengatur jam mulai, batas tepat waktu, dan jam selesai untuk shift pagi, siang, dan pulang.
  - **Pengaturan Lokasi & Radius Kantor**: Mengatur nama lokasi, koordinat latitude & longitude melalui *Point Picker Map* interaktif (klik atau geser pin di peta), serta radius presensi dalam meter.

---

## 🗺️ PERANCANGAN SISTEM

### Flowchart Sistem

<img width="1600" height="1174" alt="flowchart" src="https://github.com/user-attachments/assets/8c7793c6-603e-4236-9c84-515c0d8fe6ef" />


### Use Case Diagram (UML)

<img width="704" height="672" alt="uml" src="https://github.com/user-attachments/assets/915698b8-8eaa-4762-94a6-40e1f57b4fe9" />

---

## 🛠️ TEKNOLOGI YANG DIGUNAKAN

| Komponen | Teknologi |
|---|---|
| **Bahasa Pemrograman Backend** | PHP Native (Versi 7.4 / 8.0 / 8.1 / 8.2+) |
| **Basis Data** | MySQL / MariaDB (PDO Prepared Statements) |
| **Frontend Framework** | HTML5, CSS3, Bootstrap 5.3.3 & Bootstrap Icons 1.11.3 |
| **Peta & Geospasial** | Leaflet.js v1.9.4 & OpenStreetMap |
| **Geolokasi** | JavaScript Geolocation API & Formula Haversine |
| **Kamera & Foto** | MediaDevices API (Webcam) & HTML5 Canvas |
| **Grafik & Statistik** | Chart.js |
| **Web Server** | Apache (XAMPP) |

---

## 📂 STRUKTUR FOLDER PROYEK

```
Sistem_Absensi/
│
├── index.php                          # Routing awal berdasarkan status session & role
├── README.md                          # Dokumentasi lengkap sistem
│
├── config/
│   └── koneksi.php                    # Konfigurasi PDO, Zona Waktu (WIB), Helper Haversine & URL
│
├── database/
│   └── absensi.sql                    # Skema database, DDL, DML & Data Seeder Awal
│
├── assets/
│   ├── css/
│   │   └── style.css                  # Custom CSS styling modern responsif
│   └── js/
│       ├── lokasi.js                  # Geolocation API & Rumus Haversine JS
│       ├── maps.js                    # Leaflet Map renderer & circle radius
│       ├── absensi.js                 # Webcam snapshot controller
│       └── dashboard.js               # Visualisasi grafik Chart.js
│
├── uploads/
│   ├── profile/                       # Folder penyimpanan foto profil user
│   └── absensi/                       # Folder penyimpanan foto bukti presensi
│
├── auth/
│   ├── login.php                      # Halaman login
│   ├── proses_login.php               # Handler verifikasi kredensial & password hash
│   ├── register.php                   # Halaman registrasi karyawan baru
│   ├── proses_register.php            # Handler registrasi akun
│   ├── logout.php                     # Handler pembersihan sesi
│   └── cek_login.php                  # Middleware autentikasi & Role-Based Access Control (RBAC)
│
├── user/
│   ├── dashboard.php                  # Dashboard utama karyawan
│   ├── profile.php                    # Detail profil karyawan
│   └── edit_profile.php               # Form edit profil & upload foto
│
├── absensi/
│   ├── index.php                      # Form presensi interaktif (Kamera + GPS)
│   ├── absen_pagi.php                 # Shortcut presensi pagi
│   ├── absen_siang.php                # Shortcut presensi siang
│   ├── absen_pulang.php               # Shortcut presensi pulang
│   ├── proses_absen.php               # Backend handler validasi multi-layer & rekam presensi
│   ├── riwayat/
│   │   ├── index.php                  # Daftar riwayat presensi karyawan
│   │   └── detail.php                 # Rincian detail transaksi presensi & peta
│   └── maps/
│       └── lokasi_user.php            # Peta radius posisi karyawan vs kantor
│
├── admin/
│   ├── dashboard.php                  # Dashboard utama administrator & Chart.js
│   ├── users/
│   │   ├── index.php                  # Data seluruh karyawan
│   │   ├── tambah.php                 # Tambah karyawan baru
│   │   ├── edit.php                   # Edit karyawan
│   │   ├── detail.php                 # Rincian karyawan & riwayat
│   │   └── hapus.php                  # Hapus akun karyawan
│   ├── absensi/
│   │   ├── index.php                  # Monitoring seluruh absensi
│   │   └── detail.php                 # Redirector detail absensi
│   ├── maps/
│   │   └── maps_absensi.php           # Peta titik presensi seluruh karyawan
│   ├── rekap/
│   │   ├── index.php                  # Router rekap
│   │   ├── harian.php                 # Rekap harian
│   │   ├── mingguan.php               # Rekap mingguan
│   │   ├── bulanan.php                # Rekap bulanan
│   │   ├── export_excel.php           # Export laporan ke Excel (.xls)
│   │   └── export_pdf.php             # Export laporan ke format cetak PDF
│   └── pengaturan/
│       ├── index.php                  # Router pengaturan
│       ├── jam_absensi.php            # Pengaturan jam operasional & batas tepat waktu
│       └── lokasi_kantor.php          # Pengaturan lokasi kantor & radius via Map Picker
│
└── components/
    ├── navbar.php                     # Navbar atas dengan jam digital & profil
    ├── sidebar_user.php               # Sidebar khusus karyawan
    ├── sidebar_admin.php              # Sidebar khusus admin
    ├── footer.php                     # Footer & script global
    ├── alert.php                      # Flash alert message
    ├── card_absensi.php               # Info shift jam server
    └── maps.php                       # Assets loader Leaflet Maps
```

---

## 💻 PANDUAN INSTALASI & PENGGUNAAN DI XAMPP

1. **Jalankan XAMPP Control Panel**:
   - Klik tombol **Start** pada modul **Apache** dan **MySQL**.

2. **Import Database MySQL**:
   - Buka browser dan akses: `http://localhost/phpmyadmin`
   - Klik menu **Import** pada phpMyAdmin, lalu pilih file `database/absensi.sql` dari folder proyek.
   - Klik tombol **Go / Kirim** untuk mengeksekusi pembuatan database `sistem_absensi` beserta tabel dan data awal (*seeder*).

3. **Buka Aplikasi di Browser**:
   - Akses URL: `http://localhost/Sistem_Absensi/`

---

## 🔑 AKUN DEMO BAWAAN SISTEM

| Peran (Role) | Username | Password | Hak Akses |
|---|---|---|---|
| **Administrator** | `admin` | `admin123` | Akses penuh Panel Admin, Monitoring, Kelola Data, Rekap, Export, & Pengaturan |
| **Karyawan** | `karyawan` | `user123` | Akses Dashboard Karyawan, Form Presensi (GPS & Kamera), Riwayat, & Profil |

---

## 🔒 KEAMANAN SISTEM (SECURITY BEST PRACTICES)
1. **Enkripsi Kata Sandi**: Menggunakan algoritma `password_hash($password, PASSWORD_BCRYPT)` dan `password_verify()`. Tidak ada password dalam bentuk plaintext.
2. **Pencegahan SQL Injection**: Seluruh query database menggunakan **PDO Prepared Statements** berparameter bound.
3. **Pencegahan XSS**: Menggunakan `htmlspecialchars(ENT_QUOTES, 'UTF-8')` untuk sanitasi data output.
4. **Pencegahan Session Hijacking & Fixation**: Menerapkan `session_regenerate_id(true)` saat proses autentikasi berhasil.
5. **Validasi File Upload**: Validasi ekstensi whitelist (JPG, JPEG, PNG, WEBP), pengecekan MIME Type via `finfo_file`, batas ukuran maksimum 2MB, dan penyimpanan nama unik acak (`uniqid`).
6. **Validasi GPS Sisi Server**: Koordinat GPS dari browser diverifikasi ulang di server PHP dengan penghitungan jarak *Haversine Formula*.
