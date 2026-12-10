        </div> <!-- End of content-body / content-wrapper -->
        
        <!-- Footer -->
        <footer class="bg-white border-top py-3 px-3 px-md-4 text-center text-muted mt-auto" style="font-size: 0.82rem;">
            <div>&copy; <?= date('Y'); ?> <strong>Sistem Absensi Karyawan</strong> - All rights reserved.</div>
            <div class="mt-1" style="font-size: 0.78rem;">
                <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalKebijakanPrivasi" class="text-secondary text-decoration-none me-2">
                    <i class="bi bi-shield-lock me-1"></i>Kebijakan Privasi
                </a>
                <span class="text-muted">&bull;</span>
                <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalSyaratKetentuan" class="text-secondary text-decoration-none ms-2">
                    <i class="bi bi-file-earmark-text me-1"></i>Syarat & Ketentuan
                </a>
            </div>
        </footer>
    </div> <!-- End of app-main -->
</div> <!-- End of app-layout -->

<!-- Backdrop Overlay for Mobile Sidebar -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Mobile Bottom Navigation Bar (Khusus Layar HP / Tablet) -->
<?php include __DIR__ . '/bottom_nav.php'; ?>

<!-- Bootstrap 5 JS Bundle (with Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Responsive Mobile Sidebar Logic
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const appSidebar = document.getElementById('appSidebar');

    function openSidebar() {
        if (appSidebar) {
            appSidebar.classList.add('show');
            if (sidebarBackdrop) sidebarBackdrop.classList.add('show');
            document.body.classList.add('sidebar-open');
        }
    }

    function closeSidebar() {
        if (appSidebar) {
            appSidebar.classList.remove('show');
            if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
            document.body.classList.remove('sidebar-open');
        }
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (appSidebar && appSidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            closeSidebar();
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => {
            closeSidebar();
        });
    }

    // Tutup sidebar jika layar di-resize kembali ke desktop (>= 992px)
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });

    // Tutup saat tekan tombol Escape (aksesibilitas keyboard)
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSidebar();
        }
    });

    // Jam Digital Realtime
    function updateClock() {
        const clockEl = document.getElementById('liveClock');
        if (clockEl) {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            clockEl.textContent = `${hours}:${minutes}:${seconds} WIB`;
        }
    }
    setInterval(updateClock, 1000);
</script>

<!-- Modal Kebijakan Privasi & Syarat Ketentuan -->
<?php include __DIR__ . '/modal_legal.php'; ?>

<!-- Proteksi Anti Klik Kanan & Anti Inspect -->
<script src="<?= base_url('assets/js/anti_click.js'); ?>"></script>
</body>
</html>
