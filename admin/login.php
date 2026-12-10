<?php
session_start();
require_once '../config/db.php'; // Sesuaikan dengan path file koneksi PDO kamu

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Email atau password salah, atau akun bukan admin.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — The 5ive Ways</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #FAF7F0;
            --maroon: #7B3243;
            --ink: #000000;
            --pill: #2A2B3A;
            --input-bg: #EFECE6;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: var(--bg);
            color: var(--ink);
            font-family: "Inter", sans-serif;
            padding: 24px;
        }
        .login-box {
            width: 100%;
            max-width: 420px;
            background: #fff;
            padding: 48px 40px;
            border-radius: 24px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.04); 
        }
        
        .eyebrow {
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.06em;
            color: var(--maroon);
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        h1 {
            font-size: 56px;
            font-weight: 400;
            letter-spacing: -0.04em;
            line-height: 1;
            margin: 0 0 16px;
        }
        .sub {
            font-size: 16px;
            color: #444;
            line-height: 1.5;
            margin: 0 0 32px;
        }
        .field {
            margin-bottom: 20px;
        }
        .field label {
            display: block;
            font-size: 14px;
            color: #444;
            margin-bottom: 8px;
        }
        .field input {
            width: 100%;
            height: 54px;
            border: 0;
            border-radius: 14px;
            background: var(--input-bg);
            padding: 0 18px;
            font: inherit;
            font-size: 16px;
            color: var(--ink);
            outline: none;
        }
        .field input:focus {
            box-shadow: 0 0 0 2px var(--maroon);
        }
        .err {
            color: #B00020;
            font-size: 14px;
            margin-bottom: 16px;
            min-height: 20px;
        }
        .btn-submit {
            width: 100%;
            height: 54px;
            border: 0;
            border-radius: 99px;
            background: var(--pill);
            color: #fff;
            font: inherit;
            font-size: 15px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: transform 0.2s;
        }
        .btn-submit:hover {
            transform: scale(1.02);
        }
        .btn-submit i {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #fff;
            display: inline-block;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 24px;
            font-size: 14px;
            font-weight: 500;
            color: #555;
            text-decoration: none;
            letter-spacing: 0.04em;
        }
        .back-link:hover {
            color: var(--maroon);
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="eyebrow">Area Admin</div>
        <h1>Admin</h1>
        <p class="sub">Masuk untuk mengelola pesanan, produk, dan member The 5ive Ways.</p>

        <?php if ($error): ?>
            <div class="err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="admin@the5iveways.id" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-submit">Masuk <i></i></button>
        </form>

        <a href="../index.php" class="back-link">← KEMBALI KE TOKO</a>
    </div>
</body>
</html>