<?php
// pages/stok.php
if (session_status() === PHP_SESSION_NONE)
    session_start();
require_once '../config.php';
$conn = getConnection();

/* =========================
   PROSES BUAT PENGANTARAN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_outlet'])) {

    $id_outlet = intval($_POST['id_outlet'] ?? 0);
    $id_barang = intval($_POST['id_barang'] ?? 0);
    $jumlah = intval($_POST['jumlah_kirim'] ?? 0);

    if ($id_outlet > 0 && $id_barang > 0 && $jumlah > 0) {

        $stmt = $conn->prepare("
            INSERT INTO pengantaran_stok
            (id_outlet, id_barang, jumlah_kirim, status)
            VALUES (?, ?, ?, 'menunggu')
        ");
        $stmt->bind_param("iii", $id_outlet, $id_barang, $jumlah);
        $stmt->execute();

        header("Location: dashboard.php?page=stok&success=pengantaran");
        exit;
    }
}



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['terima_id'])) {

    $id = intval($_POST['terima_id']);

    $q = $conn->prepare("
        SELECT id_outlet, id_barang, jumlah_kirim
        FROM pengantaran_stok
        WHERE id_pengantaran = ? AND status = 'dikirim'
    ");
    $q->bind_param("i", $id);
    $q->execute();
    $data = $q->get_result()->fetch_assoc();

    if ($data) {

        // tambah stok
        $u = $conn->prepare("
            UPDATE stok
            SET qty = qty + ?
            WHERE id_outlet = ? AND id_barang = ?
        ");
        $u->bind_param(
            "iii",
            $data['jumlah_kirim'],
            $data['id_outlet'],
            $data['id_barang']
        );
        $u->execute();

        // update status
        $s = $conn->prepare("
            UPDATE pengantaran_stok
            SET status = 'diterima',
                tanggal_terima = NOW()
            WHERE id_pengantaran = ?
        ");
        $s->bind_param("i", $id);
        $s->execute();

        header("Location: dashboard.php?page=stok&success=diterima");
        exit;
    }
}











/* =========================
   VALIDASI SESSION
========================= */
$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) {
    echo "<p>Session user tidak valid. Silakan login ulang.</p>";
    return;
}

/* =========================
   AMBIL DATA STOK
========================= */
$sql = "
    SELECT 
        s.id_stok,
        s.id_outlet,
        s.id_barang,   
        o.nama_outlet,
        b.nama_barang,
        s.qty,
        s.min_qty,
        b.harga_beli,
        b.harga_jual
    FROM stok s
    LEFT JOIN outlets o ON s.id_outlet = o.id_outlet
    LEFT JOIN barang b ON s.id_barang = b.id_barang
    WHERE o.user_id = ?
    ORDER BY o.nama_outlet ASC, b.nama_barang ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="card">
    <h2>📦 Daftar Stok</h2>
</div>


<!-- ================= TOAST PENGANTARAN ================= -->
<div id="pengantaranToast" class="logout-modal">
    <div class="logout-box">
        <i class="fas fa-truck-moving logout-icon" style="color:#27ae60;"></i>
        <h3>Pengantaran Dibuat</h3>
        <p>Data pengantaran stok berhasil ditambahkan.</p>

        <div class="logout-actions">
            <button class="btn-logout" onclick="closePengantaranToast()">OK</button>
        </div>
    </div>
</div>

