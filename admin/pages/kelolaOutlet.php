<?php
ob_start();
require_once '../config.php';
$conn = getConnection();

// Hanya handle delete/tambah/edit outlet dulu
if (isset($_POST['delete'])) {
    $id = intval($_POST['delete']);
    $conn->query("DELETE FROM outlets WHERE id_outlet=$id");
    exit;
}


if (isset($_POST['add'])) {
    $stmt = $conn->prepare(
        "INSERT INTO outlets (nama_outlet, alamat, user_id) VALUES (?, ?, ?)"
    );

    $nama_outlet = $_POST['nama_outlet'];
    $alamat = $_POST['alamat'] ?: null;
    $user_id = intval($_POST['user_id']);

    $stmt->bind_param("ssi", $nama_outlet, $alamat, $user_id);
    $stmt->execute();

    header("Location: dashboard.php?page=kelolaOutlet");
    exit;
}


if (isset($_POST['edit'])) {
    $stmt = $conn->prepare(
        "UPDATE outlets 
         SET nama_outlet = ?, alamat = ?, user_id = ? 
         WHERE id_outlet = ?"
    );

    $id = intval($_POST['id']);
    $nama_outlet = $_POST['nama_outlet'];
    $alamat = $_POST['alamat'] ?: null;
    $user_id = intval($_POST['user_id']);

    $stmt->bind_param("ssii", $nama_outlet, $alamat, $user_id, $id);
    $stmt->execute();

    header("Location: dashboard.php?page=kelolaOutlet");
    exit;
}


// Ambil data outlet + penjaga
$result = $conn->query("SELECT o.id_outlet, o.nama_outlet, o.alamat, o.latitude, o.longitude, u.username 
                        FROM outlets o 
                        LEFT JOIN users u ON o.user_id = u.id 
                        ORDER BY o.created_at DESC");


// Ambil daftar penjaga untuk select
$penjagaResult = $conn->query("SELECT id, username FROM users WHERE role='penjaga' ORDER BY username ASC");
$penjagaList = [];
while ($p = $penjagaResult->fetch_assoc()) {
    $penjagaList[] = $p;
}



// Cari nomor outlet terakhir
$lastNumber = 0;
$lastOutlet = $conn->query("SELECT nama_outlet FROM outlets ORDER BY id_outlet DESC LIMIT 1");
if ($lastOutlet && $lastOutlet->num_rows > 0) {
    $row = $lastOutlet->fetch_assoc();
    // Ambil angka dari string "Outlet X"
    if (preg_match('/\d+$/', $row['nama_outlet'], $matches)) {
        $lastNumber = intval($matches[0]);
    }
}
$nextOutletNumber = $lastNumber + 1;
$defaultNamaOutlet = "Outlet " . $nextOutletNumber;
?>

<div class="card">
    <h2>🏬 Kelola Outlet</h2>
    <button class="action-btn add" onclick="showAddModal()">➕ Tambah Outlet</button>
    <br><br>
    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nama Outlet</th>
                    <th>Alamat</th>
                    <th>Lokasi</th>
                    <th>Status Lokasi</th>
                    <th>Penjaga</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php
                        $alamatDisplay = !empty($row['alamat']) ? htmlspecialchars($row['alamat']) : 'Belum Beroperasi';
                        $lokasiDisplay = (!empty($row['latitude']) && !empty($row['longitude'])) ?
                            $row['latitude'] . ', ' . $row['longitude'] : 'Belum Beroperasi';

                        // Status lokasi
                        if (!empty($row['latitude']) && !empty($row['longitude'])) {
                            $status = 'Optimal';
                            $otherResult = $conn->query("SELECT latitude, longitude FROM outlets WHERE id_outlet != {$row['id_outlet']} AND latitude IS NOT NULL AND longitude IS NOT NULL");
                            while ($other = $otherResult->fetch_assoc()) {
                                $lat1 = floatval($row['latitude']);
                                $lng1 = floatval($row['longitude']);
                                $lat2 = floatval($other['latitude']);
                                $lng2 = floatval($other['longitude']);

                                $R = 6371; // km
                                $dLat = deg2rad($lat2 - $lat1);
                                $dLng = deg2rad($lng2 - $lng1);
                                $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
                                $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                                $distance = $R * $c;

                                if ($distance < 1) { // kurang dari 1 km
                                    $status = 'Tidak Optimal';
                                    break;
                                }
                            }
                        } else {
                            $status = 'Belum Beroperasi';
                        }

                        if ($status === 'Optimal') {
                            $statusDisplay = '<span style="color:green;font-weight:bold;">Optimal</span>';
                        } elseif ($status === 'Tidak Optimal') {
                            $statusDisplay = '<span style="color:red;font-weight:bold;">Tidak Optimal</span>';
                        } else {
                            $statusDisplay = '<span style="color:gray;font-weight:bold;">Belum Beroperasi</span>';
                        }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
                            <td><?= $alamatDisplay ?></td>
                            <td><?= $lokasiDisplay ?></td>
                            <td><?= $statusDisplay ?></td>
                            <td><?= htmlspecialchars($row['username'] ?? '-') ?></td>
                            <td style="display:flex; gap:5px; justify-content:center;">
                                <button class="action-btn edit"
                                    onclick="showEditModal(
                                        <?= $row['id_outlet'] ?>,
                                        '<?= htmlspecialchars($row['nama_outlet']) ?>',
                                        '<?= htmlspecialchars($row['alamat'] ?? '') ?>',
                                        '<?= $row['username'] ?? '' ?>',
                                        '<?= $row['latitude'] ?? '' ?>',
                                        '<?= $row['longitude'] ?? '' ?>'
                                    )">✏️</button>
                                <button class="action-btn delete"
                                    onclick="deleteOutlet(<?= $row['id_outlet'] ?>)">
                                    🗑️
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">Belum ada data outlet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>

        </table>
    </div>
