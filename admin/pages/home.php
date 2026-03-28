<?php
require_once '../config.php';
$conn = getConnection();

/* ================= KPI ================= */
$total_penjaga    = (int) $conn->query("SELECT COUNT(*) total FROM users WHERE role='penjaga'")->fetch_assoc()['total'];
$total_outlet     = (int) $conn->query("SELECT COUNT(*) total FROM outlets")->fetch_assoc()['total'];
$total_transaksi  = (int) $conn->query("SELECT COUNT(*) total FROM transactions")->fetch_assoc()['total'];
$total_pendapatan = (float) ($conn->query("SELECT SUM(amount) total FROM transactions")->fetch_assoc()['total'] ?? 0);

/* ================= HARI INI ================= */
$pendapatan_hari_ini = (float) ($conn->query("
    SELECT SUM(amount) total FROM transactions WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'] ?? 0);

$transaksi_hari_ini = (int) $conn->query("
    SELECT COUNT(*) total FROM transactions WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'];

/* ================= INVENTORI ================= */
$total_barang = (int) $conn->query("SELECT COUNT(*) total FROM barang")->fetch_assoc()['total'];
$stok_kritis  = (int) $conn->query("SELECT COUNT(*) total FROM stok WHERE qty<=min_qty")->fetch_assoc()['total'];

/* ================= DATA GRAFIK (7 HARI) ================= */
$chartLabel = [];
$chartData  = [];

$q = $conn->query("
    SELECT DATE(created_at) tgl, SUM(amount) total
    FROM transactions
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
");

while ($r = $q->fetch_assoc()) {
    $chartLabel[] = date('d M', strtotime($r['tgl']));
    $chartData[]  = (float)$r['total'];
}

/* ================= TOP OUTLET ================= */
$top_outlet = $conn->query("
    SELECT o.nama_outlet, SUM(t.amount) total
    FROM transactions t
    JOIN outlets o ON o.id_outlet=t.outlet_id
    GROUP BY t.outlet_id
    ORDER BY total DESC
    LIMIT 5
");
?>



<div id="home" class="page-content active">

    <div class="header">
        <h2>📊 Dashboard Admin</h2>
        <span>Ringkasan performa KopiaJoe</span>
    </div>

    <!-- KPI -->
    <div class="kpi-grid">

        <!-- <div class="kpi green">
            <span class="kpi-icon">💸</span>
            <small>Pendapatan Hari Ini</small>
            <strong>Rp <?= number_format($pendapatan_hari_ini, 0, ',', '.') ?></strong>
        </div> -->

        <div class="kpi blue">
            <span class="kpi-icon">🧾</span>
            <small>Transaksi Hari Ini</small>
            <strong><?= $transaksi_hari_ini ?></strong>
        </div>

        <div class="kpi purple">
            <span class="kpi-icon">📦</span>
            <small>Total Produk</small>
            <strong><?= $total_barang ?></strong>
        </div>

        <div class="kpi red">
            <span class="kpi-icon">⚠️</span>
            <small>Stok Kritis</small>
            <strong><?= $stok_kritis ?></strong>
        </div>

        <div class="kpi">
            <span class="kpi-icon">🏪</span>
            <small>Total Outlet</small>
            <strong><?= $total_outlet ?></strong>
        </div>

        <div class="kpi">
            <span class="kpi-icon">👤</span>
            <small>Total Penjaga</small>
            <strong><?= $total_penjaga ?></strong>
        </div>

        <!-- <div class="kpi">
            <span class="kpi-icon">🔄</span>
            <small>Total Transaksi</small>
            <strong><?= $total_transaksi ?></strong>
        </div> -->

        <div class="kpi">
            <span class="kpi-icon">💰</span>
            <small>Total Pendapatan</small>
            <strong>Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></strong>
        </div>

    </div>


    <!-- GRAFIK -->
    <div class="card chart-card">
        <h3>📈 Pendapatan 7 Hari Terakhir</h3>
        <canvas id="salesChart"></canvas>
    </div>

    <!-- TOP OUTLET -->
    <div class="card">
        <h3>🏆 Top 5 Outlet</h3>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Outlet</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($r = $top_outlet->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['nama_outlet']) ?></td>
                        <td>Rp <?= number_format($r['total'], 0, ',', '.') ?></td>
                    </tr>
                <?php endwhile ?>
            </tbody>
        </table>
    </div>

</div>


<style>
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


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabel) ?>,
            datasets: [{
                label: 'Pendapatan',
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