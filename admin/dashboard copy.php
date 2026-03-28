<?php
session_start();
// contoh cek login admin
// if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { header('Location: ../login.php'); exit; }

// ambil page dari query string
$page = $_GET['page'] ?? 'home';
$allowedPages = ['home','managePO','location','report','search','notifications','profile'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">

    <!-- Header -->
    <div id="header">
        <?php include 'layout/header.php'; ?>
    </div>

    <!-- Content -->
    <div class="content">
        <?php
        if(in_array($page, $allowedPages)){
            include "pages/$page.php";
        } else {
            echo "<div class='card'><h2>404</h2><p>Halaman tidak ditemukan.</p></div>";
        }
        ?>
    </div>

    <!-- Navigation -->
    <div id="navigation">
        <?php include 'layout/navigation.php'; ?>
    </div>

</div>
<script src="assets/script.js"></script>
</body>
</html>










<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Android Style</title>

    <!-- Load CSS -->
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>
    <div class="container">

        <!-- Header -->
        <div id="header"></div>

        <!-- Content -->
        <div class="content">

            <!-- Home Page -->
            <div id="home" class="page-content active">
                <div class="card">
                    <h2>🏠 Beranda</h2>
                    <p>Selamat datang! Ini adalah halaman utama aplikasi Anda.</p>
                </div>

                <div class="grid">
                    <div class="grid-item">
                        <div class="icon">📊</div>
                        <div>Statistik</div>
                    </div>
                    <div class="grid-item">
                        <div class="icon">📈</div>
                        <div>Laporan</div>
                    </div>
                    <div class="grid-item">
                        <div class="icon">💼</div>
                        <div>Proyek</div>
                    </div>
                    <div class="grid-item">
                        <div class="icon">👥</div>
                        <div>Tim</div>
                    </div>
                </div>
            </div>


            <!-- Tambahan di bagian <div class="content"> -->
            <!-- Kelola Penjaga Outlet -->
            <div id="managePO" class="page-content">
                <div class="card">
                    <h2>👥 Kelola Penjaga Outlet</h2>
                    <p>Tambahkan, edit, atau hapus data penjaga outlet.</p>
                </div>
                <div class="list-wrap">
                    <div class="list-item">
                        <span class="icon">➕</span>
                        <div>Tambah Penjaga</div>
                    </div>
                    <div class="list-item">
                        <span class="icon">✏️</span>
                        <div>Edit Penjaga</div>
                    </div>
                    <div class="list-item">
                        <span class="icon">🗑️</span>
                        <div>Hapus Penjaga</div>
                    </div>
                </div>
            </div>

            <!-- Lokasi Outlet -->
            <div id="location" class="page-content">
                <div class="card">
                    <h2>🗺️ Lokasi Outlet</h2>
                    <p>Lihat peta dan visualisasi lokasi semua outlet.</p>
                </div>
            </div>

            <!-- Laporan Penjualan -->
            <div id="report" class="page-content">
                <div class="card">
                    <h2>📄 Laporan Penjualan</h2>
                    <p>Review dan cetak laporan penjualan tiap outlet.</p>
                </div>
            </div>

            <!-- Search Page -->
            <div id="search" class="page-content">
                <div class="card">
                    <h2>🔍 Pencarian</h2>
                    <p>Cari apa yang Anda butuhkan di sini.</p>
                </div>
                <input type="text" placeholder="Ketik untuk mencari..." class="input-search">

                <div class="list-wrap">
                    <div class="list-item">
                        <span class="icon">📄</span>
                        <div>Dokumen 1</div>
                    </div>
                    <div class="list-item">
                        <span class="icon">📄</span>
                        <div>Dokumen 2</div>
                    </div>
                    <div class="list-item">
                        <span class="icon">📄</span>
                        <div>Dokumen 3</div>
                    </div>
                </div>
            </div>

            <!-- Notifications Page -->
            <div id="notifications" class="page-content">
                <div class="card">
                    <h2>🔔 Notifikasi</h2>
                    <p>Anda memiliki 3 notifikasi baru</p>
                </div>

                <div class="list-item">
                    <span class="icon">✉️</span>
                    <div>
                        <strong>Pesan Baru</strong><br>
                        <small class="text-muted">5 menit yang lalu</small>
                    </div>
                </div>
                <div class="list-item">
                    <span class="icon">⚠️</span>
                    <div>
                        <strong>Update Sistem</strong><br>
                        <small class="text-muted">1 jam yang lalu</small>
                    </div>
                </div>
                <div class="list-item">
                    <span class="icon">✅</span>
                    <div>
                        <strong>Tugas Selesai</strong><br>
                        <small class="text-muted">2 jam yang lalu</small>
                    </div>
                </div>
            </div>

            <!-- Profile Page -->
            <div id="profile" class="page-content">
                <div class="card">
                    <h2>👤 Profil Saya</h2>
                    <div class="profile-center">
                        <div class="avatar">👤</div>
                        <h3>Nama Pengguna</h3>
                        <p class="text-muted">user@email.com</p>
                    </div>
                </div>

                <div class="list-item"><span class="icon">⚙️</span>
                    <div>Pengaturan</div>
                </div>
                <div class="list-item"><span class="icon">🔒</span>
                    <div>Privasi</div>
                </div>
                <div class="list-item"><span class="icon">ℹ️</span>
                    <div>Tentang</div>
                </div>
                <div class="list-item"><span class="icon">🚪</span>
                    <div>Keluar</div>
                </div>
            </div>

        </div>

        <!-- Navigation -->
        <div id="navigation"></div>

    </div>

    <!-- Load JS -->
    <script src="../assets/script.js"></script>

    <!-- Load partials -->
    <script>
        fetch("../layout/header.php")
            .then(res => res.text())
            .then(data => document.getElementById("header").innerHTML = data);

        fetch("../layout/navigation.php")
            .then(res => res.text())
            .then(data => document.getElementById("navigation").innerHTML = data);
    </script>
</body>

</html>