<?php
ob_start();
session_start();
include "../config.php";

$conn = getConnection();

/* CEK LOGIN + ROLE */
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'petugas'
) {
    header("Location: /kopiajoe/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// ==========================
// AMBIL PAGE
// ==========================
$page = $_GET['page'] ?? 'home';
$allowedPages = ['home', 'pengantaran_stok', 'transactions', 'stok', 'report'];

// ==========================
// TOTAL OUTLET
// ==========================
$qOutlet = mysqli_query($conn, "
    SELECT COUNT(*) AS totalOutlet
    FROM outlets
    WHERE user_id = '$user_id'
");

$dOutlet = mysqli_fetch_assoc($qOutlet);
$totalOutlet = $dOutlet['totalOutlet'] ?? 0;

// ==========================
// TOTAL TRANSAKSI
// ==========================
$qTrans = mysqli_query($conn, "
    SELECT SUM(t.amount) AS totalTransaksi
    FROM transactions t
    JOIN outlets o ON o.id_outlet = t.outlet_id
    WHERE o.user_id = '$user_id'
");

$dTrans = mysqli_fetch_assoc($qTrans);
$totalTrans = $dTrans['totalTransaksi'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* Reset & Body */
        html,
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f2f2f2;
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
        }

        /* Header */
        #header {
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        /* Bottom Navigation */
        #navigation {
            width: 100%;
            position: sticky;
            bottom: 0;
            z-index: 100;
        }

        .container {
            flex: 1;
            padding: 15px;
            box-sizing: border-box;
            overflow-y: auto;
            padding-bottom: 80px;
        }

        /* Card */
        .card {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .dash-card {
            background: white;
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


    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>

<body>
    <!-- Header -->
    <div id="header">
        <?php include '../layout/header.php'; ?>
    </div>

    <!-- Container -->
    <div class="container">
        <div class="content">
            <?php
            if (in_array($page, $allowedPages)) {
                include "pages/$page.php";
            } else {
                echo "<div class='card'><h2>404</h2><p>Halaman tidak ditemukan.</p></div>";
            }
            ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div id="navigation">
        <?php include '../layout/navigation.php'; ?>
    </div>
</body>

</html>