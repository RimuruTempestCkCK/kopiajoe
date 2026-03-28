<?php
// Mulai output buffering (opsional, tapi aman untuk redirect)
ob_start();

// ===== SESSION =====
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'penjaga') {
    die("<div class='card'><p>Akses ditolak. Silakan login terlebih dahulu.</p></div>");
}

// Ambil data user
$user_id = intval($_SESSION['user_id']); // gunakan user_id sesuai session
$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? '';

try {
    $conn = getConnection();
} catch (Exception $e) {
    die("<div class='card'><p>Koneksi database gagal: " . htmlspecialchars($e->getMessage()) . "</p></div>");
}

// ===== AMBIL OUTLET =====
$outlet_ids = [];
$outlet_names = [];
$stmt = $conn->prepare("SELECT id_outlet, nama_outlet FROM outlets WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($o = $res->fetch_assoc()) {
    $outlet_ids[] = (int)$o['id_outlet'];
    $outlet_names[(int)$o['id_outlet']] = $o['nama_outlet'];
}
$stmt->close();

if (empty($outlet_ids)) {
    die("<div class='card'><p>Belum ada outlet yang terdaftar.</p></div>");
}

$my_outlet_id = $outlet_ids[0];
$my_outlet_name = $outlet_names[$my_outlet_id];