<?php if ($result && $result->num_rows > 0): ?>

    <?php
    /* ================= DATA PENGANTARAN AKTIF ================= */
    $pengantaranAktif = [];

    $qPengantaran = "
        SELECT id_pengantaran, id_outlet, id_barang, status, jumlah_kirim
        FROM pengantaran_stok
        WHERE status IN ('menunggu','dikirim')
    ";
    $rPengantaran = $conn->query($qPengantaran);

    if ($rPengantaran) {
        while ($p = $rPengantaran->fetch_assoc()) {
            $key = $p['id_outlet'] . '_' . $p['id_barang'];
            $pengantaranAktif[$key] = $p;
        }
    }
    ?>

    <div class="table-wrapper" style="margin-top:15px;">
        <table class="admin-table">

            <thead>
                <tr style="background:#4CAF50; color:white;">
                    <th>Outlet</th>
                    <th>Nama Barang</th>
                    <th>Qty</th>
                    <th>Min Qty</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>

                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $nama_outlet = htmlspecialchars($row['nama_outlet']);
                    $nama_barang = htmlspecialchars($row['nama_barang']);
                    $qty = $row['qty'];
                    $min_qty = $row['min_qty'];

                    $isOut = $qty == 0;
                    $isLow = !$isOut && $qty <= $min_qty;
                    $isAlmostLow = !$isOut && !$isLow && $qty <= ($min_qty + 5);

                    $rowStyle = '';
                    if ($isOut) {
                        $rowStyle = 'background:#ff0000;color:white;font-weight:bold;';
                    } elseif ($isLow) {
                        $rowStyle = 'background:#ffe6e6;color:#b30000;font-weight:bold;';
                    } elseif ($isAlmostLow) {
                        $rowStyle = 'background:#fff3cd;color:#856404;';
                    }

                    $key = $row['id_outlet'] . '_' . $row['id_barang'];
                    $statusPengantaran = $pengantaranAktif[$key] ?? null;
                    ?>

                    <tr style="<?= $rowStyle ?>">
                        <td><?= $nama_outlet ?></td>
                        <td><?= $nama_barang ?></td>
                        <td><?= $qty ?></td>
                        <td><?= $min_qty ?></td>
                        <td>
                            Rp <?= number_format($row['harga_beli'], 0, ',', '.') ?>
                        </td>
                        <td>
                            Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?>
                        </td>

                        <!-- ================= AKSI ================= -->
                        <td style="padding:10px;border:1px solid #ddd;text-align:center;">

                            <?php if ($statusPengantaran && $statusPengantaran['status'] === 'menunggu'): ?>

                                <span style="color:#f39c12;font-weight:600;">
                                    ⏳ Menunggu Pengiriman
                                </span>

                            <?php elseif ($statusPengantaran && $statusPengantaran['status'] === 'dikirim'): ?>

                                <form method="post" style="margin-bottom:4px;">
                                    <input type="hidden" name="terima_id" value="<?= $statusPengantaran['id_pengantaran'] ?>">
                                    <button type="submit" style="
                                            background:#27ae60;
                                            color:white;
                                            border:none;
                                            padding:8px 14px;
                                            border-radius:10px;
                                            font-weight:600;
                                            cursor:pointer;
                                        ">
                                        ✅ Terima Stok
                                    </button>
                                </form>

                                <span style="color:#3498db;font-weight:600;">
                                    🚚 Dalam Perjalanan
                                </span>

                            <?php else: ?>
                                <!-- Tombol Kirim Stok selalu tampil -->
                                <form method="post">
                                    <input type="hidden" name="id_outlet" value="<?= $row['id_outlet'] ?>">
                                    <input type="hidden" name="id_barang" value="<?= $row['id_barang'] ?>">

                                    <?php
                                    // Logika jumlah kirim:
                                    // jika stok di bawah min_qty → tambah sampai mendekati min_qty
                                    // jika stok di atas min_qty → tambah 10% atau minimal 1
                                    $jumlah_kirim = ($qty <= $min_qty)
                                        ? max(1, $min_qty - $qty - 1)     // tetap di bawah min_qty
                                        : max(1, round($qty * 0.1));     // 10% dari stok saat ini
                                    ?>

                                    <input type="hidden" name="jumlah_kirim" value="<?= $jumlah_kirim ?>">

                                    <button type="submit" style="
                                            background:#4d6cfb;
                                            color:white;
                                            border:none;
                                            padding:8px 14px;
                                            border-radius:10px;
                                            font-weight:600;
                                            cursor:pointer;
                                        ">
                                        🚚 Kirim Stok
                                    </button>
                                </form>

                                <span style="color:#999;">
                                    <?php if ($qty > $min_qty): ?>
                                        Stok Aman, bisa tambah jika mau
                                    <?php else: ?>
                                        Stok Rendah, perlu ditambah
                                    <?php endif; ?>
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <p style="margin-top:10px;font-size:13px;color:#555;">
        ℹ️ Jika status <b>Dalam Perjalanan</b>, stok akan otomatis bertambah setelah diterima.
    </p>

    <!-- ================= KETERANGAN ================= -->
    <div style="
            margin-top:20px;
            background:#f9fafb;
            border:1px solid #e5e7eb;
            border-radius:12px;
            padding:16px;
            font-size:14px;
            box-shadow:0 4px 12px rgba(0,0,0,0.05);
        ">
        <div style="font-weight:600;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
            <span style="font-size:18px;">ℹ️</span> Keterangan Status Stok
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span
                    style="background:#e74c3c;color:white;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                    Stok Habis
                </span>
                <span>Qty = 0</span>
            </div>

            <div style="display:flex;align-items:center;gap:8px;">
                <span
                    style="background:#f8d7da;color:#842029;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                    Stok Rendah
                </span>
                <span>Qty ≤ Min Qty</span>
            </div>

            <div style="display:flex;align-items:center;gap:8px;">
                <span
                    style="background:#fff3cd;color:#856404;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                    Hampir Habis
                </span>
                <span>Qty mendekati minimum</span>
            </div>
        </div>
    </div>

<?php else: ?>
    <p>Belum ada data stok tersedia.</p>
<?php endif; ?>
<br><br>



<script>
    function openPengantaranToast() {
        document.getElementById('pengantaranToast').style.display = 'flex';
    }

    function closePengantaranToast() {
        document.getElementById('pengantaranToast').style.display = 'none';
    }

    // Auto tampil jika success
    <?php if (isset($_GET['success']) && $_GET['success'] === 'pengantaran'): ?>
        window.addEventListener('load', function () {
            openPengantaranToast();
            setTimeout(closePengantaranToast, 3000); // auto close 3 detik
        });
    <?php endif; ?>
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