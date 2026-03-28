<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    exit('Akses ditolak');
}

require_once __DIR__ . '/../../config.php';
$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_outlet = (int)$_POST['outlet'];
    $id_barang = (int)$_POST['nama_barang'];
    $qty       = (int)$_POST['qty'];
    $default_min_qty = 20; // min qty default

    // Cek stok di barang (gudang)
    $cekBarang = $conn->prepare("SELECT qty FROM barang WHERE id_barang=?");
    $cekBarang->bind_param("i", $id_barang);
    $cekBarang->execute();
    $resBarang = $cekBarang->get_result();

    if ($resBarang->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Barang tidak ditemukan di gudang']);
        exit;
    }

    $rowBarang = $resBarang->fetch_assoc();
    if ($rowBarang['qty'] < $qty) {
        echo json_encode(['success' => false, 'message' => 'Stok di gudang tidak cukup']);
        exit;
    }

    // Kurangi stok di barang
    $newQtyBarang = $rowBarang['qty'] - $qty;
    $updBarang = $conn->prepare("UPDATE barang SET qty=? WHERE id_barang=?");
    $updBarang->bind_param("ii", $newQtyBarang, $id_barang);
    $updBarang->execute();

    // Cek apakah stok di outlet sudah ada
    $cek = $conn->prepare("SELECT id_stok, qty FROM stok WHERE id_outlet=? AND id_barang=?");
    $cek->bind_param("ii", $id_outlet, $id_barang);
    $cek->execute();
    $res = $cek->get_result();

    if ($res->num_rows > 0) {
        // Update qty di outlet
        $row = $res->fetch_assoc();
        $newQty = $row['qty'] + $qty;

        $upd = $conn->prepare("UPDATE stok SET qty=? WHERE id_stok=?");
        $upd->bind_param("ii", $newQty, $row['id_stok']);
        $success = $upd->execute();
    } else {
        // Insert baru dengan min_qty default
        $ins = $conn->prepare(
            "INSERT INTO stok (id_outlet, id_barang, qty, min_qty) VALUES (?, ?, ?, ?)"
        );
        $ins->bind_param("iiii", $id_outlet, $id_barang, $qty, $default_min_qty);
        $success = $ins->execute();
    }

    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Stok berhasil disimpan' : 'Gagal menyimpan stok',
        'outlet_id' => $id_outlet,
        'barang_id' => $id_barang,
        'qty' => $qty
    ]);
    exit;
}