// ===== AMBIL STOK DENGAN NAMA DAN HARGA =====
$stok_items = [];
$stmt = $conn->prepare("
    SELECT s.id_stok, s.id_outlet, s.qty, b.nama_barang, b.harga_jual 
    FROM stok s
    JOIN barang b ON s.id_barang = b.id_barang
    WHERE s.id_outlet = ?
");
$stmt->bind_param("i", $my_outlet_id);
$stmt->execute();
$res = $stmt->get_result();
while ($s = $res->fetch_assoc()) {
    $stok_items[(int)$s['id_stok']] = $s;
}
$stmt->close();


// ===== PROSES FORM TAMBAH / HAPUS TRANSAKSI =====
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $stok_id = intval($_POST['stok_id'] ?? 0);
        $quantity = intval($_POST['quantity'] ?? 0);

        if ($stok_id <= 0 || $quantity <= 0) {
            $message = "Data tidak valid";
        } else {
            $stmt = $conn->prepare("
                SELECT s.id_stok, s.qty, b.nama_barang, b.harga_jual
                FROM stok s
                JOIN barang b ON s.id_barang = b.id_barang
                WHERE s.id_stok = ? AND s.id_outlet = ?
            ");
            $stmt->bind_param("ii", $stok_id, $my_outlet_id);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows === 0) {
                $message = "Barang tidak ditemukan";
            } else {
                $stok = $res->fetch_assoc();
                if ($quantity > $stok['qty']) {
                    $message = "Jumlah melebihi stok tersedia";
                } else {
                    $item_name = $stok['nama_barang'];
                    $amount = floatval($stok['harga_jual']) * $quantity;

                    $conn->begin_transaction();
                    try {
                        $stmt = $conn->prepare("INSERT INTO transactions (outlet_id, item_name, quantity, amount) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("isid", $my_outlet_id, $item_name, $quantity, $amount);
                        $stmt->execute();
                        $stmt->close();

                        $stmt = $conn->prepare("UPDATE stok SET qty = qty - ? WHERE id_stok = ?");
                        $stmt->bind_param("ii", $quantity, $stok_id);
                        $stmt->execute();
                        $stmt->close();

                        $conn->commit();

                        // **Redirect SEBELUM output**
                        header("Location: /kopiajoe/penjagaOutlet/dashboard.php?page=transactions");
                        exit;
                    } catch (Exception $e) {
                        $conn->rollback();
                        $message = "Gagal menambahkan transaksi: " . $e->getMessage();
                    }
                }
            }
            $stmt->close();
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("SELECT outlet_id, item_name, quantity FROM transactions WHERE id = ? AND outlet_id = ?");
            $stmt->bind_param("ii", $id, $my_outlet_id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows > 0) {
                $trans = $res->fetch_assoc();
                $conn->begin_transaction();
                try {
            $stmt = $conn->prepare("
                SELECT s.id_stok
                FROM stok s
                JOIN barang b ON s.id_barang = b.id_barang
                WHERE b.nama_barang = ? AND s.id_outlet = ?
            ");
                    $stmt->bind_param("si", $trans['item_name'], $trans['outlet_id']);
                    $stmt->execute();
                    $res2 = $stmt->get_result();
                    if ($res2->num_rows > 0) {
                        $stok = $res2->fetch_assoc();
                        $stmt->close();

                        $stmt = $conn->prepare("UPDATE stok SET qty = qty + ? WHERE id_stok = ?");
                        $stmt->bind_param("ii", $trans['quantity'], $stok['id_stok']);
                        $stmt->execute();
                        $stmt->close();
                    } else {
                        $stmt->close();
                    }

                    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();

                    // **Redirect SEBELUM output**
                    header("Location: /kopiajoe/penjagaOutlet/dashboard.php?page=transactions");
                    exit;
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Gagal menghapus transaksi: " . $e->getMessage();
                }
            } else {
                $stmt->close();
                $message = "Transaksi tidak ditemukan";
            }
        }
    }
}

// ===== AMBIL TRANSAKSI TERBARU =====
$ids_str = implode(',', array_map('intval', $outlet_ids));
$trans_res = $conn->query("SELECT * FROM transactions WHERE outlet_id IN ($ids_str) ORDER BY created_at DESC");

// ===== INCLUDE HEADER (SESUDAH semua redirect) =====
include __DIR__ . '/../../layout/header.php';




// ===== AMBIL TRANSAKSI HARI INI =====
$ids_str = implode(',', array_map('intval', $outlet_ids));
$trans_res = $conn->query("
    SELECT * FROM transactions 
    WHERE outlet_id IN ($ids_str) 
      AND DATE(created_at) = CURDATE()
    ORDER BY created_at DESC
");

?>




<!-- ===== BODY ===== -->
<div class="page-content active">
    <div class="card">
        <h2>💰 Daftar Transaksi - <?= htmlspecialchars($my_outlet_name) ?></h2>
        <?php if ($message): ?>
            <p style="color:red; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <button class="btn add-btn" onclick="document.getElementById('modal').style.display='flex'">➕ Tambah Transaksi</button>


        <?php if ($trans_res && $trans_res->num_rows > 0): ?>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Outlet</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Biaya (Rp)</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1;
                        $totalAmount = 0; ?>
                        <?php while ($t = $trans_res->fetch_assoc()): ?>
                            <?php $totalAmount += $t['amount']; ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($outlet_names[$t['outlet_id']] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($t['item_name']) ?></td>
                                <td><?= htmlspecialchars($t['quantity']) ?></td>
                                <td>Rp <?= number_format($t['amount'], 0, ',', '.') ?></td>
                                <td><?= date('d M Y H:i', strtotime($t['created_at'])) ?></td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= intval($t['id']) ?>">
                                        <button type="submit" class="btn delete-btn" onclick="return confirm('Yakin ingin menghapus transaksi ini?')">🗑️ Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" style="text-align:right;">Total:</th>
                            <th>Rp <?= number_format($totalAmount, 0, ',', '.') ?></th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div class="card">
                <p>Belum ada transaksi untuk outlet Anda.</p>
            </div>
        <?php endif; ?>


    </div>


</div>

<!-- ===== MODAL ===== -->
<div id="modal" class="modal">
    <div class="modal-content">
        <h3>Tambah Transaksi - <?= htmlspecialchars($my_outlet_name) ?></h3>
        <form method="post" onsubmit="return validateQty();">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Nama Barang</label>
                <select name="stok_id" id="stok_id" onchange="updateAmount()" required>
                    <option value="">-- Pilih Produk --</option>
                    <?php foreach ($stok_items as $id => $item): ?>
                        <option value="<?= $id ?>"
                            data-price="<?= htmlspecialchars($item['harga_jual']) ?>"
                            data-qty="<?= htmlspecialchars($item['qty']) ?>">
                            <?= htmlspecialchars($item['nama_barang']) ?>
                            - Rp <?= number_format($item['harga_jual'], 0, ',', '.') ?>
                            (Stok: <?= htmlspecialchars($item['qty']) ?>)
                        </option>

                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Jumlah Barang</label>
                <input type="number" name="quantity" id="quantity" min="1" onchange="updateAmount()" required>
            </div>
            <div class="form-group">
                <label>Biaya (Rp)</label>
                <input type="text" id="amount" readonly>
            </div>
            <div class="form-actions">
                <button type="button" class="btn cancel" onclick="document.getElementById('modal').style.display='none'">Batal</button>
                <button type="submit" class="btn submit">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function updateAmount() {
        const select = document.getElementById('stok_id');
        const qtyInput = document.getElementById('quantity');
        const amountInput = document.getElementById('amount');

        const selectedOption = select.selectedOptions[0];
        if (!selectedOption || !selectedOption.value) {
            amountInput.value = '';
            return;
        }
        const price = parseFloat(selectedOption.dataset.price) || 0;
        const stokQty = parseInt(selectedOption.dataset.qty) || 0;
        let qty = parseInt(qtyInput.value) || 0;

        if (qty > stokQty) {
            qty = stokQty;
            qtyInput.value = stokQty;
            alert('Jumlah melebihi stok tersedia! Diubah menjadi: ' + stokQty);
        }
        amountInput.value = 'Rp ' + (qty * price).toLocaleString('id-ID');
    }

    function validateQty() {
        const qty = parseInt(document.getElementById('quantity').value);
        const select = document.getElementById('stok_id');
        const stokQty = parseInt(select.selectedOptions[0].dataset.qty);
        if (qty > stokQty) {
            alert('Jumlah melebihi stok tersedia!');
            return false;
        }
        return true;
    }

    // Close modal when clicking outside
    document.getElementById('modal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.style.display = 'none';
        }
    });
</script>

<?php
$conn->close();
ob_end_flush(); // Kirim semua output ke browser
?>












<style>
/* ===== CARD ===== */
.card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 20px;
}

.card h2 {
    margin: 0 0 15px 0;
}

/* ===== BUTTON ===== */
.btn {
    padding: 8px 14px;
    margin: 2px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    font-size: 14px;
    transition: opacity 0.2s;
}

.btn:hover {
    opacity: 0.8;
}

.add-btn {
    background-color: #28a745;
    color: white;
}

.delete-btn {
    background-color: #d9534f;
    color: white;
}

.btn.submit {
    background-color: #667eea;
    color: white;
}

.btn.cancel {
    background-color: #ccc;
    color: #333;
}

/* ===== TABLE WRAPPER (BARU) ===== */
.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

/* ===== ADMIN TABLE (BARU) ===== */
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

/* ===== MODAL ===== */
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
    width: 100%;
    max-width: 400px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-content h3 {
    margin: 0 0 20px 0;
}

/* ===== FORM ===== */
.form-group {
    margin-bottom: 15px;
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 5px;
    font-size: 14px;
    color: #333;
    font-weight: 500;
}

.form-group input,
.form-group select {
    padding: 8px 10px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 6px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #667eea;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

/* ===== RESPONSIVE ===== */
@media (max-width:768px) {
    .modal-content {
        margin: 20px;
        max-width: calc(100% - 40px);
    }
}
</style>


