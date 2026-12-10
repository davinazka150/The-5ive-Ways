<?php
require 'config/db.php';
if (!empty($_SESSION['user'])) {
    header("Location: account.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['e'] ?? ''));
    $pass  = $_POST['p'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u && password_verify($pass, $u['password_hash'])) {
        $_SESSION['user'] = $u;
        header("Location: account.php");
        exit;
    } else {
        $error = 'Email or password is wrong.';
    }
}

$pageTitle = 'Sign in';
require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <div class="grid2 auth-grid">
        <div>
            <h1 class="big">Login</h1>
            <form class="af" method="POST" action="login.php" novalidate>
                <label>Email<input type="email" name="e" required autocomplete="email" value="<?= htmlspecialchars($_POST['e'] ?? '') ?>"></label>
                <label>Password<input type="password" name="p" required autocomplete="current-password"></label>
                <div class="err" role="alert"><?= htmlspecialchars($error) ?></div>
                <button class="pill bk" type="submit">login</button>
                <p class="cap" style="color:#555;margin:0">New here? <a href="register.php" style="text-decoration:underline">Join 5 Club</a>. Checkout works without an account.</p>
            </form>
        </div>

        <div class="art auth-art">
            <img src="assets/img/hero.jpg" alt="The 5ive Ways">
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>