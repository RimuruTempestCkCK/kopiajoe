<?php
require_once '../config.php';
$conn = getConnection();

/* =======================
   PROSES KIRIM PENGANTARAN
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_id'])) {
    $id = intval($_POST['kirim_id']);

    if ($id > 0) {
        $stmt = $conn->prepare("
            UPDATE pengantaran_stok
            SET status = 'dikirim',
                tanggal_kirim = NOW()
            WHERE id_pengantaran = ?
              AND status = 'menunggu'
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        header("Location: dashboard.php?page=pengantaran_stok");
        exit;
    }
}



/* =======================
   AMBIL DATA PENGANTARAN
======================= */
$sql = "
    SELECT 
        ps.id_pengantaran,
        o.nama_outlet,
        b.nama_barang,
        ps.jumlah_kirim,
        ps.status,
        ps.tanggal_kirim,
        ps.tanggal_terima,
        ps.created_at
    FROM pengantaran_stok ps
    LEFT JOIN outlets o ON ps.id_outlet = o.id_outlet
    LEFT JOIN barang b ON ps.id_barang = b.id_barang
    ORDER BY ps.created_at DESC
";

$result = $conn->query($sql);
?>

<style>
    .box {
        background: #fff;
        padding: 20px;
        border-radius: 8px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th,
    td {
        padding: 10px;
        border: 1px solid #ddd;
        text-align: center;
    }

    th {
        background: #2c3e50;
        color: #fff;
    }

    .status-menunggu {
        color: orange;
        font-weight: bold;
    }

    .status-dikirim {
        color: blue;
        font-weight: bold;
    }

    .status-diterima {
        color: green;
        font-weight: bold;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    table {
        min-width: 900px;
        /* paksa supaya bisa geser */
    }
</style>

<div class="card">
    <h2>🚚 Pengantaran Stok</h2>
    <span style="color:#777;font-size:13px;">
        Ringkasan aktivitas pengiriman stok ke seluruh outlet
    </span>
</div>


<div class="box">
    <h3>📋 Daftar Pengantaran Stok</h3>

    <?php if (!$result): ?>
        <p style="color:red;">Query Error: <?= $conn->error ?></p>
    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Outlet</th>
                        <th>Barang</th>
                        <th>Jumlah Kirim</th>
                        <th>Status</th>
                        <th>Tgl Kirim</th>
                        <th>Tgl Terima</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php $no = 1;
                        while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= $row['nama_outlet'] ?></td>
                                <td><?= $row['nama_barang'] ?></td>
                                <td><?= $row['jumlah_kirim'] ?></td>
                                <td class="status-<?= $row['status'] ?>">
                                    <?= ucfirst($row['status']) ?>
                                </td>
                                <td><?= $row['tanggal_kirim'] ?? '-' ?></td>
                                <td><?= $row['tanggal_terima'] ?? '-' ?></td>
                                <td>
                                    <?php if ($row['status'] === 'menunggu'): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="kirim_id" value="<?= $row['id_pengantaran'] ?>">
                                            <button type="submit"
                                                style="
                                                    background:#4d6cfb;
                                                    color:white;
                                                    border:none;
                                                    padding:6px 12px;
                                                    border-radius:8px;
                                                    cursor:pointer;
                                                    font-weight:600;
                                                ">
                                                🚚 Kirim
                                            </button>
                                        </form>
                                    <?php elseif ($row['status'] === 'dikirim'): ?>
                                        <span style="color:#3498db;font-weight:bold;">🚚 Dalam Perjalanan</span>
                                    <?php else: ?>
                                        <span style="color:#27ae60;font-weight:bold;">✅ Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">📦 Belum ada data pengantaran</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</div>