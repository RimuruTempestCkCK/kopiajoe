<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

// Ambil data utama
$sql = "SELECT u.id AS user_id, u.username AS penjaga, o.id_outlet, o.nama_outlet, 
               IFNULL(SUM(t.amount),0) AS total_transaksi, 
               COUNT(t.id) AS jumlah_transaksi
        FROM users u
        LEFT JOIN outlets o ON u.id = o.user_id
        LEFT JOIN transactions t ON o.id_outlet = t.outlet_id
        WHERE u.role = 'penjaga'
        GROUP BY u.id, o.id_outlet
        ORDER BY u.username ASC, o.nama_outlet ASC";

$result = $conn->query($sql);

// Data grafik
$chart_labels = [];
$chart_values = [];

if ($result && $result->num_rows > 0) {
    $result->data_seek(0);
    while ($row = $result->fetch_assoc()) {
        $label = $row['nama_outlet'] . " (" . $row['penjaga'] . ")";
        $chart_labels[] = $label;
        $chart_values[] = $row['total_transaksi'];
    }
    $result->data_seek(0);
}
?>

<div id="report" class="page-content active">

    <div class="card">
        <h2>📄 Laporan Transaksi</h2>
        <p class="desc">Klik salah satu untuk melihat detail.</p>



    </div>

    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Penjaga</th>
                    <th>Outlet</th>
                    <th>Jumlah Transaksi</th>
                    <th>Total Transaksi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['penjaga']) ?></td>
                            <td><?= htmlspecialchars($row['nama_outlet'] ?: 'Outlet belum ditentukan') ?></td>
                            <td><?= $row['jumlah_transaksi'] ?></td>
                            <td>
                                Rp <?= number_format($row['total_transaksi'], 2, ',', '.') ?>
                            </td>
                            <td>
                                <button
                                    class="action-btn edit"
                                    onclick="openDetail(
                                    <?= $row['user_id'] ?>,
                                    <?= $row['id_outlet'] ?? 'null' ?>
                                )">
                                    🔍 Detail
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">
                            Tidak ada data transaksi.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Modal Detail -->
<div id="detailModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:200;overflow:auto;">
    <div style="background:#fff;margin:50px auto;padding:20px;border-radius:12px;max-width:600px;position:relative;">
        <span id="closeModal" style="position:absolute;top:10px;right:15px;font-size:20px;cursor:pointer;">&times;</span>
        <!-- <h3>Detail Transaksi</h3> -->
        <div id="modalContent">Memuat...</div>
    </div>
</div>




<script>
    function openDetail(userId, outletId) {
        if (!outletId) {
            alert('Outlet belum ditentukan');
            return;
        }

        const modal = document.getElementById('detailModal');
        const modalContent = document.getElementById('modalContent');

        modalContent.innerHTML = 'Memuat...';
        modal.style.display = 'block';

        fetch(`pages/report_detail.php?user_id=${userId}&outlet_id=${outletId}`)
            .then(res => res.text())
            .then(data => modalContent.innerHTML = data);
    }
</script>



<script>
    // Modal logic
    const modal = document.getElementById('detailModal');
    const modalContent = document.getElementById('modalContent');
    const closeModal = document.getElementById('closeModal');

    document.querySelectorAll('.report-card').forEach(card => {
        card.addEventListener('click', () => {
            const userId = card.dataset.user;
            const outletId = card.dataset.outlet;

            modalContent.innerHTML = 'Memuat...';
            modal.style.display = 'block';

            // AJAX untuk ambil detail transaksi
            fetch(`pages/report_detail.php?user_id=${userId}&outlet_id=${outletId}`)
                .then(res => res.text())
                .then(data => {
                    modalContent.innerHTML = data;
                });
        });
    });

    closeModal.onclick = () => modal.style.display = 'none';
    window.onclick = e => {
        if (e.target == modal) modal.style.display = 'none';
    }
</script>



<style>
    /* Wrapper */
    .table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    /* Table */
    .admin-table {
        width: 100%;
        min-width: 600px;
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