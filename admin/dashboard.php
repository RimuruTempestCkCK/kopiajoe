<?php
ob_start();
session_start();

// cek login
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

// ambil page dari query string
$page = $_GET['page'] ?? 'home';
$allowedPages = ['home', 'kelolaPO', 'kelolaOutlet', 'verifikasi_stok', 'barang', 'addStock', 'location', 'report', 'search', 'notifications', 'profile'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        /* Reset */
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
            background: #fff;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        /* Bottom Navigation */
        #navigation {
            width: 100%;
            background: #fff;
            position: sticky;
            bottom: 0;
            z-index: 100;
        }

        .container {
            flex: 1;
            padding: 15px;
            box-sizing: border-box;
            overflow-y: auto;
            min-height: auto;
            /* biarkan fleksibel */
            padding-bottom: 80px;
            /* sesuai tinggi bottom nav */
        }



        /* Card umum */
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

        /* Report Grid */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 22px;
        }

        .report-card {
            background: rgba(255, 255, 255, 0.6);
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(8px);
            border-left: 5px solid #6366f1;
            transition: 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        /* Chart */
        .chart-card {
            background: #fff;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .content {
            min-height: 100%;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div id="header">
        <?php include '../layout/header.php'; ?>
    </div>

    <!-- Kontainer utama -->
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
        <br><br><br>
    </div>

    <!-- Bottom Navigation -->
    <div id="navigation">
        <?php include '../layout/navigation.php'; ?>
    </div>
</body>

</html>