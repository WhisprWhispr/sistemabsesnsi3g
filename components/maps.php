<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<!-- Custom JS Maps & Geolocation Helpers -->
<script src="<?= base_url('assets/js/lokasi.js'); ?>"></script>
<script src="<?= base_url('assets/js/maps.js'); ?>"></script>

<style>
    .map-container {
        width: 100%;
        height: 420px;
        border-radius: 12px;
        z-index: 1;
    }
    @media (max-width: 767.98px) {
        .map-container {
            height: 320px !important;
            border-radius: 10px;
        }
    }
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
</style>