</div>


<!-- Modal Tambah/Edit Outlet -->
<div id="modal" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle">Tambah Outlet</h3>
        <form id="modalForm" method="post">
            <input type="hidden" name="id" id="modalId">
            <div class="form-group">
                <label for="modalNama">Nama Outlet</label>
                <input type="text" name="nama_outlet" id="modalNama" placeholder="Nama Outlet" required>
            </div>
            <div class="form-group">
                <label for="modalAlamat">Alamat</label>
                <input type="text" name="alamat" id="modalAlamat" placeholder="Alamat">
            </div>
            <div class="form-group">
                <label for="modalPenjaga">Penjaga</label>
                <select name="user_id" id="modalPenjaga" required>
                    <option value="">-- Pilih Penjaga --</option>
                    <?php foreach ($penjagaList as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn cancel" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn submit" id="modalSubmit">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Delete -->
<div id="confirmModal" class="modal">
    <div class="modal-content">
        <h3>Hapus Outlet</h3>
        <p id="confirmMessage">Apakah Anda yakin ingin menghapus outlet ini?</p>
        <div class="form-actions">
            <button type="button" class="btn cancel" onclick="closeConfirm()">Batal</button>
            <button type="button" class="btn submit danger" onclick="confirmDelete()">Hapus</button>
        </div>
    </div>
</div>

<!-- Modal Notifikasi -->
<div id="notifyModal" class="modal">
    <div class="modal-content">
        <div id="notifyIcon" class="notify-icon"></div>
        <p id="notifyMessage"></p>
        <button type="button" class="btn submit" onclick="closeNotify()">OK</button>
    </div>
</div>



<script>
    document.addEventListener('DOMContentLoaded', () => {

        let deleteId = null;
        let defaultNamaOutlet = "<?= $defaultNamaOutlet ?>";
        let penjagaList = <?= json_encode($penjagaList) ?>;

        /* =====================
           MODAL TAMBAH
        ===================== */
        window.showAddModal = () => {
            document.getElementById('modalTitle').textContent = 'Tambah Outlet';
            document.getElementById('modalNama').value = defaultNamaOutlet;
            document.getElementById('modalAlamat').value = '';
            document.getElementById('modalId').value = '';
            document.getElementById('modalForm').setAttribute('name', 'add');

            // Set opsi penjaga
            const select = document.getElementById('modalPenjaga');
            select.value = '';
            document.getElementById('modal').style.display = 'flex';
        };

        window.showEditModal = (id, nama, alamat, penjagaId) => {
            document.getElementById('modalTitle').textContent = 'Edit Outlet';
            document.getElementById('modalNama').value = nama;
            document.getElementById('modalAlamat').value = alamat;
            document.getElementById('modalId').value = id;

            const select = document.getElementById('modalPenjaga');
            select.value = penjagaId || '';
            document.getElementById('modalForm').setAttribute('name', 'edit');
            document.getElementById('modal').style.display = 'flex';
        };


        /* =====================
           MODAL EDIT
        ===================== */
        window.showEditModal = (id, nama, alamat, penjaga) => {
            document.getElementById('modalTitle').textContent = 'Edit Outlet';

            let options = '<option value="">-- Pilih Penjaga --</option>';
            penjagaList.forEach(p => {
                options += `<option value="${p.id}" ${p.username === penjaga ? 'selected' : ''}>${p.username}</option>`;
            });

            document.getElementById('modalForm').innerHTML = `
            <input type="hidden" name="edit">
            <input type="hidden" name="id" value="${id}">
            <div class="form-group">
                <label>Nama Outlet</label>
                <input type="text" name="nama_outlet" value="${nama}" required>
            </div>
            <div class="form-group">
                <label>Alamat</label>
                <input type="text" name="alamat" value="${alamat}">
            </div>
            <div class="form-group">
                <label>Penjaga</label>
                <select name="user_id" required>${options}</select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn cancel" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn submit">Simpan</button>
            </div>
        `;
            document.getElementById('modal').style.display = 'flex';
        };

        window.closeModal = () => {
            document.getElementById('modal').style.display = 'none';
        };

        /* =====================
           DELETE OUTLET
        ===================== */
        window.deleteOutlet = (id) => {
            deleteId = id;
            document.getElementById('confirmModal').style.display = 'flex';
        };

        window.closeConfirm = () => {
            deleteId = null;
            document.getElementById('confirmModal').style.display = 'none';
        };

        window.confirmDelete = async () => {
            if (!deleteId) return;

            const formData = new FormData();
            formData.append('delete', deleteId);

            try {
                const res = await fetch('dashboard.php?page=kelolaOutlet', {
                    method: 'POST',
                    body: formData
                });

                showNotify('Outlet berhasil dihapus', true);
                setTimeout(() => location.reload(), 1000);

            } catch {
                showNotify('Gagal menghapus outlet', false);
            }
        };
    });

    /* =====================
       NOTIFIKASI
    ===================== */
    function showNotify(message, success = true) {
        const modal = document.getElementById('notifyModal');
        const icon = document.getElementById('notifyIcon');
        const msg = document.getElementById('notifyMessage');

        icon.innerHTML = success ? '✅' : '❌';
        msg.textContent = message;
        modal.style.display = 'flex';
    }

    function closeNotify() {
        document.getElementById('notifyModal').style.display = 'none';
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