/* =========================
   DATA
========================= */
$outlets = $conn->query("
    SELECT o.id_outlet, o.nama_outlet, u.username AS penjaga
    FROM outlets o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.nama_outlet
");

$barang = $conn->query("SELECT id_barang, nama_barang FROM barang ORDER BY nama_barang");
?>

<div class="card">
    <h2>📦 Kelola Stok per Outlet</h2>
</div>

<div class="card">
    <input type="text"
        id="searchOutlet"
        placeholder="🔍 Cari outlet atau penjaga..."
        onkeyup="filterOutlet()"
        class="search-input">
</div>


<?php while ($outlet = $outlets->fetch_assoc()): ?>
    <div class="card outlet-card"
        data-outlet-id="<?= $outlet['id_outlet'] ?>"
        data-outlet="<?= strtolower($outlet['nama_outlet']) ?> <?= strtolower($outlet['penjaga'] ?? '') ?>">
        <h3>
            <?= htmlspecialchars($outlet['nama_outlet']) ?>
            (Penjaga: <?= htmlspecialchars($outlet['penjaga'] ?? 'Belum ada') ?>)
        </h3>

        <button class="action-btn add"
            onclick="showAddModal(<?= $outlet['id_outlet'] ?>)">
            ➕ Tambah Stok
        </button>

        <?php
        $stok = $conn->query("
            SELECT b.id_barang, b.nama_barang, s.qty
            FROM stok s
            JOIN barang b ON b.id_barang = s.id_barang
            WHERE s.id_outlet = {$outlet['id_outlet']}
            ORDER BY b.nama_barang
        ");
        ?>

        <?php if ($stok->num_rows > 0): ?>
            <table class="table" id="stok-table-<?= $outlet['id_outlet'] ?>">
                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th>Qty</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($s = $stok->fetch_assoc()): ?>
                        <tr data-barang="<?= $s['id_barang'] ?>">
                            <td><?= htmlspecialchars($s['nama_barang']) ?></td>
                            <td class="qty"><?= $s['qty'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada stok.</p>
        <?php endif; ?>
    </div>
<?php endwhile; ?>

<!-- ================= MODAL ================= -->
<div class="modal" id="modal">
    <div class="modal-content">
        <h3 id="modalTitle">Tambah Stok</h3>

        <form id="modalForm">
            <input type="hidden" name="outlet" id="modalOutlet">

            <div class="form-group">
                <label>Barang</label>
                <select name="nama_barang" id="modalNama" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php while ($b = $barang->fetch_assoc()): ?>
                        <option value="<?= $b['id_barang'] ?>">
                            <?= htmlspecialchars($b['nama_barang']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Qty</label>
                <input type="number" name="qty" id="modalQty" min="1" required>
            </div>

            <div class="form-actions">
                <button type="button" class="btn cancel" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn submit">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
    document.addEventListener('DOMContentLoaded', () => {

        window.showAddModal = (outletId) => {
            document.getElementById('modalOutlet').value = outletId;
            document.getElementById('modalNama').value = '';
            document.getElementById('modalQty').value = '';
            document.getElementById('modal').style.display = 'flex';
        };

        window.closeModal = () => {
            document.getElementById('modal').style.display = 'none';
        };

        document.getElementById('modalForm').addEventListener('submit', async e => {
            e.preventDefault();

            const formData = new FormData(e.target);
            const outletId = document.getElementById('modalOutlet').value;

            const res = await fetch('pages/addStock.php', {
                method: 'POST',
                body: formData
            });

            const data = await res.json();

            if (!data.success) {
                alert(data.message);
                return;
            }

            // cari tabel outlet
            const table = document.querySelector(`#stok-table-${outletId} tbody`);

            if (table) {
                let found = false;

                table.querySelectorAll('tr').forEach(row => {
                    if (row.dataset.barang == data.barang_id) {
                        row.querySelector('.qty').innerText =
                            parseInt(row.querySelector('.qty').innerText) + data.qty;
                        found = true;
                    }
                });

                if (!found) {
                    const tr = document.createElement('tr');
                    tr.dataset.barang = data.barang_id;
                    tr.innerHTML = `
                        <td>${document.querySelector('#modalNama option:checked').text}</td>
                        <td class="qty">${data.qty}</td>
                    `;
                    table.appendChild(tr);
                }
            }

            closeModal();
        });


    });


    function filterOutlet() {
        const keyword = document.getElementById('searchOutlet').value.toLowerCase();
        const cards = document.querySelectorAll('.outlet-card');

        cards.forEach(card => {
            const data = card.getAttribute('data-outlet');
            card.style.display = data.includes(keyword) ? '' : 'none';
        });
    }




    document.querySelectorAll('.outlet-card h3').forEach(h => {
        h.style.cursor = 'pointer';
        h.onclick = () => {
            const table = h.parentElement.querySelector('.table');
            if (table) table.classList.toggle('hide');
        };
    });
</script>




<style>
    .hide {
        display: none;
    }





    .search-input {
        width: 100%;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid #ddd;
        font-size: 14px;
        outline: none;
    }

    .search-input:focus {
        border-color: #4d6cfb;
    }

    .outlet-card {
        margin-bottom: 20px;
        padding: 15px;
    }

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
    }

    .form-group {
        margin-bottom: 15px;
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        margin-bottom: 5px;
        font-size: 14px;
    }

    .form-group input,
    .form-group select {
        padding: 8px 10px;
        font-size: 14px;
        border: 1px solid #ccc;
        border-radius: 6px;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .btn {
        padding: 7px 14px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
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