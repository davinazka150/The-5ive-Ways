
<?php
require 'config/db.php';

if (empty($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$u = $_SESSION['user'];
$msg = '';

// Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['user']);
    header("Location: login.php");
    exit;
}

// Update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name  = trim($_POST['name'] ?? '') ?: $u['name'];
    $phone = trim($_POST['phone'] ?? '');
    $birth = !empty($_POST['birth']) ? $_POST['birth'] : null;
    $addr  = trim($_POST['addr'] ?? '');
    $city  = trim($_POST['city'] ?? '');
    $zip   = trim($_POST['zip'] ?? '');

    $upd = $pdo->prepare("
        UPDATE users
        SET name = ?, phone = ?, birth = ?, address = ?, city = ?, zip = ?
        WHERE id = ?
    ");

    $upd->execute([
        $name,
        $phone,
        $birth,
        $addr,
        $city,
        $zip,
        $u['id']
    ]);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$u['id']]);

    $_SESSION['user'] = $u = $stmt->fetch();

    $msg = 'Profile saved.';
}

// Ambil riwayat order user
$ordStmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$ordStmt->execute([$u['id']]);
$myOrders = $ordStmt->fetchAll();

// Hitung total poin user dari order yang selesai
$points = 0;

foreach ($myOrders as $o) {
    if (strtolower($o['status']) === 'selesai') {
        $points += (int)$o['points_earned'];
    }
}

$pageTitle = 'Account';
require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <div class="cap">5 Club member</div>

    <h1 class="big" style="margin:20px 0 48px">
        Hi, <?= htmlspecialchars(explode(' ', $u['name'])[0]) ?>
    </h1>

    <div class="grid2">
        <div class="pc">
            <div class="cap">Your points</div>
            <div class="n"><?= $points ?></div>
            <div>Points count once an order is completed.</div>
        </div>

        <div
            class="note"
            style="margin:0;display:flex;flex-direction:column;justify-content:space-between;gap:24px;padding:32px"
        >
            <div>
                <div class="cap">Account</div>

                <p style="margin:10px 0 0;font-size:22px">
                    <?= htmlspecialchars($u['name']) ?>
                </p>

                <p style="margin:4px 0 0;color:#444">
                    <?= htmlspecialchars($u['email']) ?>
                </p>

                <p style="margin:4px 0 0;color:#444">
                    Member since <?= date('F Y', strtotime($u['created_at'])) ?>
                </p>
            </div>

            <div class="btns">
                <a class="pill bk" href="account.php?logout=1">
                    Sign out
                </a>
            </div>
        </div>
    </div>

    <h2 style="font-size:clamp(36px,5vw,72px);margin:80px 0 24px">
        Your profile
    </h2>

    <?php if ($msg): ?>
        <p class="cap pok" role="status" style="margin-bottom:20px">
            <?= htmlspecialchars($msg) ?>
        </p>
    <?php endif; ?>

    <form class="pf" method="POST" action="account.php">
        <input type="hidden" name="update_profile" value="1">

        <div class="pfields">
            <label>
                Full name
                <input
                    name="name"
                    required
                    value="<?= htmlspecialchars($u['name']) ?>"
                >
            </label>

            <label>
                Email
                <input
                    value="<?= htmlspecialchars($u['email']) ?>"
                    disabled
                >
            </label>

            <label>
                Phone
                <input
                    name="phone"
                    type="tel"
                    value="<?= htmlspecialchars($u['phone'] ?? '') ?>"
                >
            </label>

            <label>
                Birthday
                <input
                    name="birth"
                    type="date"
                    value="<?= htmlspecialchars($u['birth'] ?? '') ?>"
                >
            </label>

            <label class="full">
                Address
                <input
                    name="addr"
                    value="<?= htmlspecialchars($u['address'] ?? '') ?>"
                >
            </label>

            <label>
                City
                <input
                    name="city"
                    value="<?= htmlspecialchars($u['city'] ?? '') ?>"
                >
            </label>

            <label>
                Postal code
                <input
                    name="zip"
                    inputmode="numeric"
                    pattern="[0-9]{5}"
                    value="<?= htmlspecialchars($u['zip'] ?? '') ?>"
                >
            </label>
        </div>

        <div class="btns">
            <button class="pill bk" type="submit">
                Save changes <i></i>
            </button>
        </div>
    </form>

    <h2 style="font-size:clamp(36px,5vw,72px);margin:80px 0 24px">
        Your orders
    </h2>

    <?php if ($myOrders): ?>
        <?php foreach ($myOrders as $o): ?>
            <div class="orow">
                <div>
                    <b><?= htmlspecialchars($o['order_code']) ?></b>

                    <div class="cap" style="color:#555">
                        <?= date('d M Y', strtotime($o['created_at'])) ?>
                    </div>
                </div>

                <div>
                    <?= rp($o['total']) ?>
                </div>

                <div>
                    <span
                        class="badge"
                        style="padding:6px 14px;font-size:13px"
                    >
                        <?= htmlspecialchars($o['status']) ?>
                    </span>
                </div>

                <a
                    class="pill"
                    href="orders.php?code=<?= urlencode($o['order_code']) ?>&email=<?= urlencode($o['customer_email']) ?>"
                >
                    Track
                </a>
            </div>
        <?php endforeach; ?>

    <?php else: ?>
        <p>
            No orders yet. Orders you place while signed in show up here.
        </p>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
