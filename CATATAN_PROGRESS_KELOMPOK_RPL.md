# 📑 DOKUMEN LAPORAN PROGRES TAHAP II (WBS & PEMBAGIAN MODUL)
**Mata Kuliah:** Rekayasa Perangkat Lunak (RPL)  
**Semester:** 5 (TIF B)  
**Judul Proyek:** Sistem Informasi Absensi & Manajemen Karyawan Berbasis Biometrik Wajah dan Geofencing  
**Metodologi:** Agile / Incremental Development  
**Jumlah Anggota:** 9 Orang (Terbagi dalam 3 Sub-Kelompok)

---

## 📌 1. Deskripsi Proyek & Tujuan Sistem
Sistem ini dirancang untuk mengatasi permasalahan presensi manual dan potensi kecurangan presensi (*titip absen / joki*) pada instansi/perusahaan dengan menerapkan verifikasi ganda:
1. **Biometrik Face Recognition (AI/Face-API)**: Validasi kecocokan biometrik wajah karyawan secara *realtime* terhadap foto master profil terdaftar, dilengkapi perlindungan *Single Face Detection* (mencegah joki absen).
2. **Geofencing & Geolocation (GPS)**: Validasi radius lokasi fisik menggunakan formula *Haversine* untuk memastikan karyawan berada di area kantor yang ditentukan.
3. **Approval & Security Lifecycle**: Alur persetujuan akun mandiri karyawan oleh Administrator, rekam jejak *Audit Log*, dan manajemen perizinan/cuti.

---

## 👥 2. Struktur Pembagian Kerja (WBS - 9 Anggota / 3 Sub-Kelompok)

```mermaid
graph TD
    System[Sistem Absensi & Manajemen Karyawan]
    
    System --> Kel1[Sub-Kelompok 1: Auth, User Management & Security]
    System --> Kel2[Sub-Kelompok 2: Biometrik Face Recognition & Geofencing]
    System --> Kel3[Sub-Kelompok 3: Modul Izin/Cuti, Rekapitulasi & Dashboard]

    Kel1 --> K1_1[Registrasi NIK, WA, Master Wajah]
    Kel1 --> K1_2[Approval Akun: Pending / Aktif / Tolak]
    Kel1 --> K1_3[Audit Log & Role Security]

    Kel2 --> K2_1[Face-API.js AI Scanner & Single Face Guard]
    Kel2 --> K2_2[Geolocation GPS & Radius Geofencing]
    Kel2 --> K2_3[Logika Shift: Hadir, Terlambat, Pulang]

    Kel3 --> K3_1[Workflow Pengajuan Izin/Sakit/Cuti & Bukti]
    Kel3 --> K3_2[Dashboard Realtime & Notifikasi Alert]
    Kel3 --> K3_3[Rekapitulasi, Filter & Export Laporan]
```

---

### 🔹 SUB-KELOMPOK 1: Autentikasi, Manajemen Pengguna & Keamanan Sistem
* **Jumlah Anggota:** 3 Orang
* **Fokus Utama:** Mengelola siklus hidup data pengguna (*User Lifecycle*), hak akses (*Role-Based Access Control*), mekanisme persetujuan akun, dan keamanan audit.
* **Rincian Modul & Tugas:**
  1. **Autentikasi & Registrasi Karyawan:**
     - Membuat form pendaftaran lengkap: NIK, Nama Lengkap, Nomor WhatsApp, Departemen, Jabatan, Status Kerja (Tetap, Kontrak, Magang, Harian), serta upload **Foto Master Biometrik**.
     - Mengembangkan mekanisme enkripsi password (Bcrypt) dan session guard terproteksi (login strictly mencocokkan password_verify).
     - **Fitur Reset Password Mandiri (`auth/lupa_password.php`)**: Memungkinkan karyawan yang lupa kata sandi untuk mereset sandi secara mandiri menggunakan verifikasi identitas NIK dan email terdaftar.
  2. **Workflow Persetujuan Akun & Notifikasi WhatsApp (`admin/users/status.php`):**
     - Mengimplementasikan status akun bawaan `pending` saat pendaftaran mandiri.
     - Halaman admin untuk memvalidasi pendaftar: **Setujui (Aktif)** atau **Tolak Akun dengan alasan penolakan**.
     - **WhatsApp Notification Integration:** Menghasilkan tombol notifikasi otomatis langsung ke nomor WhatsApp karyawan saat akun disetujui / ditolak.
  3. **Manajemen Data Karyawan (CRUD):**
     - Pengelolaan data identitas karyawan, integrasi tombol *Chat WhatsApp* langsung, filter status kepegawaian.
  4. **Keamanan & Audit Trail (Log Aktivitas):**
     - Pencatatan seluruh aksi penting ke tabel `audit_log` (Login, Logout, Transaksi Absen, Approval Akun, Update Profil, Reset Password).
