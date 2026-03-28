<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

// Ambil semua outlet
$outlet_ids = [];
$qOutlet = $conn->query("SELECT id_outlet, nama_outlet FROM outlets");
while ($r = $qOutlet->fetch_assoc()) {
    $outlet_ids[$r['id_outlet']] = $r['nama_outlet'];
}

if (empty($outlet_ids)) {
    echo "<p>Tidak ada outlet terdaftar.</p>";
    exit;
}

$ids = implode(',', array_keys($outlet_ids));

// Ambil riwayat pengantaran stok untuk semua outlet
$sql_stok = "
    SELECT 
        ps.id_pengantaran,
        ps.id_outlet,
        b.nama_barang,
        ps.jumlah_kirim,
        ps.tanggal_kirim,
        ps.status
    FROM pengantaran_stok ps
    JOIN barang b ON ps.id_barang = b.id_barang
    ORDER BY ps.tanggal_kirim DESC
";

$stok_pengantaran = $conn->query($sql_stok)->fetch_all(MYSQLI_ASSOC);

// Hitung total stok diterima
$total_stok_masuk = 0;
foreach ($stok_pengantaran as $s) {
    if ($s['status'] === 'diterima') {
        $total_stok_masuk += $s['jumlah_kirim'];
    }
}
?>

<div id="stok-list" class="page-content active">

    <div class="card">
        <h2>📊 Laporan Pengantaran</h2>
        <span>Riwayat pengantaran stok untuk semua outlet</span>
    </div>

    <div class="card">
        <h3>📋 Riwayat Pengantaran Stok</h3>
        <?php if (!empty($stok_pengantaran)): ?>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Outlet</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Tanggal Kirim</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stok_pengantaran as $i => $s): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($outlet_ids[$s['id_outlet']] ?? '-') ?></td>
                                <td><?= htmlspecialchars($s['nama_barang']) ?></td>
                                <td style="color:#16a34a;font-weight:600;">+<?= $s['jumlah_kirim'] ?></td>
                                <td><?= date('d M Y H:i', strtotime($s['tanggal_kirim'])) ?></td>
                                <td>
                                    <?php
                                    switch ($s['status']) {
                                        case 'menunggu':
                                            echo '<span style="color:#f39c12;font-weight:600;">⏳ Menunggu</span>';
                                            break;
                                        case 'dikirim':
                                            echo '<span style="color:#3498db;font-weight:600;">🚚 Dikirim</span>';
                                            break;
                                        case 'diterima':
                                            echo '<span style="color:#27ae60;font-weight:600;">✅ Diterima</span>';
                                            break;
                                        default:
                                            echo '<span style="color:#999;">-</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align:center;color:#999;padding:20px;">Belum ada pengantaran stok yang tercatat.</p>
        <?php endif; ?>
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