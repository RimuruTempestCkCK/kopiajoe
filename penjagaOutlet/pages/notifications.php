<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

$user_id = $_SESSION['user_id'] ?? 0;
$MIN_DISTANCE = 1; // KM

/* ================= HANDLE AJAX POST ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    ob_clean();

    if ($user_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Session habis, silakan login ulang'
        ]);
        exit;
    }

    // Ambil data outlet user untuk validasi
    $stmt = $conn->prepare("
        SELECT id_outlet, latitude, longitude, alamat
        FROM outlets
        WHERE user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $outlet = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$outlet) {
        echo json_encode([
            'success' => false,
            'message' => 'Outlet tidak ditemukan'
        ]);
        exit;
    }

    /* ===== AUTO LOCATION ===== */
    if (isset($_POST['auto_location'])) {
        $alamat = trim($_POST['alamat'] ?? '');
        $latitude = trim($_POST['latitude'] ?? '');
        $longitude = trim($_POST['longitude'] ?? '');

        if (empty($alamat) || empty($latitude) || empty($longitude)) {
            echo json_encode([
                'success' => false,
                'message' => 'Data lokasi tidak lengkap'
            ]);
            exit;
        }

        /// Update outlet dengan koordinat + tanggal update
        $stmt = $conn->prepare("
            UPDATE outlets
            SET latitude = ?, longitude = ?, alamat = ?, last_location_update = NOW()
            WHERE id_outlet = ?
        ");
        $stmt->bind_param("ddsi", $latitude, $longitude, $alamat, $outlet['id_outlet']);
        $stmt->execute();
        $stmt->close();



        // Cek jarak dengan outlet lain
        $warning = null;
        $q = $conn->prepare("
            SELECT latitude, longitude
            FROM outlets
            WHERE latitude IS NOT NULL
                AND longitude IS NOT NULL
                AND id_outlet != ?
        ");
        $q->bind_param("i", $outlet['id_outlet']);
        $q->execute();
        $res = $q->get_result();

        if ($res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $earthRadius = 6371;
                $dLat = deg2rad($row['latitude'] - $latitude);
                $dLon = deg2rad($row['longitude'] - $longitude);

                $a = sin($dLat / 2) * sin($dLat / 2) +
                    cos(deg2rad($latitude)) * cos(deg2rad($row['latitude'])) *
                    sin($dLon / 2) * sin($dLon / 2);

                $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                $distance = $earthRadius * $c;

                if ($distance <= $MIN_DISTANCE) {
                    $warning = '⚠️ Lokasi tidak optimal dengan outlet lain';
                    break;
                }
            }
        }
        $q->close();

        echo json_encode([
            'success' => true,
            'message' => '📍 Lokasi berhasil disimpan',
            'warning' => $warning
        ]);
        exit;
    }

    /* ===== RESET LOKASI ===== */
    if (isset($_POST['reset_location'])) {
        $stmt = $conn->prepare("
            UPDATE outlets
            SET latitude = NULL, longitude = NULL, alamat = NULL
            WHERE id_outlet = ?
        ");
        $stmt->bind_param("i", $outlet['id_outlet']);
        $stmt->execute();
        $stmt->close();

        echo json_encode([
            'success' => true,
            'message' => '🔄 Lokasi berhasil direset'
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Request tidak valid']);
    exit;
}

/* ================= DATA TAMPILAN ================= */
$stmt = $conn->prepare("
    SELECT id_outlet, latitude, longitude, alamat
    FROM outlets
    WHERE user_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$outlet = $stmt->get_result()->fetch_assoc();
$stmt->close();

$locationWarning = null;
if ($outlet && !empty($outlet['latitude']) && !empty($outlet['longitude'])) {
    $latitude = $outlet['latitude'];
    $longitude = $outlet['longitude'];

    $q = $conn->prepare("
        SELECT latitude, longitude
        FROM outlets
        WHERE latitude IS NOT NULL
            AND longitude IS NOT NULL
            AND id_outlet != ?
    ");
    $q->bind_param("i", $outlet['id_outlet']);
    $q->execute();
    $res = $q->get_result();

    /* ⛔ JIKA TIDAK ADA OUTLET LAIN → TIDAK MUNGKIN TIDAK OPTIMAL */
    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $earthRadius = 6371;
            $dLat = deg2rad($row['latitude'] - $latitude);
            $dLon = deg2rad($row['longitude'] - $longitude);

            $a = sin($dLat / 2) * sin($dLat / 2) +
                cos(deg2rad($latitude)) * cos(deg2rad($row['latitude'])) *
                sin($dLon / 2) * sin($dLon / 2);

            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distance = $earthRadius * $c;

            if ($distance <= $MIN_DISTANCE) {
                $locationWarning = '⚠️ Silahkan berpindah dan reset lokasi karena lokasi tidak optimal dengan outlet lain';
                break;
            }
        }
    }
    $q->close();
}

// ===== DATA OUTLET LAIN UNTUK MAP =====
$otherOutlets = [];

// Ambil outlet lain hanya jika outlet user tersedia
if ($outlet && isset($outlet['id_outlet'])) {
    $q = $conn->prepare("
        SELECT id_outlet, nama_outlet, latitude, longitude
        FROM outlets
        WHERE latitude IS NOT NULL
          AND longitude IS NOT NULL
          AND id_outlet != ?
    ");
    $q->bind_param("i", $outlet['id_outlet']);
    $q->execute();
    $res = $q->get_result();

    while ($row = $res->fetch_assoc()) {
        $otherOutlets[] = $row;
    }
    $q->close();
} else {
    // Jika tidak ada outlet user, tetap kosong
    $otherOutlets = [];
}

$nearbyOutlets = [];

if ($outlet && $outlet['latitude'] && $outlet['longitude']) {
    $q = $conn->prepare("
        SELECT id_outlet, nama_outlet, latitude, longitude
        FROM outlets
        WHERE latitude IS NOT NULL
            AND longitude IS NOT NULL
            AND id_outlet != ?
    ");
    $q->bind_param("i", $outlet['id_outlet']);
    $q->execute();
    $res = $q->get_result();

    while ($row = $res->fetch_assoc()) {
        // Haversine
        $earthRadius = 6371; // KM
        $dLat = deg2rad($row['latitude'] - $outlet['latitude']);
        $dLon = deg2rad($row['longitude'] - $outlet['longitude']);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($outlet['latitude'])) * cos(deg2rad($row['latitude'])) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;

        $row['distance'] = round($distance, 2); // KM
        $nearbyOutlets[] = $row;
    }
    $q->close();

    // Urutkan dari yang terdekat
    usort($nearbyOutlets, fn($a, $b) => $a['distance'] <=> $b['distance']);
}
?>

<!-- ================= TAMPILAN ================= -->
<div class="page-content active">
    <div class="card" style="
        max-width:520px;
        margin:auto;
        padding:18px;
        border-radius:14px;
    ">
        <h2 style="margin-bottom:14px;">📍 Lokasi Outlet</h2>

        <!-- NOTIFIKASI -->
        <div id="notif" style="
            display:none;
            margin-bottom:14px;
            padding:10px 14px;
            border-radius:10px;
            font-size:14px;
            font-weight:500;
        "></div>

        <?php if ($outlet && (empty($outlet['latitude']) || empty($outlet['longitude']))): ?>

            <label style="font-weight:600;">Alamat Outlet</label>
            <textarea id="alamat" placeholder="Contoh: Jl. Sudirman No.10, Jakarta"
                style="
                    width:100%;
                    padding:10px;
                    border-radius:10px;
                    margin-top:6px;
                    resize:none;
                "><?= htmlspecialchars($outlet['alamat'] ?? '') ?></textarea>

            <button onclick="shareLocation()" style="
                margin-top:12px;
                padding:10px;
                width:100%;
                border-radius:10px;
                border:none;
                background:#22c55e;
                color:white;
                font-weight:600;
                cursor:pointer;
            ">
                📍 Bagikan Lokasi
            </button>

            <div id="loadingLocation" style="display:none;margin-top:10px;">
                ⏳ Mengambil lokasi GPS...
            </div>

            <div id="resultLocation" style="
                margin-top:10px;
                padding:10px;
                border-radius:10px;
                background:#f0f9ff;
                display:none;
            "></div>

        <?php else: ?>

            <div style="
                background:#f8fafc;
                padding:12px;
                border-radius:10px;
                font-size:14px;
            ">
                <div><strong>Alamat:</strong><br><?= htmlspecialchars($outlet['alamat'] ?? '-') ?></div>
                <div style="margin-top:6px;">
                    <strong>Koordinat:</strong><br>
                    Lat: <?= $outlet['latitude'] ?><br>
                    Long: <?= $outlet['longitude'] ?>
                </div>
            </div>

            <button onclick="resetLocation(this)" style="
                margin-top:14px;
                padding:10px;
                width:100%;
                border-radius:10px;
                border:none;
                background:#ef4444;
                color:white;
                font-weight:600;
                cursor:pointer;
            ">
                🔄 Reset Lokasi
            </button>

        <?php endif; ?>
    </div>

    <?php if ($locationWarning): ?>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                showNotif("<?= $locationWarning ?>", false);
            });
        </script>
    <?php endif; ?>

</div>

<?php if (
    ($outlet && $outlet['latitude'] && $outlet['longitude'])
    || !empty($nearbyOutlets)
): ?>
    <div class="card" style="
    max-width:520px;
    margin:20px auto;
    padding:16px;
    border-radius:14px;
">

        <!-- Judul Card -->
        <h3 style="margin-bottom:12px;">🗺️ Informasi Outlet Sekitar</h3>

        <!-- PETA -->
        <?php if ($outlet && $outlet['latitude'] && $outlet['longitude']): ?>
            <div id="map" style="
            width:100%;
            height:320px;
            border-radius:12px;
            overflow:hidden;
            margin-bottom:12px;
        "></div>

            <div id="noOtherOutletMsg" style="
            display:none;
            color:#64748b;
            font-size:13px;
            margin-bottom:8px;
        ">
                Tidak ada outlet lain di sekitar.
            </div>

            <p style="font-size:12px;color:#64748b;margin-bottom:14px;">
                🔴 Radius merah = zona tidak optimal (≤ 1 KM)
            </p>
        <?php endif; ?>

        <!-- DAFTAR OUTLET TERDEKAT -->
        <?php if (!empty($nearbyOutlets)): ?>
            <h4 style="margin-bottom:10px;">📍 Outlet Terdekat</h4>

            <?php foreach ($nearbyOutlets as $o): ?>
                <div style="
                padding:10px;
                border-radius:10px;
                margin-bottom:8px;
                background: <?= $o['distance'] <= 1 ? '#fee2e2' : '#f1f5f9' ?>;
            ">
                    <strong>🏪 <?= htmlspecialchars($o['nama_outlet']) ?></strong><br>
                    <span style="font-size:13px;">
                        📏 Jarak: <b><?= $o['distance'] ?> KM</b>
                        <?= $o['distance'] <= 1 ? ' ⚠️' : '' ?>
                    </span>
                </div>
            <?php endforeach; ?>

            <p style="font-size:12px;color:#64748b;margin-top:8px;">
                ⚠️ Outlet dengan jarak ≤ 1 KM termasuk zona tidak optimal
            </p>
        <?php else: ?>
            <p style="font-size:13px;color:#64748b;">
                Tidak ada outlet terdekat yang ditemukan.
            </p>
        <?php endif; ?>

    </div>
<?php endif; ?>







<script>
    function showNotif(msg, success = true) {
        const n = document.getElementById('notif');
        if (!n) return;
        n.style.display = 'block';
        n.textContent = msg;
        n.style.background = success ? '#dcfce7' : '#fee2e2';
        n.style.color = success ? '#166534' : '#991b1b';
    }

    /* ===== SAFE FETCH ===== */
    function safeFetch(formData) {
        return fetch('', {
                method: 'POST',
                body: formData
            })
            .then(r => r.text())
            .then(t => {
                try {
                    return JSON.parse(t);
                } catch {
                    console.error('INVALID RESPONSE:', t);
                    return {
                        success: false,
                        message: 'Response server tidak valid'
                    };
                }
            });
    }

    function shareLocation() {
        const alamat = document.getElementById('alamat')?.value.trim();
        if (!alamat) return showNotif('Alamat wajib diisi', false);

        if (!navigator.geolocation)
            return showNotif('Browser tidak mendukung GPS', false);

        const loading = document.getElementById('loadingLocation');
        const result = document.getElementById('resultLocation');

        loading.style.display = 'block';

        navigator.geolocation.getCurrentPosition(pos => {
            const lat = pos.coords.latitude.toFixed(6);
            const lng = pos.coords.longitude.toFixed(6);

            loading.style.display = 'none';
            result.style.display = 'block';
            result.innerHTML = `📌 Latitude: ${lat}<br>🧭 Longitude: ${lng}`;

            const fd = new FormData();
            fd.append('auto_location', 1);
            fd.append('alamat', alamat);
            fd.append('latitude', lat);
            fd.append('longitude', lng);

            safeFetch(fd).then(d => {
                showNotif(d.message, d.success);

                if (d.warning) {
                    setTimeout(() => {
                        showNotif(d.warning, false);
                    }, 900);
                }

                if (d.success) {
                    setTimeout(() => location.reload(), 1800);
                }
            });


        }, () => {
            loading.style.display = 'none';
            showNotif('Izin lokasi ditolak', false);
        });
    }


    function resetLocation(btn) {
        btn.disabled = true;
        btn.textContent = '⏳ Mereset...';

        const fd = new FormData();
        fd.append('reset_location', 1);

        safeFetch(fd).then(d => {
            showNotif(d.message, d.success);
            if (d.success) setTimeout(() => location.reload(), 800);
        }).finally(() => {
            btn.disabled = false;
            btn.textContent = '🔄 Reset Lokasi';
        });
    }
</script>

<script>
    const myIcon = L.divIcon({
        html: `
            <div style="
                width:18px;
                height:18px;
                background:#2563eb;
                border-radius:50%;
                border:3px solid white;
                box-shadow:0 0 0 4px rgba(37,99,235,0.3);
            "></div>
        `,
        className: '',
        iconSize: [18, 18],
        iconAnchor: [9, 9]
    });
</script>


<?php if ($outlet && $outlet['latitude'] && $outlet['longitude']): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            const myLat = <?= $outlet['latitude'] ?>;
            const myLng = <?= $outlet['longitude'] ?>;
            const otherOutlets = <?= json_encode($otherOutlets) ?>;

            const map = L.map('map').setView([myLat, myLng], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const bounds = L.latLngBounds();

            // MARKER OUTLET SENDIRI
            const myMarker = L.marker([myLat, myLng], {
                    icon: myIcon
                })
                .addTo(map)
                .bindPopup('📍 Lokasi Saya');


            bounds.extend([myLat, myLng]);

            // RADIUS 1 KM
            L.circle([myLat, myLng], {
                radius: 1000,
                color: 'red',
                fillColor: '#fecaca',
                fillOpacity: 0.35
            }).addTo(map);

            // MARKER OUTLET LAIN
            if (otherOutlets.length > 0) {
                otherOutlets.forEach(o => {
                    const marker = L.marker([o.latitude, o.longitude])
                        .addTo(map)
                        .bindPopup(`🏪 ${o.nama_outlet}`);
                    bounds.extend([o.latitude, o.longitude]);
                });
                // AUTO ZOOM KE SEMUA OUTLET
                map.fitBounds(bounds, {
                    padding: [30, 30]
                });
            } else {
                document.getElementById('noOtherOutletMsg').style.display = 'block';
            }

        });
    </script>

<?php endif; ?>


<style>
    /* Card Beranda tetap di posisi */
    .card {
        position: sticky;
        top: 100px;
        /* jarak dari atas halaman, sesuaikan dengan header */
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        z-index: 50;
        /* agar tetap di atas konten lain */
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





    .notification-item {
        display: flex;
        align-items: flex-start;
        background: #ffffff;
        padding: 16px;
        border-radius: 14px;
        margin-bottom: 14px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        animation: fadeIn 0.5s ease;
    }

    .notification-item .icon {
        font-size: 32px;
        margin-right: 15px;
        margin-top: 4px;
    }

    .notification-item p {
        margin: 4px 0 0 0;
        line-height: 1.4;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>