* **Daftar File yang Dikelola:**
  - `auth/login.php`, `auth/proses_login.php`, `auth/lupa_password.php`
  - `auth/register.php`, `auth/proses_register.php`
  - `auth/cek_login.php`, `auth/logout.php`
  - `admin/users/index.php`, `admin/users/tambah.php`, `admin/users/edit.php`, `admin/users/detail.php`, `admin/users/status.php`
  - `admin/audit_log/index.php`
* **Entitas Tabel Database:** `users`, `audit_log`

---

### 🔹 SUB-KELOMPOK 2: Engine Presensi Biometrik Wajah & Geofencing GPS
* **Jumlah Anggota:** 3 Orang
* **Fokus Utama:** Mengembangkan *core engine* presensi cerdas berbasis kecerdasan buatan (*Artificial Intelligence*) pada sisi klien dan verifikasi koordinat bumi.
* **Rincian Modul & Tugas:**
  1. **Biometric Face Recognition (Face-API.js & TensorFlow):**
     - Integrasi kamera depan/webcam dengan efek *mirroring* natural.
     - **Single Face Guard:** Membatasi deteksi hanya boleh **1 wajah**. Jika terdeteksi lebih dari 1 wajah atau wajah tidak dikenali, sistem otomatis mengunci tombol submit.
     - **Biometric Descriptor Matcher:** Membandingkan vektor wajah live dengan foto master profil terdaftar (*Euclidean distance threshold <= 0.55*).
     - **AI Liveness Blink Detection:** Algoritma *Eye Aspect Ratio (EAR)* dari 68 facial landmarks untuk memverifikasi kedipan mata hidup secara nyata (anti-spoofing foto/layar).
  2. **GPS Geolocation & Geofencing:**
     - Mengambil koordinat lintang & bujur (*Latitude/Longitude*) via *HTML5 Geolocation API*.
     - Menghitung jarak presisi ke titik koordinat kantor dengan *Haversine Formula*.
     - Menyediakan fleksibilitas presensi (Bebas lokasi di mana saja namun jarak aktual tetap tercatat akurat ke database & audit log).
  3. **Logika Waktu & Status Shift:**
     - Deteksi otomatis shift aktif berdasarkan jam server saat ini.
     - Penguncian otomatis opsi shift yang belum dibuka atau sudah lewat jam operasional.
* **Daftar File yang Dikelola:**
  - `absensi/index.php`, `absensi/proses_absen.php`, `absensi/kamera.php`
  - `assets/js/face-api.min.js`, `assets/js/absensi.js`, `assets/js/lokasi.js`
  - `admin/pengaturan/lokasi_absensi.php`, `admin/pengaturan/jam_absensi.php`
* **Entitas Tabel Database:** `absensi`, `lokasi_kantor`

---

### 🔹 SUB-KELOMPOK 3: Modul Perizinan & Cuti, Reporting Rekapitulasi & Dashboard Monitoring
* **Jumlah Anggota:** 3 Orang
* **Fokus Utama:** Mengelola alur pengajuan izin tidak hadir (izin, sakit, cuti), visualisasi data analitik untuk pimpinan, rekapitulasi data presensi, serta pemetaan sebaran lokasi.
* **Rincian Modul & Tugas:**
  1. **Modul Pengajuan & Persetujuan Izin/Cuti:**
     - Form pengajuan izin/sakit/cuti oleh karyawan lengkap dengan tanggal mulai, tanggal selesai, alasan, dan upload bukti pendukung (surat dokter / surat dinas).
     - Halaman review dan persetujuan/penolakan izin oleh Administrator beserta catatan balasan admin dan notifikasi real-time.
  2. **Dashboard Monitoring Realtime:**
     - Tampilan statistik eksekutif: Total Karyawan, Hadir Hari Ini, Terlambat, Izin/Cuti, Alpha, WFH, Dinas Luar.
     - Badge notifikasi pendaftaran pending dan permohonan izin yang butuh respon segera.
     - Stream *Live Audit Log Widget* di dashboard.
     - Widget rangkuman izin & cuti dua tab terintegrasi.
  3. **Visualisasi Peta Sebaran Presensi (Maps Analytics):**
     - Menampilkan titik-titik lokasi presensi seluruh karyawan pada peta interaktif (*Leaflet.js & OpenStreetMap*).
  4. **Rekapitulasi & Ekspor Laporan Presensi:**
     - Rekap harian, mingguan, dan bulanan berbasis 2 sesi presensi (Absen Pagi Masuk & Absen Pulang).
     - Filter laporan berdasarkan rentang tanggal, departemen, dan nama karyawan.
     - Fitur cetak laporan (Print Friendly) dan ekspor data ke Excel (*Spreadsheet*).
