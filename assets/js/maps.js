/**
 * ============================================================
 * MAPS.JS - Inisialisasi Peta Leaflet.js & Marker Posisi
 * ============================================================
 */

let mapInstance = null;
let userMarker = null;
let officeMarker = null;
let officeCircle = null;
let distanceLine = null;

/**
 * Inisialisasi Peta Leaflet Interaktif
 * @param {string} elementId - ID div penampung peta
 * @param {number} officeLat - Latitude kantor
 * @param {number} officeLng - Longitude kantor
 * @param {number} officeRadius - Radius kantor (meter)
 * @param {string} officeName - Nama lokasi kantor
 */
function initAttendanceMap(elementId, officeLat, officeLng, officeRadius, officeName = 'Kantor Utama') {
    const mapContainer = document.getElementById(elementId);
    if (!mapContainer) return null;

    // Bersihkan instance lama jika sudah ada
    if (mapInstance) {
        mapInstance.remove();
    }

    // Buat peta terpusat pada lokasi kantor
    mapInstance = L.map(elementId).setView([officeLat, officeLng], 16);

    // Layer OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(mapInstance);

    // Custom Icon Kantor
    const officeIcon = L.divIcon({
        className: 'custom-map-icon',
        html: `<div style="background-color:#2563eb; color:white; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid white;"><i class="bi bi-building-fill" style="font-size:18px;"></i></div>`,
        iconSize: [36, 36],
        iconAnchor: [18, 18]
    });

    // Marker Kantor
    officeMarker = L.marker([officeLat, officeLng], { icon: officeIcon })
        .addTo(mapInstance)
        .bindPopup(`<b>${officeName}</b><br>Radius Valid: ${officeRadius} Meter`)
        .openPopup();

    // Circle Radius Kantor
    officeCircle = L.circle([officeLat, officeLng], {
        color: '#2563eb',
        fillColor: '#3b82f6',
        fillOpacity: 0.15,
        radius: officeRadius,
        weight: 2
    }).addTo(mapInstance);

    return mapInstance;
}

/**
 * Update atau tampilkan posisi pengguna pada peta
 * @param {number} userLat - Latitude pengguna
 * @param {number} userLng - Longitude pengguna
 * @param {number} officeLat - Latitude kantor
 * @param {number} officeLng - Longitude kantor
 * @param {number} officeRadius - Radius kantor
 */
function updateUserPositionOnMap(userLat, userLng, officeLat, officeLng, officeRadius) {
    if (!mapInstance) return;

    const distance = hitungJarakJS(userLat, userLng, officeLat, officeLng);
    const isInsideRadius = distance <= officeRadius;

    // Hapus marker user lama jika ada
    if (userMarker) {
        mapInstance.removeLayer(userMarker);
    }
    if (distanceLine) {
        mapInstance.removeLayer(distanceLine);
    }

    // Custom Icon User (Warna Hijau jika dalam radius, Merah jika di luar)
    const userColor = isInsideRadius ? '#10b981' : '#ef4444';
    const userIcon = L.divIcon({
        className: 'custom-map-icon',
        html: `<div style="background-color:${userColor}; color:white; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid white; animation: pulse 1.5s infinite;"><i class="bi bi-person-fill" style="font-size:20px;"></i></div>`,
        iconSize: [36, 36],
        iconAnchor: [18, 18]
    });

    userMarker = L.marker([userLat, userLng], { icon: userIcon })
        .addTo(mapInstance)
        .bindPopup(`<b>Posisi Anda Saat Ini</b><br>Jarak ke kantor: <b>${distance} meter</b><br>Status: <span style="color:${userColor}; font-weight:bold;">${isInsideRadius ? 'DALAM RADIUS' : 'DI LUAR RADIUS'}</span>`)
        .openPopup();

    // Gambar garis hubung antara kantor dan user
    distanceLine = L.polyline([[officeLat, officeLng], [userLat, userLng]], {
        color: userColor,
        weight: 3,
        dashArray: '5, 10'
    }).addTo(mapInstance);

    // Zoom peta agar mencakup kedua marker (kantor dan user)
    const group = new L.featureGroup([officeMarker, userMarker, officeCircle]);
    mapInstance.fitBounds(group.getBounds().pad(0.2));

    return {
        distance: distance,
        isInsideRadius: isInsideRadius
    };
}
