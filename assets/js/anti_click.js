/**
 * ============================================================
 * ANTI KLIK KANAN & PROTEKSI KONTEN WEBSITE
 * Sistem Absensi Karyawan Berbasis Web BY KELOMPOK 3G
 * ============================================================
 */
(function() {
    'use strict';

    // 1. Nonaktifkan Menu Klik Kanan (Context Menu)
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    }, { capture: true });

    // 2. Mencegah Drag & Drop Gambar
    document.addEventListener('dragstart', function(e) {
        if (e.target && e.target.nodeName === 'IMG') {
            e.preventDefault();
            return false;
        }
    }, { capture: true });

    // 3. Mencegah Shortcut Developer Tools & View Source (F12, Ctrl+Shift+I/J/C, Ctrl+U, Ctrl+S)
    document.addEventListener('keydown', function(e) {
        // F12
        if (e.keyCode === 123 || e.key === 'F12') {
            e.preventDefault();
            return false;
        }
        // Ctrl+Shift+I / Ctrl+Shift+J / Ctrl+Shift+C
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74 || e.keyCode === 67 || e.key === 'I' || e.key === 'J' || e.key === 'C' || e.key === 'i' || e.key === 'j' || e.key === 'c')) {
            e.preventDefault();
            return false;
        }
        // Ctrl+U (View Source) / Ctrl+S (Save Page)
        if (e.ctrlKey && (e.keyCode === 85 || e.keyCode === 83 || e.key === 'u' || e.key === 's' || e.key === 'U' || e.key === 'S')) {
            e.preventDefault();
            return false;
        }
    }, { capture: true });
})();

