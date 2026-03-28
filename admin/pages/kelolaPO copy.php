<?php
ob_start();
require_once '../config.php';
$conn = getConnection();

// Handle delete (POST)
if (isset($_POST['delete'])) {
    $id = intval($_POST['id']);

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'penjaga'");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: dashboard.php?page=kelolaPO&notif=deleted");
    exit;
}


// Handle add
if (isset($_POST['add'])) {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    $conn->query("INSERT INTO users (nama, username, password, role)
                  VALUES ('$nama','$username','$password','penjaga')");

    header("Location: dashboard.php?page=kelolaPO&notif=added");
    exit;
}

// Handle edit
if (isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    $conn->query("UPDATE users
                  SET nama='$nama', username='$username', password='$password'
                  WHERE id=$id AND role='penjaga'");

    header("Location: dashboard.php?page=kelolaPO&notif=updated");
    exit;
}


// Ambil data
$result = $conn->query("SELECT id, nama, username, password FROM users WHERE role='penjaga' ORDER BY created_at DESC");
?>

<div class="card">
    <h2>👥 Kelola Penjaga Outlet</h2>
    <button class="action-btn add" onclick="showAddModal()">➕ Tambah</button>

    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['password']) ?></td>
                            <td style="display:flex; gap:5px; justify-content:center;">
                                <button type="button" class="action-btn edit"
                                    onclick="showEditModal(
                                        <?= $row['id'] ?>,
                                        '<?= htmlspecialchars($row['nama'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($row['username'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($row['password'], ENT_QUOTES) ?>'
                                    )">✏️</button>
                                <button type="button" class="action-btn delete"
                                    onclick="deletePenjaga(<?= $row['id'] ?>)">🗑️</button>

                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center;">Belum ada data.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Tambah/Edit -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Tambah Penjaga</h3>
            <form id="modalForm" method="post">
                <input type="hidden" name="id" id="modalId">
                <div class="form-group">
                    <label for="modalNama">Nama Lengkap</label>
                    <input type="text" name="nama" id="modalNama" placeholder="Nama Lengkap" required>
                </div>
                <div class="form-group">
                    <label for="modalUsername">Username</label>
                    <input type="text" name="username" id="modalUsername" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <label for="modalPassword">Password</label>
                    <input type="text" name="password" id="modalPassword" placeholder="Password" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn cancel" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn submit" id="modalSubmit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Premium Confirm Modal -->
<div id="confirmModal" class="notify-modal">
    <div class="notify-box confirm-box">
        <div class="notify-icon">⚠️</div>

        <div class="notify-message" id="confirmMessage">
            Yakin ingin menghapus data ini?
        </div>

        <div class="confirm-actions">
            <button class="notify-btn secondary" onclick="closeConfirm()">Batal</button>
            <button class="notify-btn danger" onclick="confirmDelete()">Hapus</button>
        </div>
    </div>
</div>

<!-- ===== MODAL NOTIFIKASI ===== -->
<div id="notifyModal" class="notify-modal">
    <div class="notify-box">
        <div id="notifyIcon" class="notify-icon"></div>
        <div id="notifyMessage" class="notify-message"></div>
        <button onclick="closeNotify()" class="notify-btn">OK</button>
    </div>
</div>



<form id="deleteForm" method="post" style="display:none;">
    <input type="hidden" name="delete" value="1">
    <input type="hidden" name="id" id="deleteId">
</form>






<script>
    document.addEventListener('DOMContentLoaded', () => {
        const params = new URLSearchParams(window.location.search);
        const notif = params.get('notif');

        if (!notif) return;

        let message = '';
        let title = 'Informasi';

        switch (notif) {
            case 'added':
                title = 'Berhasil';
                message = 'Penjaga berhasil ditambahkan';
                break;
            case 'updated':
                title = 'Berhasil';
                message = 'Data penjaga berhasil diperbarui';
                break;
            case 'deleted':
                title = 'Berhasil';
                message = 'Penjaga berhasil dihapus';
                break;
        }

        if (message) showNotify(message, title);

        // bersihkan URL biar gak muncul ulang
        window.history.replaceState({}, document.title,
            window.location.pathname + '?page=kelolaPO');
    });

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



    let deleteId = null;

    function deletePenjaga(id) {
        deleteId = id;
        document.getElementById('confirmMessage').textContent =
            'Yakin ingin menghapus penjaga ini?';
        document.getElementById('confirmModal').style.display = 'flex';
    }

    function closeConfirm() {
        document.getElementById('confirmModal').style.display = 'none';
        deleteId = null;
    }

    function confirmDelete() {
        if (!deleteId) return;

        document.getElementById('deleteId').value = deleteId;
        document.getElementById('deleteForm').submit();
    }







    function showAddModal() {
        document.getElementById('modalTitle').textContent = 'Tambah Penjaga';
        document.getElementById('modalForm').action = '';
        const hiddenInputs = document.querySelectorAll('#modalForm input[type=hidden]:not(#modalId)');
        hiddenInputs.forEach(i => i.remove());
        document.getElementById('modalForm').innerHTML += '<input type="hidden" name="add">';
        document.getElementById('modalNama').value = '';
        document.getElementById('modalUsername').value = '';
        document.getElementById('modalPassword').value = '';
        document.getElementById('modalId').value = '';
        document.getElementById('modal').style.display = 'flex';
    }

    function showEditModal(id, nama, username, password) {
        document.getElementById('modalTitle').textContent = 'Edit Penjaga';
        document.getElementById('modalForm').action = '';
        const hiddenInputs = document.querySelectorAll('#modalForm input[type=hidden]:not(#modalId)');
        hiddenInputs.forEach(i => i.remove());
        document.getElementById('modalForm').innerHTML += '<input type="hidden" name="edit">';
        document.getElementById('modalNama').value = nama;
        document.getElementById('modalUsername').value = username;
        document.getElementById('modalPassword').value = password;
        document.getElementById('modalId').value = id;
        document.getElementById('modal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('modal').style.display = 'none';
        const hiddenInputs = document.querySelectorAll('#modalForm input[type=hidden]:not(#modalId)');
        hiddenInputs.forEach(i => i.remove());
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
</style>

















<style>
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
        color: #22c55e;
    }

    .notify-icon.error {
        color: #ef4444;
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

    .notify-btn.danger {
        background: #e74c3c;
    }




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




/* 
    .table-wrapper {
        overflow-x: auto;
        max-width: 100%;
    } */

    /* Modal & table styling seperti sebelumnya */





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

    /* .table {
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
    } */

    /* .table button,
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
    } */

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