/**
 * ============================================================
 * LOKASI.JS - Geolocation API & Radius Helper
 * ============================================================
 */

// Formula Haversine di JavaScript untuk feedback visual cepat di frontend
function hitungJarakJS(lat1, lon1, lat2, lon2) {
    const R = 6371000; // Radius bumi dalam meter
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return Math.round(R * c * 100) / 100; // Jarak dalam meter
}

/**
 * Mengambil koordinat GPS pengguna dengan Geolocation API
 * @param {Function} successCallback - dipanggil saat koordinat didapat: callback(coords)
 * @param {Function} errorCallback - dipanggil saat terjadi error: callback(errorMessage)
 */
function dapatkanLokasiGPS(successCallback, errorCallback) {
    if (!navigator.geolocation) {
        if (errorCallback) {
            errorCallback('Browser Anda tidak mendukung Geolocation API GPS.');
        }
        return;
    }

    const options = {
        enableHighAccuracy: true, // Gunakan GPS perangkat untuk akurasi tinggi
        timeout: 15000,          // Batas waktu 15 detik
        maximumAge: 0            // Jangan gunakan cache lokasi lama
    };

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const coords = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: position.coords.accuracy
            };
            if (successCallback) successCallback(coords);
        },
        (error) => {
            let errorMsg = 'Gagal mendeteksi lokasi GPS.';
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg = 'Izin akses lokasi ditolak oleh pengguna/browser. Mohon izinkan akses GPS pada pengaturan browser Anda.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg = 'Informasi lokasi GPS tidak tersedia atau perangkat tidak dapat menangkap sinyal.';
                    break;
                case error.TIMEOUT:
                    errorMsg = 'Waktu permintaan lokasi habis (timeout). Silakan coba lagi.';
                    break;
            }
            if (errorCallback) errorCallback(errorMsg);
        },
        options
    );
}
