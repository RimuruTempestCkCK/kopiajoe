<?php
require_once '../config.php';
$conn = getConnection();

// ===== KPI UTAMA =====
$total_penjaga = $conn->query("SELECT COUNT(*) total FROM users WHERE role='penjaga'")->fetch_assoc()['total'];
$total_outlet = $conn->query("SELECT COUNT(*) total FROM outlets")->fetch_assoc()['total'];
$total_transaksi = $conn->query("SELECT COUNT(*) total FROM transactions")->fetch_assoc()['total'];

$total_pendapatan = $conn->query("SELECT SUM(amount) total FROM transactions")->fetch_assoc()['total'] ?? 0;

// Hari ini
$pendapatan_hari_ini = $conn->query("
    SELECT SUM(amount) total 
    FROM transactions 
    WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'] ?? 0;

$transaksi_hari_ini = $conn->query("
    SELECT COUNT(*) total 
    FROM transactions 
    WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'];

// Inventori
$total_barang = $conn->query("SELECT COUNT(*) total FROM barang")->fetch_assoc()['total'];

$stok_kritis = $conn->query("
    SELECT COUNT(*) total 
    FROM stok 
    WHERE qty <= min_qty
")->fetch_assoc()['total'];

// Top outlet
$top_outlet = $conn->query("
    SELECT o.nama_outlet, SUM(t.amount) total
    FROM transactions t
    JOIN outlets o ON o.id_outlet = t.outlet_id
    GROUP BY t.outlet_id
    ORDER BY total DESC
    LIMIT 5
");
?>



<!-- Home Page -->
<div id="home" class="page-content active">

    <div class="card">
        <h2>📊 Dashboard Admin</h2>
        <p class="desc">Ringkasan performa seluruh sistem KopiaJoe</p>


        <!-- Dashboard Grid -->
        <div class="dashboard-grid">

            <div class="dash-card green">
                <div class="dash-icon">💰</div>
                <div class="dash-title">Pendapatan Hari Ini</div>
                <div class="dash-value">Rp <?= number_format($pendapatan_hari_ini, 0, ',', '.') ?></div>
            </div>

            <div class="dash-card blue">
                <div class="dash-icon">🧾</div>
                <div class="dash-title">Transaksi Hari Ini</div>
                <div class="dash-value"><?= $transaksi_hari_ini ?></div>
            </div>

            <div class="dash-card purple">
                <div class="dash-icon">📦</div>
                <div class="dash-title">Total Barang</div>
                <div class="dash-value"><?= $total_barang ?></div>
            </div>

            <div class="dash-card red">
                <div class="dash-icon">⚠️</div>
                <div class="dash-title">Stok Kritis</div>
                <div class="dash-value"><?= $stok_kritis ?></div>
            </div>

        </div>

        <div class="dashboard-grid">

            <div class="dash-card">
                <div class="dash-icon">🏪</div>
                <div class="dash-title">Total Outlet</div>
                <div class="dash-value"><?= $total_outlet ?></div>
            </div>

            <div class="dash-card">
                <div class="dash-icon">👥</div>
                <div class="dash-title">Total Penjaga</div>
                <div class="dash-value"><?= $total_penjaga ?></div>
            </div>

            <div class="dash-card">
                <div class="dash-icon">📊</div>
                <div class="dash-title">Total Transaksi</div>
                <div class="dash-value"><?= $total_transaksi ?></div>
            </div>

            <div class="dash-card">
                <div class="dash-icon">💵</div>
                <div class="dash-title">Total Pendapatan</div>
                <div class="dash-value">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
            </div>

        </div>

        <div class="card">
            <h3>🏆 Top 5 Outlet Penjualan</h3>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Outlet</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $top_outlet->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
                            <td>Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>






</div>



<style>
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .dash-card {
        background: #fff;
        padding: 20px;
        border-radius: 14px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, .1);
        transition: .3s;
    }

    .dash-card:hover {
        transform: translateY(-5px);
    }

    .green {
        border-left: 5px solid #2ecc71
    }

    .blue {
        border-left: 5px solid #3498db
    }

    .purple {
        border-left: 5px solid #9b59b6
    }

    .red {
        border-left: 5px solid #e74c3c
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    .admin-table th,
    .admin-table td {
        padding: 12px;
        border-bottom: 1px solid #eee;
    }

    .admin-table th {
        background: #f8f8f8;
        text-align: left;
    }

    /* Card Beranda tetap di posisi */
    #home .card {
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
</style>