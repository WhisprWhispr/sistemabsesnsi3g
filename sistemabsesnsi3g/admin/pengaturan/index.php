<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');
header('Location: ' . base_url('admin/pengaturan/jam_absensi.php'));
exit;
