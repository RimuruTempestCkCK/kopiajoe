<?php
$role = $_SESSION['role'] ?? 'user';

$iconClass = 'fa-user';

switch ($role) {
    case 'petugas':
        $iconClass = 'fa-truck';        // Petugas (pengantaran / lapangan)
        break;

    case 'admin':
        $iconClass = 'fa-user-shield';  // Admin
        break;

    case 'headadmin':
        $iconClass = 'fa-crown';        // Head Admin / Owner
        break;

    case 'penjaga':
        $iconClass = 'fa-store';        // Penjaga Outlet
        break;

    default:
        $iconClass = 'fa-user';         // Fallback aman
        break;
}

?>



<!-- Header -->
<div class="premium-header">
    <div class="ph-left">
        <div class="ph-avatar">
            <i class="fas <?= $iconClass ?>"></i>
        </div>
        <div class="ph-title">
            Dashboard <?= ucfirst($role) ?>
        </div>
    </div>
    <div class="ph-right">
        <a href="#" class="logout-btn" title="Logout" onclick="openLogoutModal()">
            <i class="fas fa-door-open"></i>
        </a>
    </div>
</div>

<!-- LOGOUT MODAL -->
<div id="logoutModal" class="logout-modal">
    <div class="logout-box">
        <i class="fas fa-sign-out-alt logout-icon"></i>
        <h3>Konfirmasi Logout</h3>
        <p>Apakah Anda yakin ingin keluar dari sistem?</p>

        <div class="logout-actions">
            <button class="btn-cancel" onclick="closeLogoutModal()">Batal</button>
            <a href="../logout.php" class="btn-logout">Keluar</a>
        </div>
    </div>
</div>

<script>
    function openLogoutModal() {
        document.getElementById('logoutModal').style.display = 'flex';
    }

    function closeLogoutModal() {
        document.getElementById('logoutModal').style.display = 'none';
    }

    /* Tutup modal jika klik area gelap */
    document.getElementById('logoutModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeLogoutModal();
        }
    });
</script>


<!-- CSS -->
<style>
    /* HEADER SESUAI PANJANG NAV */
    .premium-header {
        position: fixed;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 400px;
        /* sesuai bottom nav */
        height: 80px;
        background: linear-gradient(90deg, #4d6cfb, #7337ff);
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 20px;
        color: white;
        border-radius: 0 0 12px 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        z-index: 1000;
    }

    /* LEFT SIDE */
    .ph-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .ph-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 18px;
        color: white;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        text-transform: uppercase;
    }

    .ph-title {
        font-size: 20px;
        font-weight: 600;
    }

    /* RIGHT SIDE */
    .ph-right {
        display: flex;
        align-items: center;
    }

    .logout-btn {
        font-size: 24px;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: 0.2s;
    }

    .logout-btn:hover {
        color: #ffcccc;
        transform: scale(1.1);
        cursor: pointer;
    }

    /* Agar konten tidak tertutup header */
    body .content {
        padding-top: 90px;
        /* tinggi header + margin aman */
    }

    /* Responsive: header tetap rapi di layar kecil */
    @media (max-width: 500px) {
        .premium-header {
            padding: 0 15px;
        }

        .ph-title {
            font-size: 18px;
        }

        .ph-avatar {
            width: 40px;
            height: 40px;
            font-size: 16px;
        }

        .logout-btn {
            font-size: 22px;
        }
    }


    /* LOGOUT MODAL */
    .logout-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        z-index: 2000;
        align-items: center;
        justify-content: center;
    }

    .logout-box {
        background: #fff;
        padding: 22px;
        width: 90%;
        max-width: 320px;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        animation: popup 0.25s ease;
    }

    @keyframes popup {
        from {
            transform: scale(0.9);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    .logout-icon {
        font-size: 34px;
        color: #e74c3c;
        margin-bottom: 10px;
    }

    .logout-box h3 {
        margin: 0 0 6px;
        color: #333;
    }

    .logout-box p {
        color: #666;
        margin-bottom: 18px;
        font-size: 14px;
    }

    .logout-actions {
        display: flex;
        gap: 10px;
    }

    .logout-actions a,
    .logout-actions button {
        flex: 1;
        padding: 10px;
        border-radius: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        font-size: 14px;
    }

    .btn-cancel {
        background: #ecf0f1;
        color: #333;
    }

    .btn-logout {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: #fff;
        text-decoration: none;
    }
</style>