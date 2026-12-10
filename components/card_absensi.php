<?php
// Komponen Card Jadwal Jam Absensi Realtime dari Server
$jadwal_list = get_jadwal_absensi();
$current_time = date('H:i:s');
?>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <h6 class="fw-bold mb-0 text-dark">
            <i class="bi bi-clock-history me-2 text-primary"></i> Ketentuan Jadwal Jam Absensi
        </h6>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-3 py-1">
            <i class="bi bi-broadcast me-1"></i> Waktu Server: <?= date('H:i:s'); ?> WIB
        </span>
    </div>
    <div class="card-body p-3">
        <div class="row g-3">
            <?php 
            $shifts = [
                'pagi'   => ['label' => 'Absen Pagi (Masuk)', 'icon' => 'bi-sun-fill text-primary', 'badge' => 'Pagi'],
                'pulang' => ['label' => 'Absen Pulang', 'icon' => 'bi-moon-stars-fill text-success', 'badge' => 'Pulang']
            ];
            foreach ($shifts as $key => $meta): 
                $item = $jadwal_list[$key] ?? null;
                $mulai   = $item ? date('H:i', strtotime($item['jam_mulai'])) : '08:00';
                $batas   = $item ? date('H:i', strtotime($item['jam_batas'])) : '08:30';
                $selesai = $item ? date('H:i', strtotime($item['jam_selesai'])) : '10:00';

                // Cek apakah shift ini sedang aktif berdasarkan jam sekarang
                $is_active_now = false;
                if ($item) {
                    $is_active_now = ($current_time >= $item['jam_mulai'] && $current_time <= $item['jam_selesai']);
                }
            ?>
            <div class="col-md-6">
                <div class="p-3 <?= $is_active_now ? 'bg-primary-subtle border border-primary' : 'bg-light border'; ?> rounded-3 h-100 position-relative">
                    <?php if ($is_active_now): ?>
                        <span class="position-absolute top-0 end-0 m-2 badge bg-primary shadow-sm">
                            <i class="bi bi-dot"></i> Sedang Berlangsung
                        </span>
                    <?php endif; ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi <?= $meta['icon']; ?> fs-5"></i>
                        <strong class="text-dark"><?= $meta['label']; ?></strong>
                    </div>
                    <div class="small text-muted mb-2">
                        <span>Mulai: <strong><?= $mulai; ?> WIB</strong></span> | 
                        <span>Selesai: <strong><?= $selesai; ?> WIB</strong></span>
                    </div>
                    <div class="small">
                        <span class="badge bg-success text-white">Batas Tepat Waktu: <?= $batas; ?> WIB</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

