<?php
// pages/location.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

// Ambil daftar outlet beserta lokasi
$sql = "SELECT u.id, u.username AS penjaga, o.nama_outlet AS outlet, o.alamat, o.latitude, o.longitude
        FROM users u
        LEFT JOIN outlets o ON u.id = o.user_id
        WHERE u.role = 'penjaga'
        ORDER BY o.nama_outlet ASC";
$result = $conn->query($sql);

// Siapkan array untuk marker peta
$markers = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if ($row['latitude'] && $row['longitude']) {
            $markers[] = [
                'penjaga' => $row['penjaga'],
                'outlet' => $row['outlet'],
                'alamat' => $row['alamat'],
                'lat' => $row['latitude'],
                'lng' => $row['longitude']
            ];
        }
    }
}
?>

<div id="location" class="page-content active">
    <div class="card">
        <h2>🗺️ Lokasi Outlet</h2>
        <p>Daftar outlet beserta penjaga masing-masing dan lokasinya di peta.</p>
        <!-- Peta -->
        <div id="map" style="height:400px; margin-top:20px;"></div>

    </div>

</div>




<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>




<!-- Div untuk notifikasi jarak -->
<div id="distance-notification" style="margin-top:20px; padding:15px; border-radius:12px; background:#f9f9f9; box-shadow:0 2px 8px rgba(0,0,0,0.1); font-size:14px; line-height:1.6;"></div>

<script>
    const MIN_DISTANCE_KM = 1; // Minimal jarak dalam km

    function getDistance(lat1, lng1, lat2, lng2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    const map = L.map('map').setView([-0.7893, 113.9213], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const markers = <?= json_encode($markers) ?>;
    const markerObjects = [];
    const latlngs = [];
    const notifications = [];

    const shopIcon = L.divIcon({
        html: '<div style="font-size:24px;">🏪</div>',
        className: 'shop-marker',
        iconSize: [30, 30],
        iconAnchor: [15, 30]
    });

    markers.forEach(m => {
        const mk = L.marker([m.lat, m.lng], {
                icon: shopIcon
            })
            .addTo(map)
            .bindPopup(`<strong>${m.outlet}</strong><br>Penjaga: ${m.penjaga}<br>Alamat: ${m.alamat}`);
        markerObjects.push(mk);
        latlngs.push([m.lat, m.lng]);
    });

    if (markerObjects.length) {
        map.fitBounds(L.featureGroup(markerObjects).getBounds().pad(0.2));
    }

    // Hitung jarak antar marker dan buat garis
    for (let i = 0; i < latlngs.length; i++) {
        for (let j = i + 1; j < latlngs.length; j++) {
            const d = getDistance(latlngs[i][0], latlngs[i][1], latlngs[j][0], latlngs[j][1]);
            const color = d < MIN_DISTANCE_KM ? 'red' : 'green';

            L.polyline([latlngs[i], latlngs[j]], {
                color,
                weight: 3,
                opacity: 0.6
            }).addTo(map);

            if (d < MIN_DISTANCE_KM) {
                notifications.push(`<span style="color:red;">⚠️ Outlet <strong>${markers[i].outlet}</strong> dan <strong>${markers[j].outlet}</strong> terlalu dekat: ${d.toFixed(2)} km</span>`);
            }
        }
    }

    // Tampilkan penjelasan yang mudah dimengerti
    let explanation = `
        <strong>Informasi Jarak Outlet:</strong><br>
        <ul>
            <li>🏪 Setiap ikon menunjukkan lokasi outlet dan penjaganya.</li>
            <li>🟢 Garis hijau: jarak antar outlet cukup aman (≥ ${MIN_DISTANCE_KM} km).</li>
            <li>🔴 Garis merah: outlet terlalu dekat (< ${MIN_DISTANCE_KM} km), perhatikan lokasi.</li>
        </ul>
    `;

    if (notifications.length) {
        explanation += `<strong>⚠️ Peringatan:</strong><br>${notifications.join('<br>')}`;
    } else {
        explanation += `<span style="color:green;">✅ Semua outlet memenuhi jarak minimum.</span>`;
    }

    document.getElementById('distance-notification').innerHTML = explanation;
</script>






<style>
    /* Card Beranda tetap di posisi */
    .card {
        position: sticky;
        top: 100px;
        /* jarak dari header */
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        z-index: 10;
        /* pastikan lebih tinggi dari peta */
    }


    /* Dashboard grid tetap normal */
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .dash-card {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        text-align: center;
        transition: 0.25s;
    }

    .dash-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
    }

    .dash-icon {
        font-size: 40px;
        margin-bottom: 10px;
    }

    .dash-title {
        font-size: 16px;
        color: #555;
    }

    .dash-value {
        margin-top: 8px;
        font-size: 22px;
        font-weight: bold;
    }

    #map {
        width: 100%;
        height: 400px;
        margin-top: -60px;
        /* geser ke atas agar sedikit masuk di belakang card */
        z-index: 1;
        /* pastikan lebih rendah dari card */
        position: relative;
        /* supaya z-index berlaku */
    }




    .shop-marker {
        text-align: center;
        line-height: 60px;
    }
</style>