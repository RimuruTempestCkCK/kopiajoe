<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

// Ambil id penjaga login
$user_id = $_SESSION['user_id'] ?? 0;

// Ambil outlet yang dijaga penjaga login
$outletSql = "SELECT id_outlet, nama_outlet FROM outlets WHERE user_id = ? LIMIT 1";
$stmt = $conn->prepare($outletSql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$outlet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$outlet) {
    echo "<p>Tidak ada outlet terdaftar untuk akun ini.</p>";
    exit;
}

$outlet_id = $outlet['id_outlet'];
$nama_outlet = $outlet['nama_outlet'];

// Ambil ringkasan transaksi
$sql = "SELECT 
            COUNT(id) AS jumlah_transaksi,
            COALESCE(SUM(amount),0) AS total_transaksi
        FROM transactions
        WHERE outlet_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $outlet_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ambil transaksi detail
$sql_detail = "SELECT item_name, quantity, amount, created_at FROM transactions WHERE outlet_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql_detail);
$stmt->bind_param("i", $outlet_id);
$stmt->execute();
$trans_detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ================= RIWAYAT PENAMBAHAN STOK =================
$sql_stok_masuk = "
    SELECT 
        b.nama_barang,
        ps.jumlah_kirim,
        ps.tanggal_terima
    FROM pengantaran_stok ps
    JOIN barang b ON ps.id_barang = b.id_barang
    WHERE ps.id_outlet = ?
      AND ps.status = 'diterima'
    ORDER BY ps.tanggal_terima DESC
";
$stmt = $conn->prepare($sql_stok_masuk);
$stmt->bind_param("i", $outlet_id);
$stmt->execute();
$stok_masuk = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Hitung total
$total_pendapatan = 0;
if (!empty($trans_detail)) {
    foreach ($trans_detail as $t) {
        $total_pendapatan += $t['amount'];
    }
}

$total_stok_masuk = 0;
if (!empty($stok_masuk)) {
    foreach ($stok_masuk as $s) {
        $total_stok_masuk += $s['jumlah_kirim'];
    }
}
?>

<div id="report" class="page-content active">

    <div class="card">
        <h2>📄 Laporan Penjualan</h2>
        <span>Ringkasan transaksi dan riwayat stok outlet Anda</span>
    </div>


    <!-- TABEL DETAIL TRANSAKSI -->
    <div class="card">
        <h3>📋 Detail Transaksi</h3>
        <?php if (!empty($trans_detail)): ?>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Total (Rp)</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trans_detail as $index => $t): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($t['item_name']) ?></td>
                                <td><?= $t['quantity'] ?></td>
                                <td>Rp <?= number_format($t['amount'], 0, ',', '.') ?></td>
                                <td><?= date('d M Y H:i', strtotime($t['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:#f0f4ff;font-weight:700;">
                            <td colspan="3" style="text-align:right;padding:12px;">
                                💰 Total Pendapatan
                            </td>
                            <td colspan="2" style="color:#16a34a;padding:12px;">
                                Rp <?= number_format($total_pendapatan, 0, ',', '.') ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align:center;color:#999;padding:20px;">Belum ada transaksi yang tercatat.</p>
        <?php endif; ?>
    </div>

    <!-- TABEL RIWAYAT STOK MASUK -->
    <div class="card">
        <h3>📦 Riwayat Penambahan Stok</h3>
        <?php if (!empty($stok_masuk)): ?>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Jumlah Masuk</th>
                            <th>Tanggal Diterima</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stok_masuk as $i => $s): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($s['nama_barang']) ?></td>
                                <td style="color:#16a34a;font-weight:600;">
                                    +<?= $s['jumlah_kirim'] ?>
                                </td>
                                <td><?= date('d M Y H:i', strtotime($s['tanggal_terima'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:#f0f4ff;font-weight:700;">
                            <td colspan="2" style="text-align:right;padding:12px;">
                                🟢 Total Penambahan Stok
                            </td>
                            <td style="color:#16a34a;padding:12px;">
                                +<?= $total_stok_masuk ?>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align:center;color:#999;padding:20px;">Belum ada riwayat penambahan stok.</p>
        <?php endif; ?>
    </div>

</div>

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

    .card h3 {
        margin-top: 0;
        margin-bottom: 15px;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
    }

    .admin-table th,
    .admin-table td {
        padding: 10px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }

    .admin-table th {
        background-color: #f8f9fa;
        font-weight: 600;
        color: #333;
    }

    .admin-table tbody tr:hover {
        background-color: #f8f9fa;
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
