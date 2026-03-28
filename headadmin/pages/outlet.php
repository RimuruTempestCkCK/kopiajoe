<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

/* ================= CEK ROLE ================= */
if (($_SESSION['role'] ?? '') !== 'headadmin') {
    echo "<p>Akses ditolak.</p>";
    exit;
}

/* ================= DATA OUTLET + RINGKASAN ================= */
$sql = "
    SELECT 
        o.id_outlet,
        o.nama_outlet,
        u.nama AS nama_penjaga,

        COUNT(DISTINCT t.id) AS jumlah_transaksi,
        COALESCE(SUM(t.amount),0) AS total_pendapatan,

        COALESCE(SUM(
            CASE 
                WHEN ps.status = 'diterima' THEN ps.jumlah_kirim 
                ELSE 0 
            END
        ),0) AS total_stok_masuk

    FROM outlets o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN transactions t ON t.outlet_id = o.id_outlet
    LEFT JOIN pengantaran_stok ps ON ps.id_outlet = o.id_outlet

    GROUP BY o.id_outlet
    ORDER BY o.nama_outlet ASC
";

$result = $conn->query($sql);
?>

<div class="page-content active">

    <div class="card">
        <h2>🏬 Laporan Seluruh Outlet</h2>
        <span>Ringkasan penjualan & stok seluruh outlet</span>
    </div>

    <div class="card">
        <h3>📊 Rekap Outlet</h3>

        <div class="table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Outlet</th>
                        <th>Penjaga</th>
                        <th>Jumlah Transaksi</th>
                        <th>Total Pendapatan</th>
                        <th>Total Stok Masuk</th>
                    </tr>
                </thead>
                <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
                                <td><?= htmlspecialchars($row['nama_penjaga']) ?></td>
                                <td><?= $row['jumlah_transaksi'] ?></td>
                                <td style="color:#16a34a;font-weight:600;">
                                    Rp <?= number_format($row['total_pendapatan'], 0, ',', '.') ?>
                                </td>
                                <td style="color:#2563eb;font-weight:600;">
                                    +<?= $row['total_stok_masuk'] ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;color:#999;">
                                Belum ada data outlet
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

</div>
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