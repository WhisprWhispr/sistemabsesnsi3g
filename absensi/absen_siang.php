<?php
require_once __DIR__ . '/../config/koneksi.php';
// Absen Siang telah dinonaktifkan, dialihkan ke presensi utama
header('Location: ' . base_url('absensi/index.php'));
exit;
