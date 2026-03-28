<?php
// pages/stok.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config.php';
$conn = getConnection();

/* =========================
   PROSES BUAT PENGANTARAN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_outlet'])) {

    $id_outlet = intval($_POST['id_outlet'] ?? 0);
    $id_barang = intval($_POST['id_barang'] ?? 0);
    $jumlah    = intval($_POST['jumlah_kirim'] ?? 0);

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


<!-- TOAST PENGANTARAN -->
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
    <div style="overflow-x:auto; margin-top:15px;">
        <table style="width:100%; border-collapse: collapse; min-width: 700px; font-family: Arial, sans-serif;">
            <thead>
                <tr style="background:#4CAF50; color:white; text-align:left;">
                    <th style="padding:12px; border:1px solid #ddd;">Outlet</th>
                    <th style="padding:12px; border:1px solid #ddd;">Nama Barang</th>
                    <th style="padding:12px; border:1px solid #ddd;">Qty</th>
                    <th style="padding:12px; border:1px solid #ddd;">Min Qty</th>
                    <th style="padding:12px; border:1px solid #ddd;">Harga Beli</th>
                    <th style="padding:12px; border:1px solid #ddd;">Harga Jual</th>
                    <th style="padding:12px; border:1px solid #ddd;">Aksi</th>
                </tr>
            </thead>
            <tbody>

                <?php
                $lowStock = [];
                $almostLowStock = [];
                $outOfStock = [];

                while ($row = $result->fetch_assoc()):
                    $nama_barang = htmlspecialchars($row['nama_barang']);
                    $nama_outlet = htmlspecialchars($row['nama_outlet']);
                    $qty = $row['qty'];
                    $min_qty = $row['min_qty'];

                    $isOut = $qty == 0;
                    $isLow = !$isOut && $qty <= $min_qty;
                    $isAlmostLow = !$isOut && !$isLow && $qty <= $min_qty + 5;

                    $rowStyle = '';
                    if ($isOut) $rowStyle = 'background:#ff0000;color:white;font-weight:bold;';
                    elseif ($isLow) $rowStyle = 'background:#ffe6e6;color:#b30000;font-weight:bold;';
                    elseif ($isAlmostLow) $rowStyle = 'background:#fff3cd;color:#856404;';
                ?>

                    <tr style="<?= $rowStyle ?>">
                        <td style="padding:10px;border:1px solid #ddd;"><?= $nama_outlet ?></td>
                        <td style="padding:10px;border:1px solid #ddd;"><?= $nama_barang ?></td>
                        <td style="padding:10px;border:1px solid #ddd;"><?= $qty ?></td>
                        <td style="padding:10px;border:1px solid #ddd;"><?= $min_qty ?></td>
                        <td style="padding:10px;border:1px solid #ddd;">Rp <?= number_format($row['harga_beli'], 0, ',', '.') ?></td>
                        <td style="padding:10px;border:1px solid #ddd;">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></td>
                        <td style="padding:10px;border:1px solid #ddd;text-align:center;">
                            <?php if ($qty <= $min_qty): ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="id_outlet" value="<?= $row['id_outlet'] ?>">
                                    <input type="hidden" name="id_barang" value="<?= $row['id_barang'] ?>">
                                    <input type="hidden" name="jumlah_kirim" value="<?= max(10, $min_qty * 2) ?>">
                                    <button type="submit"
                                        style="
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
                            <?php else: ?>
                                <span style="color:#999;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>

                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <div style="
    margin-top:20px;
    background:#f9fafb;
    border:1px solid #e5e7eb;
    border-radius:12px;
    padding:16px;
    font-size:14px;
    box-shadow:0 4px 12px rgba(0,0,0,0.05);
">
        <div style="font-weight:600;margin-bottom:12px;color:#333;display:flex;align-items:center;gap:8px;">
            <span style="font-size:18px;">ℹ️</span> Keterangan Status Stok
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:12px;">
            <!-- Stok Habis -->
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="
                background:#e74c3c;
                color:white;
                padding:4px 10px;
                border-radius:20px;
                font-size:12px;
                font-weight:600;
            ">
                    Stok Habis
                </span>
                <span style="color:#555;">Qty = 0</span>
            </div>

            <!-- Di bawah minimum -->
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="
                background:#f8d7da;
                color:#842029;
                padding:4px 10px;
                border-radius:20px;
                font-size:12px;
                font-weight:600;
            ">
                    Stok Rendah
                </span>
                <span style="color:#555;">Qty ≤ Min Qty</span>
            </div>

            <!-- Hampir habis -->
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="
                background:#fff3cd;
                color:#856404;
                padding:4px 10px;
                border-radius:20px;
                font-size:12px;
                font-weight:600;
            ">
                    Hampir Habis
                </span>
                <span style="color:#555;">Qty mendekati minimum</span>
            </div>
        </div>
    </div>



<?php else: ?>
    <p>Belum ada data stok tersedia.</p>
<?php endif; ?>


<script>
    function openPengantaranToast() {
        document.getElementById('pengantaranToast').style.display = 'flex';
    }

    function closePengantaranToast() {
        document.getElementById('pengantaranToast').style.display = 'none';
    }

    // Auto tampil jika success
    <?php if (isset($_GET['success']) && $_GET['success'] === 'pengantaran'): ?>
        window.addEventListener('load', function() {
            openPengantaranToast();
            setTimeout(closePengantaranToast, 3000); // auto close 3 detik
        });
    <?php endif; ?>
</script>