* **Daftar File yang Dikelola:**
  - `admin/dashboard.php`, `user/dashboard.php`
  - `user/izin/index.php`, `user/izin/ajukan.php`, `user/izin/detail.php`
  - `admin/izin/index.php`, `admin/izin/detail.php`, `admin/izin/proses_approval.php`
  - `admin/rekap/index.php`, `admin/rekap/harian.php`, `admin/rekap/mingguan.php`, `admin/rekap/bulanan.php`, `admin/rekap/cetak.php`, `admin/rekap/export_excel.php`
  - `admin/maps/maps_absensi.php`
  - `absensi/riwayat/index.php`, `absensi/riwayat/detail.php`
* **Entitas Tabel Database:** `pengajuan_izin`

---

## 🗄️ 3. Struktur Basis Data (Database Schema)

| Nama Tabel | Fungsi Utama | Relasi Kunci |
| :--- | :--- | :--- |
| **`users`** | Menyimpan identitas karyawan, NIK, No WA, status kerja, foto master, password hash, status approval (`pending`, `aktif`, `nonaktif`). | `id` (PK) |
| **`absensi`** | Menyimpan transaksi presensi harian, jam masuk/pulang, koordinat GPS, jarak ke kantor, status kehadiran, foto webcam. | `user_id` (FK -> `users.id`) ON DELETE CASCADE |
| **`pengajuan_izin`** | Menyimpan pengajuan izin/sakit/cuti, tanggal, keterangan, file bukti, status approval (`pending`, `disetujui`, `ditolak`). | `user_id` (FK -> `users.id`) ON DELETE CASCADE |
| **`jam_absensi`** | Menyimpan konfigurasi batas jam operasional absensi (Pagi & Pulang). | `id` (PK) |
| **`lokasi_kantor`** | Menyimpan titik koordinat kantor (Lat, Lng) dan radius toleransi jarak meter. | `id` (PK) |
| **`audit_log`** | Merekam jejak audit keamanan seluruh aktivitas penting sistem (IP Address, User Agent, aksi). | `user_id` (FK -> `users.id`) |

---

## 🎓 4. Panduan Menjawab Pertanyaan Dosen RPL

### Q1: Apa alasan memilih arsitektur Client-Side Face Recognition (Face-API.js)?
> **Jawaban:**  
> *"Dengan memproses deteksi dan ekstraksi fitur wajah di sisi klien (browser) menggunakan WebGL & WebAssembly via Face-API.js, beban komputasi server berkurang secara drastis, sehingga server tetap ringan dan waktu respon validasi presensi menjadi instan tanpa lag jaringan."*

### Q2: Bagaimana sistem mencegah kecurangan presensi (Fake GPS / Joki Wajah)?
> **Jawaban:**  
> *"Sistem menggunakan **Multi-Layer Validation**:  
> 1. **Lapisan Biometrik AI:** Wajib lolos Single Face Guard (hanya 1 wajah), kemiripan Euclidean Distance dengan master avatar terdaftar, dan AI Liveness Blink Detection (kedipan mata).  
> 2. **Lapisan Lokasi:** Menghitung jarak Haversine GPS terhadap koordinat resmi instansi.  
> 3. **Lapisan Jejak:** Menyimpan foto webcam saat presensi dan rekam jejak perangkat pada `audit_log` sebagai bukti otentik."*

### Q3: Mengapa alur persetujuan akun karyawan (Approval Workflow) diperlukan?
> **Jawaban:**  
> *"Untuk menjamin integritas basis data. Pendaftaran mandiri karyawan tidak otomatis aktif agar Administrator dapat memvalidasi keabsahan NIK, departemen, dan foto master biometrik sebelum karyawan diberi akses melakukan absensi."*

---
*Dokumen ini dibuat sebagai acuan resmi pengerjaan proyek mata kuliah Rekayasa Perangkat Lunak.*

