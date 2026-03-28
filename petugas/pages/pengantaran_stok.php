<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();

if (($_SESSION['role'] ?? '') !== 'petugas') {
    exit('<p>Akses ditolak</p>');
}

require_once __DIR__ . '/../../config.php';
$conn = getConnection();

/* =======================
   SELESAI ANTAR
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['antar_id'])) {
    $id = (int) $_POST['antar_id'];

    $stmt = $conn->prepare("
        UPDATE pengantaran_stok
        SET status='diterima', tanggal_terima=NOW()
        WHERE id_pengantaran=? AND status='dikirim'
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: dashboard.php?page=pengantaran_stok");
    exit;
}

/* =======================
   DATA
======================= */
$sql = "
SELECT ps.id_pengantaran, o.nama_outlet, o.alamat, o.latitude, o.longitude,
       b.nama_barang, ps.jumlah_kirim, ps.tanggal_kirim
FROM pengantaran_stok ps
JOIN outlets o ON ps.id_outlet=o.id_outlet
JOIN barang b ON ps.id_barang=b.id_barang
WHERE ps.status='dikirim'
ORDER BY ps.tanggal_kirim ASC
";
$result = $conn->query($sql);



/* =======================
   RIWAYAT PENGANTARAN
======================= */
$sqlHistory = "
SELECT ps.id_pengantaran, o.nama_outlet, o.alamat,
       b.nama_barang, ps.jumlah_kirim,
       ps.tanggal_kirim, ps.tanggal_terima
FROM pengantaran_stok ps
JOIN outlets o ON ps.id_outlet=o.id_outlet
JOIN barang b ON ps.id_barang=b.id_barang
WHERE ps.status='diterima'
ORDER BY ps.tanggal_terima DESC
";
$history = $conn->query($sqlHistory);

?>


<div class="card">
    <h2>🚚 Pengantaran Stok</h2>
    <small>Rute petugas ke outlet</small>
</div>

<div class="table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Outlet</th>
                <th>Lokasi</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>

            <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="7" align="center">Tidak ada data</td>
                </tr>
            <?php endif; ?>

            <?php $no = 1;
            while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
                    <td>
                        <?= htmlspecialchars($row['alamat']) ?><br>
                        <?php if ($row['latitude'] && $row['longitude']): ?>
                            <button class="btn-map" onclick="openMap(<?= $row['latitude'] ?>,<?= $row['longitude'] ?>)">
                                📍 Lihat Rute
                            </button>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                    <td><?= $row['jumlah_kirim'] ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_kirim'])) ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="antar_id" value="<?= $row['id_pengantaran'] ?>">
                            <button class="action-btn edit">📦 Selesai</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

        </tbody>
    </table>
</div>


<br><br>

<div class="card">
    <h2>📜 Riwayat Pengantaran</h2>
    <small>Pengantaran yang sudah selesai</small>
</div>

<div class="table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Outlet</th>
                <th>Alamat</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Tgl Kirim</th>
                <th>Tgl Terima</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>

            <?php if ($history->num_rows == 0): ?>
                <tr>
                    <td colspan="8" align="center">Belum ada riwayat pengantaran</td>
                </tr>
            <?php endif; ?>

            <?php $no = 1;
            while ($row = $history->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
                    <td><?= htmlspecialchars($row['alamat']) ?></td>
                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                    <td><?= $row['jumlah_kirim'] ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_kirim'])) ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_terima'])) ?></td>
                    <td>
                        <span class="badge-success">✔ Diterima</span>
                    </td>
                </tr>
            <?php endwhile; ?>

        </tbody>
    </table>
</div>


<div id="mapModal" class="modal">
    <div class="modal-content">
        <h3>📍 Rute Pengantaran</h3>

        <!-- WRAPPER WAJIB -->
        <div id="mapWrapper"></div>

        <div class="modal-footer">
            <button class="btn-close" onclick="closeMap()">Tutup</button>
        </div>
    </div>
</div>


<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>


<script>
    let map = null;
    let routeLayer = null;

    function openMap(outletLat, outletLng) {

        if (!navigator.geolocation) {
            alert('GPS tidak didukung');
            return;
        }

        navigator.geolocation.getCurrentPosition(pos => {

            const petugasLat = pos.coords.latitude;
            const petugasLng = pos.coords.longitude;

            document.getElementById('mapModal').style.display = 'flex';

            // 🔥 RESET TOTAL CONTAINER
            document.getElementById('mapWrapper').innerHTML =
                '<div id="map" style="height:420px;border-radius:10px;"></div>';

            // FIX ICON LEAFLET (ANTI TRACKING ERROR)
            delete L.Icon.Default.prototype._getIconUrl;
            L.Icon.Default.mergeOptions({
                iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
                iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
                shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
            });

            map = L.map('map').setView([petugasLat, petugasLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);

            // MARKER PETUGAS
            L.marker([petugasLat, petugasLng])
                .addTo(map)
                .bindPopup('📍 Lokasi Petugas')
                .openPopup();

            // MARKER OUTLET
            L.marker([outletLat, outletLng])
                .addTo(map)
                .bindPopup('🏪 Lokasi Outlet');

            // RUTE OSRM
            fetch(`https://router.project-osrm.org/route/v1/driving/${petugasLng},${petugasLat};${outletLng},${outletLat}?overview=full&geometries=geojson`)
                .then(res => res.json())
                .then(data => {
                    routeLayer = L.geoJSON(data.routes[0].geometry, {
                        style: { color: '#2563eb', weight: 5 }
                    }).addTo(map);

                    map.fitBounds(routeLayer.getBounds());
                });

        }, () => alert('Gagal mengambil lokasi petugas'),
            { enableHighAccuracy: true });
    }

    function closeMap() {
        document.getElementById('mapModal').style.display = 'none';

        if (map) {
            map.remove();
            map = null;
        }

        document.getElementById('mapWrapper').innerHTML = '';
    }
</script>


<style>
    .btn-map {
        background: none;
        border: none;
        color: #2563eb;
        cursor: pointer;
        font-weight: 600;
    }

    .modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .5);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: #fff;
        width: 90%;
        max-width: 900px;
        border-radius: 12px;
        padding: 15px;
    }

    .modal-footer {
        text-align: right;
        margin-top: 10px;
    }

    .btn-close {
        background: #dc2626;
        color: #fff;
        border: none;
        padding: 6px 14px;
        border-radius: 8px;
        cursor: pointer;
    }
</style>

<style>
    /* Wrapper */
    .table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    /* Table */
    .admin-table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
        background: #fff;
        font-size: 14px;
    }

    /* Header */
    .admin-table th {
        background: #2c3e50;
        color: #fff;
        padding: 12px;
        text-align: center;
        font-weight: 600;
        border: 1px solid #ddd;
    }

    /* Body */
    .admin-table td {
        padding: 11px;
        border: 1px solid #ddd;
        text-align: center;
    }

    /* Hover */
    .admin-table tbody tr:hover {
        background: #f4f6f8;
    }

    /* Kolom khusus */
    .admin-table td:first-child,
    .admin-table td:nth-child(3) {
        text-align: center;
    }

    /* Footer */
    .admin-table tfoot td {
        background: #f0f4ff;
        font-weight: 700;
    }
</style>