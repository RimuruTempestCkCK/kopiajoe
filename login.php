<?php
ob_start();
session_start();


// Koneksi database
$conn = new mysqli("localhost", "root", "", "kopiajoe");
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (trim($password) === trim($user['password'])) {
                // Login berhasil
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                switch ($user['role']) {
                    case 'penjaga':
                        header("Location: /kopiajoe/penjagaOutlet/dashboard.php");
                        break;
                    case 'admin':
                        header("Location: /kopiajoe/admin/dashboard.php");
                        break;
                    case 'petugas':
                        header("Location: /kopiajoe/petugas/dashboard.php");
                        break;
                    case 'headadmin':
                        header("Location: /kopiajoe/headadmin/dashboard.php");
                        break;
                    default:
                        $error = "Role tidak valid!";
                        break;
                }
                exit;
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
    } else {
        $error = "Isi username dan password!";
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Login</title>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            margin: 0;
        }

        body {
            font-family: "Segoe UI", sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 20px;
        }

        .card {
            width: 100%;
            max-width: 360px;
            background: #fff;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 14px 40px rgba(0, 0, 0, .18);
            animation: fade .4s ease;
        }

        .title {
            font-size: 20px;
            font-weight: 600;
            text-align: center;
            color: #667eea;
            margin-bottom: 6px;
        }

        .subtitle {
            font-size: 13px;
            text-align: center;
            color: #666;
            margin-bottom: 20px;
        }

        .field {
            margin-bottom: 12px;
        }

        label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
            display: block;
        }

        input {
            width: 100%;
            padding: 11px 12px;
            background: #f7f8ff;
            border: 2px solid #eef1ff;
            border-radius: 10px;
            font-size: 14px;
            transition: .15s;
        }

        input:focus {
            border-color: #667eea;
            box-shadow: 0 4px 14px rgba(102, 126, 234, .18);
            outline: none;
        }

        .btn {
            width: 100%;
            margin-top: 8px;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            color: #fff;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
        }

        .error {
            color: #d9534f;
            font-size: 12px;
            margin-top: 5px;
            text-align: center;
        }

        @keyframes fade {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
    <div class="card">
        <h2 class="title">🔐 Masuk</h2>
        <p class="subtitle">Silakan login untuk melanjutkan.</p>

        <form method="POST">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" placeholder="username" required />
            </div>
            <div class="field">
                <label for="password">Kata Sandi</label>
                <input id="password" name="password" type="password" placeholder="••••••" required />
            </div>
            <button type="submit" class="btn">Masuk</button>
        </form>

        <?php if ($error) echo "<div class='error'>$error</div>"; ?>
        <!-- <p class="meta">Demo: <b>user01</b> / <b>password</b></p> -->
    </div>
</body>

<?php ob_end_flush(); ?>

</html>