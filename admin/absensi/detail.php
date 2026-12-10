<?php
require_once __DIR__ . '/../../auth/cek_login.php';
check_auth('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
header('Location: ' . base_url('absensi/riwayat/detail.php?id=' . $id));
exit;
