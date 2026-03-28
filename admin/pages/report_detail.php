<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config.php';
$conn = getConnection();

/* ================= PARAMETER ================= */
$user_id = $_GET['user_id'] ?? 0;
$outlet_id = $_GET['outlet_id'] ?? 0;
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

/* ================= FILTER TANGGAL ================= */
$whereDate = "";
$params = [$outlet_id];
$types = "i";

if ($start) {
    $whereDate .= " AND created_at >= ?";
    $params[] = $start . " 00:00:00";
    $types .= "s";
}

if ($end) {
    $whereDate .= " AND created_at <= ?";
    $params[] = $end . " 23:59:59";
    $types .= "s";
}

/* ================= INFO OUTLET ================= */
$stmtOutlet = $conn->prepare("
    SELECT o.nama_outlet, u.username
    FROM outlets o
    JOIN users u ON u.id = o.user_id
    WHERE o.id_outlet = ?
");
$stmtOutlet->bind_param("i", $outlet_id);
$stmtOutlet->execute();
$outlet = $stmtOutlet->get_result()->fetch_assoc();

/* ================= QUERY TRANSAKSI ================= */
$sql = "
    SELECT amount, created_at
    FROM transactions
    WHERE outlet_id = ? $whereDate
    ORDER BY created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>


<style>
    @media print {
        body * {
            visibility: hidden;
        }

        .print-area,
        .print-area * {
            visibility: visible;
        }

        .print-area {
            position: absolute;
            inset: 0;
            width: 100%;
        }

        .no-print {
            display: none !important;
        }
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    th,
    td {
        border: 1px solid #000;
        padding: 6px;
    }

    th {
        background: #f2f2f2;
        text-align: center;
    }
</style>


<div class="card print-area">

    <h2 style="text-align:center;margin-bottom:6px">
        LAPORAN TRANSAKSI PER OUTLET
    </h2>

    <div style="font-size:13px;margin-bottom:12px">
        <b>Outlet :</b> <?= htmlspecialchars($outlet['nama_outlet'] ?? '-') ?><br>
        <b>Penjaga :</b> <?= htmlspecialchars($outlet['username'] ?? '-') ?><br>
        <b>Periode :</b>
        <?= ($start || $end) ? "$start s/d $end" : "Semua Tanggal" ?>
    </div>

    <!-- FILTER -->
    <form method="get" class="no-print" id="autoFilterForm"
        style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">

        <input type="hidden" name="page" value="report">
        <input type="hidden" name="user_id" value="<?= $user_id ?>">
        <input type="hidden" name="outlet_id" value="<?= $outlet_id ?>">

        <input type="date" name="start" value="<?= $start ?>">
        <input type="date" name="end" value="<?= $end ?>">

        <button type="submit">🔍 Filter</button>
        <button type="button" onclick="window.print()">🖨 Cetak</button>
    </form>

    <!-- TABEL -->
    <table>
        <thead>
            <tr>
                <th width="50">No</th>
                <th>Tanggal</th>
                <th>Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php $no = 1;
                $total = 0; ?>
                <?php while ($row = $result->fetch_assoc()):
                    $total += $row['amount']; ?>
                    <tr>
                        <td align="center"><?= $no++ ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        <td align="right">Rp <?= number_format($row['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endwhile; ?>
                <tr style="font-weight:bold">
                    <td colspan="2" align="center">TOTAL</td>
                    <td align="right">Rp <?= number_format($total, 0, ',', '.') ?></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="3" align="center">Tidak ada transaksi</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>



<script>
    const form = document.getElementById('autoFilterForm');
    const start = form.querySelector('input[name="start"]');
    const end = form.querySelector('input[name="end"]');

    [start, end].forEach(el => {
        el.addEventListener('change', () => {
            if (start.value && end.value) {
                form.submit();
            }
        });
    });
</script>