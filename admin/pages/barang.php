<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}


require_once __DIR__ . '/../../config.php';
$conn = getConnection();



ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);



// HANDLE TAMBAH / EDIT / HAPUS BARANG
$mode = $_POST['mode'] ?? '';

if ($mode === 'add') {
    $nama_barang = $_POST['nama_barang'];
    $qty         = $_POST['qty'] ?? 0;
    $harga_beli  = $_POST['harga_beli'] ?? 0;
    $harga_jual  = $_POST['harga_jual'] ?? 0;

    $stmt = $conn->prepare("INSERT INTO barang (nama_barang, qty, harga_beli, harga_jual) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sidd", $nama_barang, $qty, $harga_beli, $harga_jual);
    $success = $stmt->execute();

    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Barang berhasil ditambahkan' : 'Gagal menambahkan barang'
    ]);
    exit;
}

if ($mode === 'edit') {
    $id_barang   = $_POST['id_barang'];
    $nama_barang = $_POST['nama_barang'];
    $qty         = (int)($_POST['qty'] ?? 0);
    $harga_beli  = (float)($_POST['harga_beli'] ?? 0);
    $harga_jual  = (float)($_POST['harga_jual'] ?? 0);

    $stmt = $conn->prepare("UPDATE barang SET nama_barang = ?, qty = ?, harga_beli = ?, harga_jual = ? WHERE id_barang = ?");
    $stmt->bind_param("siddi", $nama_barang, $qty, $harga_beli, $harga_jual, $id_barang);
    $success = $stmt->execute();

    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Barang berhasil diubah' : 'Gagal mengubah barang: ' . $stmt->error
    ]);
    exit;
}


if ($mode === 'delete') {
    $id_barang = $_POST['id_barang'];
    $stmt = $conn->prepare("DELETE FROM barang WHERE id_barang = ?");
    $stmt->bind_param("i", $id_barang);
    $success = $stmt->execute();

    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Barang berhasil dihapus' : 'Gagal menghapus barang: ' . $stmt->error
    ]);
    exit;
}


// Ambil semua barang
$barang_list = $conn->query("SELECT * FROM barang ORDER BY nama_barang ASC");
?>

