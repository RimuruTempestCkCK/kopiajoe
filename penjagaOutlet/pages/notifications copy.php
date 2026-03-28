<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

$user_id = $_SESSION['user_id'] ?? 0;

/* ================= HANDLE AJAX POST ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    ob_clean(); // 🔥 WAJIB: cegah HTML ikut terkirim

    if ($user_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Session habis, silakan login ulang'
        ]);
        exit;
    }

    // Ambil outlet
    $stmt = $conn->prepare("
        SELECT id_outlet
        FROM outlets
        WHERE user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $outlet = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$outlet) {
        echo json_encode(['success' => false, 'message' => 'Outlet tidak ditemukan']);
        exit;
    }

    /* ===== SIMPAN LOKASI ===== */
    if (isset($_POST['auto_location'])) {
        $latitude  = $_POST['latitude'] ?? null;
        $longitude = $_POST['longitude'] ?? null;
        $alamat    = trim($_POST['alamat'] ?? '');

        if ($latitude === null || $longitude === null || $alamat === '') {
            echo json_encode([
                'success' => false,
                'message' => 'Alamat dan lokasi wajib diisi'
            ]);
            exit;
        }

        $stmt = $conn->prepare("
            UPDATE outlets
            SET latitude = ?, longitude = ?, alamat = ?
            WHERE id_outlet = ?
        ");
        $stmt->bind_param("ddsi", $latitude, $longitude, $alamat, $outlet['id_outlet']);
        $ok = $stmt->execute();

        echo json_encode([
            'success' => $ok,
            'message' => $ok
                ? '📍 Lokasi berhasil disimpan'
                : 'Gagal menyimpan lokasi'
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

        echo json_encode([
            'success' => true,
            'message' => '🔄 Lokasi berhasil direset'
        ]);
        exit;
    }

    echo json_encode([
        'success' => false,
        'message' => 'Request tidak valid'
    ]);
    exit;
}

/* ================= AMBIL DATA UNTUK TAMPILAN ================= */
$stmt = $conn->prepare("
    SELECT nama_outlet, latitude, longitude, alamat
    FROM outlets
    WHERE user_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$outlet = $stmt->get_result()->fetch_assoc();
$stmt->close();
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
                "
            ><?= htmlspecialchars($outlet['alamat'] ?? '') ?></textarea>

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
</div>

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
    return fetch('', { method: 'POST', body: formData })
        .then(r => r.text())
        .then(t => {
            try {
                return JSON.parse(t);
            } catch {
                console.error('INVALID RESPONSE:', t);
                return { success:false, message:'Response server tidak valid' };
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
            if (d.success) setTimeout(() => location.reload(), 800);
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