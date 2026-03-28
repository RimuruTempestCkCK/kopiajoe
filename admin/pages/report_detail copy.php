<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php';
$conn = getConnection();

// ambil parameter user dan outlet
$user_id = $_GET['user_id'] ?? 0;
$outlet_id = $_GET['outlet_id'] ?? 0;

// query detail transaksi
$sql = "SELECT id, amount, created_at 
        FROM transactions 
        WHERE outlet_id = ? 
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $outlet_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="card">
    <h2>Detail Transaksi</h2>
    <table border="1" cellpadding="10" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>NO</th>
                <th>Tanggal</th>
                <th>Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php $no = 1; ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= $row['created_at'] ?></td>
                        <td>Rp <?= number_format($row['amount'], 2, ',', '.') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3">Tidak ada transaksi</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>