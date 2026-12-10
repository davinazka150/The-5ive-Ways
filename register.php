<?php
require 'config/db.php';
if (!empty($_SESSION['user'])) {
    header("Location: account.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['n'] ?? '');
    $email = strtolower(trim($_POST['e'] ?? ''));
    $pass  = $_POST['p'] ?? '';
    $conf  = $_POST['c'] ?? '';

    if ($name === '' || $email === '' || $pass === '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($pass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pass !== $conf) {
        $error = 'Passwords do not match.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'This email is already registered. Try login.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
            $ins->execute([$name, $email, $hash]);

            $id = $pdo->lastInsertId();
            $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $uStmt->execute([$id]);
            $_SESSION['user'] = $uStmt->fetch();

            header("Location: account.php");
            exit;
        }
    }
}

$pageTitle = 'Join 5 Club';
require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <div class="grid2 auth-grid">
        <div>
            <h1 class="big">Sign In</h1>
            <form class="af" method="POST" action="register.php" novalidate>
                <label>Name<input required name="n" autocomplete="name" value="<?= htmlspecialchars($_POST['n'] ?? '') ?>"></label>
                <label>Email<input type="email" name="e" required autocomplete="email" value="<?= htmlspecialchars($_POST['e'] ?? '') ?>"></label>
                <label>Password<input type="password" name="p" required minlength="8" autocomplete="new-password"></label>
                <label>Confirm password<input type="password" name="c" required autocomplete="new-password"></label>
                <div class="err" role="alert"><?= htmlspecialchars($error) ?></div>
                <button class="pill bk" type="submit">Create account <i></i></button>
                <p class="cap" style="color:#555;margin:0">Already a member? <a href="login.php" style="text-decoration:underline">login</a>. Checkout works without an account.</p>
            </form>
        </div>

        <div class="art auth-art">
            <img src="assets/img/hero.jpg" alt="The 5ive Ways">
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>