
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
                <label>
                    Email
                    <input
                        type="email"
                        name="e"
                        required
                        autocomplete="email"
                        value="<?= htmlspecialchars($_POST['e'] ?? '') ?>"
                    >
                </label>

                <label>
                    Password
                    <span class="pw">
                        <input
                            type="password"
                            name="p"
                            required
                            autocomplete="current-password"
                        >

                        <button
                            type="button"
                            class="pwt"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <svg
                                class="e1"
                                width="22"
                                height="22"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <svg
                                class="e2"
                                width="22"
                                height="22"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M3 3l18 18"/>
                                <path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A16.8 16.8 0 0 0 2 12s3.6 7 10 7c1.9 0 3.6-.5 5-1.2"/>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                            </svg>
                        </button>
                    </span>
                </label>

                <div class="err" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>

                <button class="pill bk" type="submit">
                    login
                </button>

                <p class="cap" style="color:#555;margin:0">
                    New here?
                    <a href="register.php" style="text-decoration:underline">Join 5 Club</a>.
                    Checkout works without an account.
                </p>
            </form>
        </div>

        <div class="art auth-art">
            <img src="assets/img/hero.jpg" alt="The 5ive Ways">
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
