<?php
// Komponen untuk menampilkan Flash Alert dari session
$flash = get_flash();
if ($flash): 
    $icon = 'bi-info-circle';
    if ($flash['type'] === 'success') $icon = 'bi-check-circle-fill';
    elseif ($flash['type'] === 'danger') $icon = 'bi-exclamation-triangle-fill';
    elseif ($flash['type'] === 'warning') $icon = 'bi-exclamation-circle-fill';
?>
<div class="alert alert-<?= htmlspecialchars($flash['type']); ?> alert-dismissible fade show d-flex align-items-center mb-4 shadow-sm" role="alert">
    <i class="bi <?= $icon; ?> fs-5 me-2"></i>
    <div class="flex-grow-1">
        <?= $flash['message']; ?>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
