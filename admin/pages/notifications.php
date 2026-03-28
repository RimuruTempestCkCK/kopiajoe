<?php
// Tidak ada database, tidak perlu include config
if (session_status() === PHP_SESSION_NONE) session_start();

// Notifikasi statis (Anda bisa tambah kapan saja)
$notifications = [
    [
        "icon" => "🔧",
        "title" => "Pemeliharaan Sistem",
        "message" => "Sistem akan mengalami pemeliharaan pada pukul 23:00 - 01:00.",
        "time" => "2025-01-10 09:22"
    ],
    [
        "icon" => "🆕",
        "title" => "Fitur Baru Tersedia",
        "message" => "Kini Anda dapat melihat grafik transaksi pada halaman laporan.",
        "time" => "2025-01-09 14:10"
    ],
    [
        "icon" => "📢",
        "title" => "Informasi Penting",
        "message" => "Pastikan seluruh penjaga memperbarui profil outlet masing-masing.",
        "time" => "2025-01-08 11:47"
    ]
];
?>

<div class="page-content active">
    <div class="card">
        <h2>🔔 Notifikasi Sistem</h2>
        <p>Berikut adalah notifikasi terbaru sistem.</p>


    <?php if (!empty($notifications)): ?>
        <?php foreach ($notifications as $n): ?>
            <div class="notification-item">
                <div class="icon"><?= $n["icon"] ?></div>
                <div>
                    <strong><?= htmlspecialchars($n["title"]) ?></strong><br>
                    <small><?= date('d M Y H:i', strtotime($n["time"])) ?></small>
                    <p><?= nl2br(htmlspecialchars($n["message"])) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card">
            <p>Belum ada notifikasi saat ini.</p>
        </div>
    <?php endif; ?>
    </div>
    
</div>

<style>
    .notification-item {
        display: flex;
        align-items: flex-start;
        background: #ffffff;
        padding: 16px;
        border-radius: 14px;
        margin-bottom: 14px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        animation: fadeIn 0.5s ease;
    }

    .notification-item .icon {
        font-size: 32px;
        margin-right: 15px;
        margin-top: 4px;
    }

    .notification-item p {
        margin: 4px 0 0 0;
        line-height: 1.4;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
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
</style>