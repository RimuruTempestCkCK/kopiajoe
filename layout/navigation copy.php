<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$role = $_SESSION['role'] ?? 'admin';

$rolesNav = [
    'penjaga' => [
        ['icon' => '🏠', 'label' => 'Beranda', 'page' => 'home'],
        ['icon' => '💰', 'label' => 'Transaksi', 'page' => 'transactions'],
        ['icon' => '📦', 'label' => 'Stok', 'page' => 'stok'],
        ['icon' => '📍', 'label' => 'Lokasi Saya', 'page' => 'notifications'],
        ['icon' => '📄', 'label' => 'Laporan', 'page' => 'report']
    ],
    'admin' => [
        ['icon' => '🏠', 'label' => 'Beranda', 'page' => 'home'],
        ['icon' => '👥', 'label' => 'Penjaga', 'page' => 'kelolaPO'],
        ['icon' => '🏬', 'label' => 'Outlet', 'page' => 'kelolaOutlet'],
        ['icon' => '🚚', 'label' => 'Permintaan Sok', 'page' => 'verifikasi_stok'],

        ['icon' => '📦', 'label' => 'Produk', 'page' => 'barang'],
        // ['icon' => '➕', 'label' => 'Tambah Stok', 'page' => 'addStock'],
        ['icon' => '🗺️', 'label' => 'Lokasi', 'page' => 'location'],
        ['icon' => '📄', 'label' => 'Laporan', 'page' => 'report']
        // ['icon' => '🔔', 'label' => 'Notifikasi', 'page' => 'notifications']
    ],
    'petugas' => [
        ['icon' => '🏠', 'label' => 'Beranda', 'page' => 'home'],
        ['icon' => '🚚', 'label' => 'Pengantaran Stok', 'page' => 'pengantaran_stok'],
        ['icon' => '📄', 'label' => 'Laporan', 'page' => 'report']
        // ['icon' => '🔔', 'label' => 'Notifikasi', 'page' => 'notifications'],
    ],

    'headadmin' => [
        ['icon' => '🏠', 'label' => 'Beranda', 'page' => 'home'],
        ['icon' => '🏬', 'label' => 'Outlet', 'page' => 'outlet'],
        // ['icon' => '📄', 'label' => 'Rekap Laporan', 'page' => 'report'],
        // ['icon' => '🔔', 'label' => 'Notifikasi', 'page' => 'notifications']
    ]
];

$navItems = $rolesNav[$role] ?? $rolesNav['admin'];
?>

<div class="bottom-nav">
    <?php foreach ($navItems as $item):
        $page = htmlspecialchars(trim($item['page']));
        $icon = htmlspecialchars(trim($item['icon']));
        $label = htmlspecialchars(trim($item['label']));
    ?>
        <a href="dashboard.php?page=<?= $page ?>" class="nav-item">
            <div class="nav-icon"><?= $icon ?></div>
            <div class="nav-label"><?= $label ?></div>
        </a>
    <?php endforeach; ?>
</div>

<style>
    /* ------------------ Bottom Navigation ------------------ */
    .bottom-nav {
        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        max-width: 500px;
        /* sama seperti header & kontainer */
        width: 100%;
        background: #fff;
        display: flex;
        justify-content: space-around;
        padding: 10px 0;
        box-shadow: 0 -3px 10px rgba(0, 0, 0, 0.12);
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
        z-index: 1000;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .nav-item {
        flex: 1;
        text-align: center;
        padding: 8px 0;
        cursor: pointer;
        color: #888;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .nav-item:hover {
        background: #f0f0f0;
        border-radius: 8px;
    }

    .nav-item.active {
        color: #667eea;
    }

    .nav-icon {
        font-size: 22px;
        margin-bottom: 3px;
        display: block;
    }

    .nav-label {
        font-size: 12px;
        font-weight: 500;
        white-space: nowrap;
    }

    /* Responsive: kecilkan font di layar kecil */
    @media (max-width: 400px) {
        .nav-icon {
            font-size: 20px;
        }

        .nav-label {
            font-size: 10px;
        }
    }
</style>