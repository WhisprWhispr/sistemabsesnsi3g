<?php
// Komponen Card Jadwal Jam Absensi Realtime dari Server
$stmt_jam = $pdo->query("SELECT * FROM jam_absensi ORDER BY id ASC");
$jadwal_list = $stmt_jam->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

$current_time = date('H:i:s');
?>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history me-2 text-primary"></i> Ketentuan Jadwal Jam Absensi (Waktu Server: <?= date('H:i:s'); ?> WIB)</h6>
    </div>
    <div class="card-body p-3">
        <div class="row g-3">
            <?php 
            $shifts = [
                'pagi'   => ['label' => 'Absen Pagi (Masuk)', 'icon' => 'bi-sun-fill text-primary'],
                'siang'  => ['label' => 'Absen Siang (Monitoring)', 'icon' => 'bi-brightness-high-fill text-warning'],
                'pulang' => ['label' => 'Absen Pulang', 'icon' => 'bi-moon-stars-fill text-success']
            ];
            foreach ($shifts as $key => $meta): 
                $item = $jadwal_list[$key] ?? null;
                $mulai   = $item ? date('H:i', strtotime($item['jam_mulai'])) : '-';
                $batas   = $item ? date('H:i', strtotime($item['jam_batas'])) : '-';
                $selesai = $item ? date('H:i', strtotime($item['jam_selesai'])) : '-';
            ?>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded-3 border h-100">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi <?= $meta['icon']; ?> fs-5"></i>
                        <strong class="text-dark"><?= $meta['label']; ?></strong>
                    </div>
                    <div class="small text-muted mb-1">
                        <span>Mulai: <strong><?= $mulai; ?> WIB</strong></span> | 
                        <span>Selesai: <strong><?= $selesai; ?> WIB</strong></span>
                    </div>
                    <div class="small">
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Batas Tepat Waktu: <?= $batas; ?> WIB</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
