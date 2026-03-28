<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    echo "<p>Akses ditolak</p>";
    exit;
}

require_once __DIR__ . '/../../config.php';
$conn = getConnection();

/* =========================
   HANDLE VERIFIKASI
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = intval($_POST['id_pengantaran'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $catatan = $_POST['catatan'] ?? null;

    if ($id > 0 && $aksi === 'setujui') {
        $stmt = $conn->prepare("
            UPDATE pengantaran_stok
            SET status='dikirim', tanggal_kirim=NOW()
            WHERE id_pengantaran=?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    if ($id > 0 && $aksi === 'tolak') {
        $stmt = $conn->prepare("
            UPDATE pengantaran_stok
            SET status='ditolak', catatan_admin=?
            WHERE id_pengantaran=?
        ");
        $stmt->bind_param("si", $catatan, $id);
        $stmt->execute();
    }

    header("Location: dashboard.php?page=verifikasi_stok");
    exit;
}

/* =========================
   DATA PERMINTAAN
========================= */
$data = $conn->query("
    SELECT 
        p.id_pengantaran,
        p.jumlah_kirim,
        p.status,
        p.created_at AS tanggal_minta,
        o.nama_outlet,
        b.nama_barang
    FROM pengantaran_stok p
    JOIN outlets o ON p.id_outlet = o.id_outlet
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE p.status = 'menunggu'
    ORDER BY p.created_at ASC

");

/* =========================
   DATA RIWAYAT
========================= */
$riwayat = $conn->query("
    SELECT 
        p.id_pengantaran,
        p.jumlah_kirim,
        p.status,
        p.catatan_admin,
        p.created_at AS tanggal_minta,
        p.tanggal_kirim,
        p.tanggal_terima,
        o.nama_outlet,
        b.nama_barang
    FROM pengantaran_stok p
    JOIN outlets o ON p.id_outlet = o.id_outlet
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE p.status <> 'menunggu'
    ORDER BY p.created_at DESC
");

?>

<div class="card">
    <h2>📦 Verifikasi Permintaan Stok</h2>

    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Outlet</th>
                    <th>Barang</th>
                    <th>Jumlah Diminta</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>

                <?php if ($data->num_rows === 0): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:#777;">
                            Tidak ada permintaan stok
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while ($r = $data->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['nama_outlet']) ?></td>
                        <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                        <td><?= $r['jumlah_kirim'] ?></td>
                        <td><?= date('d-m-Y H:i', strtotime($r['tanggal_minta'])) ?></td>
                        <td>

                            <!-- SETUJUI -->
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id_pengantaran" value="<?= $r['id_pengantaran'] ?>">
                                <input type="hidden" name="aksi" value="setujui">
                                <button class="action-btn edit">✅ Setujui</button>
                            </form>

                            <!-- TOLAK -->
                            <button class="action-btn delete" onclick="openTolakModal(<?= $r['id_pengantaran'] ?>)">
                                ❌ Tolak
                            </button>

                        </td>
                    </tr>
                <?php endwhile; ?>

            </tbody>
        </table>
    </div>

    <h2>📑 Riwayat Permintaan Stok</h2>

    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Outlet</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Tanggal Minta</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>

                <?php if ($riwayat->num_rows === 0): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#777;">
                            Belum ada riwayat
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while ($r = $riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['nama_outlet']) ?></td>
                        <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                        <td><?= $r['jumlah_kirim'] ?></td>
                        <td>
                            <?php
                            if ($r['status'] === 'dikirim')
                                echo '<span class="badge info">📦 Dikirim</span>';
                            elseif ($r['status'] === 'diterima')
                                echo '<span class="badge success">✅ Diterima</span>';
                            elseif ($r['status'] === 'ditolak')
                                echo '<span class="badge danger">❌ Ditolak</span>';
                            ?>
                        </td>
                        <td><?= date('d-m-Y H:i', strtotime($r['tanggal_minta'])) ?></td>
                        <td>
                            <?= $r['catatan_admin'] ? htmlspecialchars($r['catatan_admin']) : '-' ?>
                        </td>
                    </tr>
                <?php endwhile; ?>

            </tbody>
        </table>
    </div>
</div>

<div class="card">

</div>


<!-- MODAL TOLAK -->
<div id="tolakModal" class="modal">
    <div class="modal-content">
        <h3>Tolak Permintaan</h3>

        <form method="post">
            <input type="hidden" name="id_pengantaran" id="tolakId">
            <input type="hidden" name="aksi" value="tolak">

            <div class="form-group">
                <label>Catatan Admin</label>
                <textarea name="catatan" required></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn cancel" onclick="closeTolak()">Batal</button>
                <button type="submit" class="btn danger">Tolak</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTolakModal(id) {
        document.getElementById('tolakId').value = id;
        document.getElementById('tolakModal').style.display = 'flex';
    }

    function closeTolak() {
        document.getElementById('tolakModal').style.display = 'none';
    }
</script>




<style>
    .badge {
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        color: #fff;
    }

    .badge.success {
        background: #28a745;
    }

    .badge.info {
        background: #007bff;
    }

    .badge.danger {
        background: #dc3545;
    }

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



    /* SELECT (Dropdown) */
    .form-group select {
        padding: 9px 40px 9px 12px;
        font-size: 14px;
        border: 1px solid #ccc;
        border-radius: 6px;
        background-color: #fff;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
        transition: 0.2s;
    }

    /* Panah dropdown custom */
    .form-group {
        position: relative;
    }

    .form-group select {
        background-image: url("data:image/svg+xml,%3Csvg fill='%23667eea' height='24' viewBox='0 0 24 24' width='24' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 18px;
    }

    /* Fokus */
    .form-group select:focus {
        border-color: #667eea;
        outline: none;
        box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
    }

    /* Disabled */
    .form-group select:disabled {
        background-color: #f2f2f2;
        cursor: not-allowed;
    }















    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        justify-content: center;
        align-items: center;
        z-index: 1000;
    }

    .modal-content {
        background: #fff;
        padding: 25px 30px;
        border-radius: 10px;
        min-width: 320px;
        max-width: 400px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-content h3 {
        margin-top: 0;
        margin-bottom: 15px;
        font-size: 20px;
        color: #667eea;
    }

    .form-group {
        margin-bottom: 15px;
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        margin-bottom: 5px;
        font-size: 14px;
        color: #333;
    }

    .form-group input {
        padding: 8px 10px;
        font-size: 14px;
        border: 1px solid #ccc;
        border-radius: 6px;
        transition: 0.2s;
    }

    .form-group input:focus {
        border-color: #667eea;
        outline: none;
        box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .btn {
        padding: 7px 14px;
        font-size: 14px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: 0.2s;
    }

    .btn.submit {
        background-color: #667eea;
        color: #fff;
    }

    .btn.cancel {
        background-color: #ccc;
        color: #333;
    }

    .btn:hover {
        opacity: 0.85;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        font-family: Arial, sans-serif;
    }

    .table th,
    .table td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }

    .table th {
        background-color: #667eea;
        color: white;
    }

    .table tr:nth-child(even) {
        background-color: #f2f2f2;
    }

    .table tr:hover {
        background-color: #ddd;
    }

    .table button,
    .table a {
        margin-right: 5px;
        padding: 4px 8px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
    }

    .table button {
        background-color: #667eea;
        color: white;
    }

    .table a {
        background-color: #d9534f;
        color: white;
    }

    .table button:hover {
        opacity: 0.8;
    }

    .table a:hover {
        opacity: 0.8;
    }

    /* tombol aksi kecil dan rapih */
    .action-btn {
        padding: 4px 6px;
        font-size: 14px;
        border-radius: 4px;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .action-btn.edit {
        background-color: #667eea;
        color: white;
    }

    .action-btn.delete {
        background-color: #d9534f;
        color: white;
        text-decoration: none;
    }

    .action-btn.add {
        background-color: #28a745;
        color: white;
    }

    .action-btn:hover {
        opacity: 0.8;
    }





    /* Card Beranda tetap di posisi */
    .card {
        position: sticky;
        top: 100px;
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