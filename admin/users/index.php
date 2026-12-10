<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../auth/cek_login.php';
cek_akses(['admin']);

$keyword = clean_input($_GET['keyword'] ?? '');
$role_filter = clean_input($_GET['role'] ?? '');
$status_filter = clean_input($_GET['status'] ?? '');
$dept_filter = clean_input($_GET['departemen'] ?? '');

$query = "SELECT u.*, s.nama_shift, s.jam_masuk, s.jam_pulang 
          FROM users u 
          LEFT JOIN shift_kerja s ON u.shift_id = s.id 
          WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (u.nama LIKE :keyword OR u.username LIKE :keyword OR u.email LIKE :keyword OR u.jabatan LIKE :keyword)";
    $params[':keyword'] = "%{$keyword}%";
}
if (!empty($role_filter)) {
    $query .= " AND u.role = :role";
    $params[':role'] = $role_filter;
}
if (!empty($status_filter)) {
    $query .= " AND u.status = :status";
    $params[':status'] = $status_filter;
}
if (!empty($dept_filter)) {
    $query .= " AND u.departemen = :departemen";
    $params[':departemen'] = $dept_filter;
}

$query .= " ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users_list = $stmt->fetchAll();

$dept_list = $pdo->query("SELECT DISTINCT departemen FROM users WHERE departemen IS NOT NULL AND departemen != '' ORDER BY departemen ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Karyawan - Panel Admin</title>
    <!-- Favicon & Icons -->
    <?php include __DIR__ . '/../../components/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
</head>
<body class="bg-light">

<div class="app-layout">
    <?php include __DIR__ . '/../../components/sidebar_admin.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../../components/navbar.php'; ?>

        <div class="content-wrapper p-3 p-md-4">
            <?php include __DIR__ . '/../../components/alert.php'; ?>

            <!-- Page Title -->
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-2">
                <div>
                    <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-people-fill text-primary me-2"></i> Data Seluruh Karyawan</h4>
                    <p class="text-muted mb-0">Kelola akun, jabatan, departemen, shift kerja, dan status operasional karyawan</p>
                </div>
                <div>
                    <a href="<?= base_url('admin/users/tambah.php'); ?>" class="btn btn-primary fw-semibold rounded-pill px-4 shadow-sm">
                        <i class="bi bi-person-plus-fill me-1"></i> Tambah Karyawan Baru
                    </a>
                </div>
            </div>

            <!-- Card Filter & Search -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-body p-3">
                    <form action="" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-muted">Cari Nama / Username / Jabatan</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" name="keyword" placeholder="Ketik kata kunci..." value="<?= htmlspecialchars($keyword); ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold text-muted">Departemen</label>
                            <select class="form-select form-select-sm rounded-3" name="departemen">
                                <option value="">Semua Dept</option>
                                <?php foreach ($dept_list as $dp): ?>
                                    <option value="<?= $dp; ?>" <?= ($dept_filter === $dp) ? 'selected' : ''; ?>><?= htmlspecialchars($dp); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold text-muted">Role</label>
                            <select class="form-select form-select-sm rounded-3" name="role">
                                <option value="">Semua Role</option>
                                <option value="karyawan" <?= ($role_filter === 'karyawan') ? 'selected' : ''; ?>>Karyawan</option>
                                <option value="admin" <?= ($role_filter === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold text-muted">Status</label>
                            <select class="form-select form-select-sm rounded-3" name="status">
                                <option value="">Semua Status</option>
                                <option value="pending" <?= ($status_filter === 'pending') ? 'selected' : ''; ?>>⏳ Pending (Menunggu Izin)</option>
                                <option value="aktif" <?= ($status_filter === 'aktif') ? 'selected' : ''; ?>>✓ Aktif</option>
                                <option value="nonaktif" <?= ($status_filter === 'nonaktif') ? 'selected' : ''; ?>>✕ Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm rounded-pill flex-grow-1">Filter</button>
                            <a href="<?= base_url('admin/users/index.php'); ?>" class="btn btn-light btn-sm rounded-pill border" title="Reset">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Data Karyawan -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-person-lines-fill me-2 text-primary"></i> Daftar Pengguna Terdaftar</h6>
                    <div class="d-flex gap-2">
                        <?php 
                        $pending_count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
                        if ($pending_count > 0): 
                        ?>
                            <a href="<?= base_url('admin/users/index.php?status=pending'); ?>" class="badge bg-warning text-dark text-decoration-none d-flex align-items-center gap-1 border">
                                <i class="bi bi-exclamation-circle-fill"></i> <?= $pending_count; ?> Menunggu Persetujuan
                            </a>
                        <?php endif; ?>
                        <span class="badge bg-light text-dark border">Total: <?= count($users_list); ?> Akun</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-muted small text-uppercase">
                                <tr>
                                    <th style="width: 50px;" class="text-center ps-3">No</th>
                                    <th>Karyawan</th>
                                    <th>Jabatan & Dept</th>
                                    <th>Shift Kerja</th>
                                    <th>Username & Email</th>
                                    <th>Peran</th>
                                    <th>Status</th>
                                    <th class="text-center pe-3" style="width: 180px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users_list)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                                            Tidak ada data karyawan yang sesuai.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($users_list as $row): 
                                        $avatar = !empty($row['foto']) && $row['foto'] !== 'default-user.png' && file_exists(__DIR__ . '/../../uploads/profile/' . $row['foto'])
                                            ? base_url('uploads/profile/' . $row['foto'])
                                            : 'https://ui-avatars.com/api/?name=' . urlencode($row['nama']) . '&background=2563eb&color=fff';
                                    ?>
                                        <tr class="<?= ($row['status'] === 'pending') ? 'table-warning bg-opacity-25' : ''; ?>">
                                            <td class="text-center text-muted ps-3"><?= $no++; ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="<?= $avatar; ?>" class="rounded-circle border object-fit-cover shadow-sm" width="38" height="38" alt="">
                                                    <div>
                                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']); ?></div>
                                                        <small class="text-muted">ID: #USR-<?= $row['id']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($row['jabatan'] ?? 'Staff'); ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($row['departemen'] ?? 'Umum'); ?></small>
                                            </td>
                                            <td>
                                                <?php if (!empty($row['nama_shift'])): ?>
                                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill">
                                                        <i class="bi bi-clock me-1"></i><?= htmlspecialchars($row['nama_shift']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">Default</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="font-monospace text-dark small fw-bold">@<?= htmlspecialchars($row['username']); ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($row['email']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge <?= ($row['role'] === 'admin') ? 'bg-primary' : 'bg-secondary'; ?> text-capitalize rounded-pill px-3 py-1">
                                                    <?= $row['role']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] === 'pending'): ?>
                                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1 border border-warning">
                                                        <i class="bi bi-hourglass-split me-1"></i>Pending
                                                    </span>
                                                <?php elseif ($row['status'] === 'aktif'): ?>
                                                    <span class="badge bg-success text-white rounded-pill px-3 py-1">
                                                        <i class="bi bi-check-circle me-1"></i>Aktif
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger text-white rounded-pill px-3 py-1">
                                                        <i class="bi bi-x-circle me-1"></i>Nonaktif
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center pe-3">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <?php if ($row['status'] === 'pending'): ?>
                                                        <a href="<?= base_url('admin/users/status.php?id=' . $row['id'] . '&action=setujui'); ?>" class="btn btn-sm btn-success rounded-pill px-2 py-1 shadow-sm" title="Setujui & Aktifkan Akun" onclick="return confirm('Setujui akun <?= htmlspecialchars($row['nama']); ?> dan berikan izin login?');">
                                                            <i class="bi bi-check-lg me-1"></i>Setujui
                                                        </a>
                                                        <a href="<?= base_url('admin/users/status.php?id=' . $row['id'] . '&action=tolak'); ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1" title="Tolak Akun" onclick="return confirm('Tolak pendaftaran akun <?= htmlspecialchars($row['nama']); ?>?');">
                                                            <i class="bi bi-x-lg"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= base_url('admin/users/detail.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-info rounded-circle" style="width:32px;height:32px;padding:0;line-height:32px;" title="Lihat Detail">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="<?= base_url('admin/users/edit.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-warning rounded-circle" style="width:32px;height:32px;padding:0;line-height:32px;" title="Edit Akun">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                                            <?php if ($row['status'] === 'aktif'): ?>
                                                                <a href="<?= base_url('admin/users/status.php?id=' . $row['id'] . '&action=nonaktif'); ?>" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:32px;height:32px;padding:0;line-height:32px;" title="Nonaktifkan Akun" onclick="return confirm('Nonaktifkan akun <?= htmlspecialchars($row['nama']); ?>?');">
                                                                    <i class="bi bi-person-slash"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="<?= base_url('admin/users/status.php?id=' . $row['id'] . '&action=aktif'); ?>" class="btn btn-sm btn-outline-success rounded-circle" style="width:32px;height:32px;padding:0;line-height:32px;" title="Aktifkan Akun">
                                                                    <i class="bi bi-person-check"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                            <a href="<?= base_url('admin/users/hapus.php?id=' . $row['id']); ?>" class="btn btn-sm btn-outline-danger rounded-circle" style="width:32px;height:32px;padding:0;line-height:32px;" title="Hapus Akun" onclick="return confirm('Apakah Anda yakin ingin menghapus permanen akun <?= htmlspecialchars($row['nama']); ?>?');">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php include __DIR__ . '/../../components/footer.php'; ?>

