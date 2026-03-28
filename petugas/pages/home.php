<?php
require_once '../config.php';
$conn = getConnection();

/* ================= KPI ================= */
$total_penjaga = (int) $conn->query("SELECT COUNT(*) total FROM users WHERE role='penjaga'")->fetch_assoc()['total'];
$total_outlet = (int) $conn->query("SELECT COUNT(*) total FROM outlets")->fetch_assoc()['total'];
$total_transaksi = (int) $conn->query("SELECT COUNT(*) total FROM transactions")->fetch_assoc()['total'];
$total_pendapatan = (float) ($conn->query("SELECT SUM(amount) total FROM transactions")->fetch_assoc()['total'] ?? 0);


/* ================= PENGANTARAN KPI ================= */
$permintaan_pengantaran = (int) $conn->query("
    SELECT COUNT(*) total 
    FROM pengantaran_stok 
    WHERE status='menunggu'
")->fetch_assoc()['total'];

$total_pengantaran_berhasil = (int) $conn->query("
    SELECT COUNT(*) total 
    FROM pengantaran_stok 
    WHERE status='diterima'
")->fetch_assoc()['total'];


/* ================= HARI INI ================= */
$pendapatan_hari_ini = (float) ($conn->query("
    SELECT SUM(amount) total FROM transactions WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'] ?? 0);

$transaksi_hari_ini = (int) $conn->query("
    SELECT COUNT(*) total FROM transactions WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'];

/* ================= INVENTORI ================= */
$total_barang = (int) $conn->query("SELECT COUNT(*) total FROM barang")->fetch_assoc()['total'];
$stok_kritis = (int) $conn->query("SELECT COUNT(*) total FROM stok WHERE qty<=min_qty")->fetch_assoc()['total'];

/* ================= DATA GRAFIK (7 HARI) ================= */
$chartLabel = [];
$chartData = [];

$q = $conn->query("
    SELECT DATE(created_at) tgl, SUM(amount) total
    FROM transactions
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
");

while ($r = $q->fetch_assoc()) {
    $chartLabel[] = date('d M', strtotime($r['tgl']));
    $chartData[] = (float) $r['total'];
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



/* ================= GRAFIK PENGANTARAN STOK (7 HARI) ================= */
$pengantaranLabel = [];
$pengantaranMenunggu = [];
$pengantaranDikirim = [];
$pengantaranDiterima = [];

// siapkan tanggal 7 hari
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i day"));
    $pengantaranLabel[] = date('d M', strtotime($tgl));
    $pengantaranMenunggu[$tgl] = 0;
    $pengantaranDikirim[$tgl] = 0;
    $pengantaranDiterima[$tgl] = 0;
}

$q = $conn->query("
    SELECT DATE(created_at) tgl, status, COUNT(*) total
    FROM pengantaran_stok
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at), status
");

while ($r = $q->fetch_assoc()) {
    if ($r['status'] == 'menunggu') {
        $pengantaranMenunggu[$r['tgl']] = (int) $r['total'];
    } elseif ($r['status'] == 'dikirim') {
        $pengantaranDikirim[$r['tgl']] = (int) $r['total'];
    } elseif ($r['status'] == 'diterima') {
        $pengantaranDiterima[$r['tgl']] = (int) $r['total'];
    }
}

?>



<div id="home" class="page-content active">

    <div class="card">
        <h2>📊 Dashboard Petugas</h2>
        <span>Ringkasan operasional sistem</span>
    </div>

    <div class="kpi-grid">

        <!-- <div class="kpi blue">
            <span class="kpi-icon">🏪</span>
            <small>Outlet Perlu Kirim</small>
            <strong><?= $total_outlet ?></strong>
        </div> -->

        <!-- <div class="kpi red">
            <span class="kpi-icon">⚠️</span>
            <small>Barang Stok Kritis</small>
            <strong><?= $stok_kritis ?></strong>
        </div> -->

        <!-- <div class="kpi purple">
            <span class="kpi-icon">📦</span>
            <small>Total Barang</small>
            <strong><?= $total_barang ?></strong>
        </div> -->

        <div class="kpi orange">
            <span class="kpi-icon">📨</span>
            <small>Permintaan Pengantaran</small>
            <strong><?= $permintaan_pengantaran ?></strong>
        </div>

        <div class="kpi green">
            <span class="kpi-icon">✅</span>
            <small>Pengantaran Berhasil</small>
            <strong><?= $total_pengantaran_berhasil ?></strong>
        </div>

    </div>

    <div class="card chart-card">
        <h3>🚚 Grafik Pengantaran Stok (7 Hari)</h3>
        <canvas id="pengantaranChart"></canvas>
    </div>
    <br><br><br><br>

</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctxPengantaran = document.getElementById('pengantaranChart');

    new Chart(ctxPengantaran, {
        type: 'bar',
        data: {
            labels: <?= json_encode($pengantaranLabel) ?>,
            datasets: [{
                label: 'Menunggu',
                data: <?= json_encode(array_values($pengantaranMenunggu)) ?>,
                backgroundColor: '#f39c12'
            },
            {
                label: 'Dikirim',
                data: <?= json_encode(array_values($pengantaranDikirim)) ?>,
                backgroundColor: '#3498db'
            },
            {
                label: 'Diterima',
                data: <?= json_encode(array_values($pengantaranDiterima)) ?>,
                backgroundColor: '#2ecc71'
            }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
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
    .orange {
    border-left: 4px solid #f39c12;
}

</style>