<?php
require_once '../config.php';
$conn = getConnection();

$user_id = (int)$_SESSION['user_id'];

/* ================= OUTLET MILIK PENJAGA ================= */
$outlet_ids = [];
$qOutlet = $conn->query("SELECT id_outlet FROM outlets WHERE user_id = $user_id");
while ($r = $qOutlet->fetch_assoc()) {
    $outlet_ids[] = $r['id_outlet'];
}

// Jika user punya lebih dari 1 outlet, kita ambil semua ID
$ids = $outlet_ids ? implode(',', $outlet_ids) : '0';

/* ================= KPI ================= */
$total_outlet = count($outlet_ids);

$total_transaksi = (int)($conn->query("
    SELECT COUNT(*) total FROM transactions 
    WHERE outlet_id IN ($ids)
")->fetch_assoc()['total'] ?? 0);

$total_pendapatan = (float)($conn->query("
    SELECT SUM(amount) total FROM transactions 
    WHERE outlet_id IN ($ids)
")->fetch_assoc()['total'] ?? 0);

$pendapatan_hari_ini = (float)($conn->query("
    SELECT SUM(amount) total FROM transactions 
    WHERE outlet_id IN ($ids) 
    AND DATE(created_at)=CURDATE()
")->fetch_assoc()['total'] ?? 0);

$transaksi_hari_ini = (int)($conn->query("
    SELECT COUNT(*) total FROM transactions 
    WHERE outlet_id IN ($ids) 
    AND DATE(created_at)=CURDATE()
")->fetch_assoc()['total'] ?? 0);

/* ================= INVENTORI ================= */
$total_item = (int)($conn->query("
    SELECT COUNT(*) total FROM stok 
    WHERE id_outlet IN ($ids)
")->fetch_assoc()['total'] ?? 0);

$stok_kritis = (int)($conn->query("
    SELECT COUNT(*) total FROM stok 
    WHERE id_outlet IN ($ids) AND qty <= min_qty
")->fetch_assoc()['total'] ?? 0);

/* ================= DATA GRAFIK ================= */
$chartLabel = [];
$chartData  = [];

$q = $conn->query("
    SELECT DATE(created_at) tgl, SUM(amount) total
    FROM transactions
    WHERE outlet_id IN ($ids)
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
");

while ($r = $q->fetch_assoc()) {
    $chartLabel[] = date('d M', strtotime($r['tgl']));
    $chartData[]  = (float)$r['total'];
}

/* ================= RIWAYAT PENAMBAHAN STOK ================= */
$sql_stok_masuk = "
    SELECT 
        b.nama_barang,
        ps.jumlah_kirim,
        ps.tanggal_terima
    FROM pengantaran_stok ps
    JOIN barang b ON ps.id_barang = b.id_barang
    WHERE ps.id_outlet IN ($ids)
      AND ps.status = 'diterima'
    ORDER BY ps.tanggal_terima DESC
";

$stok_masuk = $conn->query($sql_stok_masuk)->fetch_all(MYSQLI_ASSOC);

// Hitung total stok masuk
$total_stok_masuk = array_sum(array_column($stok_masuk, 'jumlah_kirim'));

// Jika mau, bisa juga hitung total pendapatan dari detail transaksi
$trans_detail = $conn->query("
    SELECT amount FROM transactions 
    WHERE outlet_id IN ($ids)
")->fetch_all(MYSQLI_ASSOC);

$total_pendapatan = array_sum(array_column($trans_detail, 'amount'));
?>


<div id="home" class="page-content active">

    <div class="header">
        <h2>🏪 Dashboard Penjaga Outlet</h2>
        <span>Ringkasan performa outlet Anda</span>
    </div>

    <!-- KPI GRID (SAMA DENGAN ADMIN) -->
    <div class="kpi-grid">

        <div class="kpi green">
            <span class="kpi-icon">💸</span>
            <small>Pendapatan Hari Ini</small>
            <strong>Rp <?= number_format($pendapatan_hari_ini, 0, ',', '.') ?></strong>
        </div>

        <div class="kpi purple">
            <span class="kpi-icon">📦</span>
            <small>Total Item</small>
            <strong><?= $total_item ?></strong>
        </div>

        <div class="kpi red">
            <span class="kpi-icon">⚠️</span>
            <small>Stok Kritis</small>
            <strong><?= $stok_kritis ?></strong>
        </div>

        <div class="kpi">
            <span class="kpi-icon">🔄</span>
            <small>Total Transaksi</small>
            <strong><?= $total_transaksi ?></strong>
        </div>

        <div class="kpi">
            <span class="kpi-icon">💰</span>
            <small>Total Pendapatan</small>
            <strong>Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></strong>
        </div>

        <div class="kpi red">
            <span class="kpi-icon">📦</span>
            <small>Total Stok Masuk</small>
            <strong>+<?= $total_stok_masuk ?></strong>
        </div>

    </div>


    <!-- GRAFIK -->
    <div class="card chart-card">
        <h3>📈 Pendapatan 7 Hari Terakhir</h3>
        <canvas id="salesChart"></canvas>
    </div>





    <!-- UPDATE LOCATION MODAL -->
    <div id="locationModal" class="logout-modal">
        <div class="logout-box">
            <i class="fas fa-map-marker-alt logout-icon"></i>
            <h3>Perbarui Lokasi Outlet</h3>
            <p>⚠️ Silakan perbarui lokasi outlet Anda agar data performa tetap akurat.</p>

            <div class="logout-actions">
                <button class="btn-cancel" onclick="closeLocationModal()">Tutup</button>
                <a href="dashboard.php?page=notifications" class="btn-logout">Perbarui Lokasi</a>
            </div>
        </div>
    </div>

</div>



<script>
    function openLocationModal() {
        document.getElementById('locationModal').style.display = 'flex';
    }

    function closeLocationModal() {
        document.getElementById('locationModal').style.display = 'none';
    }

    // Auto tampil jika perlu update lokasi
    document.addEventListener('DOMContentLoaded', () => {
        const show = <?= $locationNeedsUpdate ? 'true' : 'false' ?>;
        if (show) openLocationModal();
    });

    // Tutup modal jika klik area gelap
    document.getElementById('locationModal').addEventListener('click', function(e) {
        if (e.target === this) closeLocationModal();
    });
</script>

<style>
    .logout-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        z-index: 2000;
        align-items: center;
        justify-content: center;
    }

    .logout-box {
        background: #fff;
        padding: 22px;
        width: 90%;
        max-width: 320px;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        animation: popup 0.25s ease;
    }

    @keyframes popup {
        from {
            transform: scale(0.9);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    .logout-icon {
        font-size: 34px;
        color: #f39c12;
        /* kuning/orange untuk peringatan */
        margin-bottom: 10px;
    }

    .logout-box h3 {
        margin: 0 0 6px;
        color: #333;
    }

    .logout-box p {
        color: #666;
        margin-bottom: 18px;
        font-size: 14px;
    }

    .logout-actions {
        display: flex;
        gap: 10px;
    }

    .logout-actions a,
    .logout-actions button {
        flex: 1;
        padding: 10px;
        border-radius: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        font-size: 14px;
    }

    .btn-cancel {
        background: #ecf0f1;
        color: #333;
    }

    .btn-logout {
        background: linear-gradient(135deg, #f39c12, #e67e22);
        color: #fff;
        text-decoration: none;
    }
</style>













<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabel) ?>,
            datasets: [{
                data: <?= json_encode($chartData) ?>,
                tension: .4,
                fill: true,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>












<style>
    .kpi {
        position: relative;
    }

    .kpi-icon {
        position: absolute;
        top: 12px;
        right: 14px;
        font-size: 26px;
        opacity: 1;
    }

    .header h2 {
        margin: 0
    }

    .header span {
        color: #777
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 14px;
        margin: 20px 0;
    }

    .kpi {
        background: #fff;
        padding: 14px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
    }

    .kpi small {
        color: #666;
        font-size: 13px
    }

    .kpi strong {
        display: block;
        font-size: 18px;
        margin-top: 6px
    }

    .green {
        border-left: 4px solid #2ecc71
    }

    .blue {
        border-left: 4px solid #3498db
    }

    .purple {
        border-left: 4px solid #9b59b6
    }

    .red {
        border-left: 4px solid #e74c3c
    }

    .card {
        background: #fff;
        padding: 18px;
        border-radius: 14px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
        margin-top: 20px;
    }

    .chart-card {
        height: 320px
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
    }

    .admin-table th,
    td {
        padding: 10px;
        border-bottom: 1px solid #eee;
    }
</style>