<div class="card">
    <h2>📦 Kelola Produk</h2>
    <button class="action-btn add" onclick="showAddModal()">➕ Tambah Produk</button>
    <br><br>
    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th>Stok</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($b = $barang_list->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                        <td><?= $b['qty'] ?></td>
                        <td><?= number_format($b['harga_beli'], 2) ?></td>
                        <td><?= number_format($b['harga_jual'], 2) ?></td>
                        <td>
                            <button class="action-btn edit" onclick="showEditModal(<?= $b['id_barang'] ?>,'<?= htmlspecialchars($b['nama_barang'], ENT_QUOTES) ?>',<?= $b['qty'] ?>,<?= $b['harga_beli'] ?>,<?= $b['harga_jual'] ?>)">✏️</button>
                            <button class="action-btn delete" onclick="deleteBarang(<?= $b['id_barang'] ?>)">🗑️</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah / Edit Barang -->
<div id="modal" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle">Tambah Produk</h3>
        <form id="modalForm" method="post">
            <input type="hidden" name="mode" id="mode" value="add">
            <input type="hidden" name="id_barang" id="id_barang">

            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" name="nama_barang" id="nama_barang" required>
            </div>
            <div class="form-group">
                <label>Stok Awal</label>
                <input type="number" name="qty" id="qty" required>
            </div>
            <div class="form-group">
                <label>Harga Beli</label>
                <input type="number" name="harga_beli" id="harga_beli" step="0.01" required>
            </div>
            <div class="form-group">
                <label>Harga Jual</label>
                <input type="number" name="harga_jual" id="harga_jual" step="0.01" required>
            </div>

            <div class="form-actions">
                <button type="button" class="btn cancel" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn submit">Simpan</button>
            </div>
        </form>
    </div>
</div>


<!-- Premium Notification Modal -->
<div id="notifyModal" class="notify-modal">
    <div class="notify-box">
        <div id="notifyIcon" class="notify-icon"></div>
        <div id="notifyMessage" class="notify-message"></div>
        <button onclick="closeNotify()" class="notify-btn">OK</button>
    </div>
</div>


<!-- Premium Confirm Modal -->
<div id="confirmModal" class="notify-modal">
    <div class="notify-box confirm-box">
        <div class="notify-icon">⚠️</div>

        <div class="notify-message" id="confirmMessage">
            Yakin ingin menghapus produk ini?
        </div>

        <div class="confirm-actions">
            <button class="notify-btn secondary" onclick="closeConfirm()">Batal</button>
            <button class="notify-btn danger" onclick="confirmDelete()">Hapus</button>
        </div>
    </div>
</div>




<script>
    document.addEventListener('DOMContentLoaded', () => {

        /* =========================
           STATE
        ========================== */
        let deleteId = null;

        /* =========================
           MODAL TAMBAH / EDIT
        ========================== */
        window.showAddModal = () => {
            document.getElementById('modalTitle').textContent = 'Tambah Produk';
            document.getElementById('mode').value = 'add';
            document.getElementById('id_barang').value = '';
            document.getElementById('nama_barang').value = '';
            document.getElementById('qty').value = '';
            document.getElementById('harga_beli').value = '';
            document.getElementById('harga_jual').value = '';
            document.getElementById('modal').style.display = 'flex';
        };

        window.showEditModal = (id, nama, qty, beli, jual) => {
            document.getElementById('modalTitle').textContent = 'Edit Produk';
            document.getElementById('mode').value = 'edit';
            document.getElementById('id_barang').value = id;
            document.getElementById('nama_barang').value = nama;
            document.getElementById('qty').value = qty;
            document.getElementById('harga_beli').value = beli;
            document.getElementById('harga_jual').value = jual;
            document.getElementById('modal').style.display = 'flex';
        };

        window.closeModal = () => {
            document.getElementById('modal').style.display = 'none';
        };

        /* =========================
           SUBMIT FORM
        ========================== */
        const form = document.getElementById('modalForm');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                const formData = new FormData(form);

                try {
                    const res = await fetch('pages/barang.php', {
                        method: 'POST',
                        body: formData
                    });

                    const text = await res.text();
                    const data = JSON.parse(text);

                    showNotify(data.message, data.success);

                    if (data.success) {
                        setTimeout(() => location.reload(), 1000);
                    }

                } catch (err) {
                    console.error(err);
                    showNotify('Kesalahan jaringan atau server', false);
                }
            });
        }

        /* =========================
           DELETE BARANG (PREMIUM)
        ========================== */
        window.deleteBarang = (id) => {
            deleteId = id;
            document.getElementById('confirmMessage').textContent =
                'Yakin ingin menghapus produk ini?';
            document.getElementById('confirmModal').style.display = 'flex';
        };

        window.closeConfirm = () => {
            document.getElementById('confirmModal').style.display = 'none';
            deleteId = null;
        };

        window.confirmDelete = async () => {
            if (!deleteId) return;

            const formData = new FormData();
            formData.append('mode', 'delete');
            formData.append('id_barang', deleteId);

            try {
                const res = await fetch('pages/barang.php', {
                    method: 'POST',
                    body: formData
                });

                const text = await res.text();
                const data = JSON.parse(text);

                closeConfirm();
                showNotify(data.message, data.success);

                if (data.success) {
                    setTimeout(() => location.reload(), 1000);
                }

            } catch (err) {
                console.error(err);
                showNotify('Kesalahan jaringan', false);
            }
        };

    });

    /* =========================
       NOTIFY MODAL
    ========================= */
    function showNotify(message, success = true) {
        const modal = document.getElementById('notifyModal');
        const icon = document.getElementById('notifyIcon');
        const msg = document.getElementById('notifyMessage');

        icon.className = 'notify-icon ' + (success ? 'success' : 'error');
        icon.innerHTML = success ? '✅' : '❌';
        msg.textContent = message;

        modal.style.display = 'flex';
    }

    function closeNotify() {
        document.getElementById('notifyModal').style.display = 'none';
    }
</script>





<style>
    /* ===== CONFIRM MODAL FIX ===== */
    .confirm-box {
        text-align: center;
    }

    .confirm-actions {
        display: flex;
        justify-content: center;
        gap: 12px;
        margin-top: 18px;
    }

    .notify-btn.secondary {
        background: #e5e7eb;
        color: #374151;
    }

    .notify-btn.secondary:hover {
        background: #d1d5db;
    }





    .notify-modal {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .4);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .notify-box {
        background: #fff;
        padding: 25px;
        border-radius: 16px;
        width: 320px;
        text-align: center;
        animation: scaleIn .2s ease;
    }

    .notify-icon {
        font-size: 42px;
        margin-bottom: 10px;
    }

    .notify-icon.success {
        color: #22c55e
    }

    .notify-icon.error {
        color: #ef4444
    }

    .notify-message {
        font-size: 15px;
        margin-bottom: 18px;
    }

    .notify-btn {
        background: linear-gradient(90deg, #4d6cfb, #7337ff);
        color: #fff;
        border: none;
        padding: 10px 25px;
        border-radius: 10px;
        cursor: pointer;
    }

    @keyframes scaleIn {
        from {
            transform: scale(.9);
            opacity: 0
        }

        to {
            transform: scale(1);
            opacity: 1
        }
    }

    .notify-btn.danger {
        background: #e74c3c;
        color: #fff;
    }

    .notify-btn.danger:hover {
        background: #c0392b;
    }





   /* Wrapper */
    .table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    /* Table */
    .admin-table {
        width: 100%;
        min-width: 550px;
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









    .outlet-card {
        margin-bottom: 20px;
        padding: 15px;
    }




    /* Card Beranda tetap di posisi */
    .card {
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
</style>