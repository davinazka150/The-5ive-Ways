
<?php
require 'config/db.php';

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header("Location: cart.php");
    exit;
}

$ids = array_unique(array_column($cart, 'id'));
$placeholders = implode(',', array_fill(0, count($ids), '?'));

$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);

$prodMap = [];

foreach ($stmt->fetchAll() as $row) {
    $prodMap[$row['id']] = $row;
}

$lines = [];
$subtotal = 0;

foreach ($cart as $c) {
    if (isset($prodMap[$c['id']])) {
        $p = $prodMap[$c['id']];
        $lineTotal = $p['price'] * $c['qty'];

        $subtotal += $lineTotal;

        $lines[] = [
            'p' => $p,
            'size' => $c['size'],
            'qty' => $c['qty'],
            'total' => $lineTotal
        ];
    }
}

$shipping = $subtotal >= 500000 ? 0 : 25000;
$total = $subtotal + $shipping;

$user = $_SESSION['user'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['n'] ?? '');
    $email   = trim($_POST['e'] ?? '');
    $phone   = trim($_POST['p'] ?? '');
    $addr    = trim($_POST['a'] ?? '') . ', ' . trim($_POST['c'] ?? '') . ' ' . trim($_POST['z'] ?? '');
    $payment = $_POST['m'] ?? 'Bank transfer';

    if (!in_array($payment, ['Bank transfer', 'E-wallet'], true)) {
        $payment = 'Bank transfer';
    }

    if (
        $name === '' ||
        $email === '' ||
        $phone === '' ||
        trim($_POST['a'] ?? '') === ''
    ) {
        $error = 'Semua data pengiriman wajib diisi.';
    } else {
        $orderCode = '5W-' . strtoupper(substr(base_convert(time(), 10, 36), -6));
        $points = (int)floor($subtotal / 10000);

        $pdo->beginTransaction();

        try {
            // 1. Cek stok semua item sebelum buat order
            foreach ($lines as $x) {
                $col = 'stock_' . strtolower($x['size']);

                $chk = $pdo->prepare("SELECT $col FROM products WHERE id = ? FOR UPDATE");
                $chk->execute([$x['p']['id']]);

                $avail = (int)$chk->fetchColumn();

                if ($avail < $x['qty']) {
                    throw new Exception(
                        "Stok {$x['p']['name']} ukuran {$x['size']} tidak cukup (tersisa $avail)."
                    );
                }
            }

            // 2. Simpan data order
            $insOrder = $pdo->prepare("
                INSERT INTO orders (
                    order_code,
                    user_id,
                    customer_name,
                    customer_email,
                    customer_phone,
                    address,
                    payment_method,
                    total,
                    points_earned,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')
            ");

            $insOrder->execute([
                $orderCode,
                $user['id'] ?? null,
                $name,
                $email,
                $phone,
                $addr,
                $payment,
                $total,
                $points
            ]);

            $orderId = $pdo->lastInsertId();

            // 3. Simpan item order & kurangi stok produk
            $insItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, size, qty, price)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($lines as $x) {
                $insItem->execute([
                    $orderId,
                    $x['p']['id'],
                    $x['size'],
                    $x['qty'],
                    $x['p']['price']
                ]);

                $col = 'stock_' . strtolower($x['size']);

                $upd = $pdo->prepare("UPDATE products SET $col = $col - ? WHERE id = ?");
                $upd->execute([$x['qty'], $x['p']['id']]);
            }

            $pdo->commit();

            $_SESSION['cart'] = [];
            $_SESSION['last_order'] = $orderCode;

            header(
                "Location: payment.php?code=" . urlencode($orderCode) .
                "&email=" . urlencode($email)
            );
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <a class="pill dk" href="cart.php" style="margin-bottom:40px">
        Back <i></i>
    </a>

    <h1 class="big">Checkout</h1>

    <?php if ($user): ?>
        <p class="note">
            Ordering as <b><?= htmlspecialchars($user['name']) ?></b>.
            You’ll earn points with this order.
        </p>
    <?php else: ?>
        <p class="note">
            Checking out as a guest.
            <a href="register.php" style="text-decoration:underline">Join 5 Club</a>
            or
            <a href="login.php" style="text-decoration:underline">sign in</a>
            to earn points.
        </p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p class="err">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form id="co" class="cw" method="POST" action="checkout.php">
        <div class="fields">
            <label>
                Full name
                <input
                    name="n"
                    required
                    autocomplete="name"
                    value="<?= $user ? htmlspecialchars($user['name']) : '' ?>"
                >
            </label>

            <label>
                Email
                <input
                    name="e"
                    type="email"
                    required
                    autocomplete="email"
                    value="<?= $user ? htmlspecialchars($user['email']) : '' ?>"
                >
            </label>

            <label>
                Phone
                <input
                    name="p"
                    type="tel"
                    required
                    autocomplete="tel"
                    value="<?= $user ? htmlspecialchars($user['phone'] ?? '') : '' ?>"
                >
            </label>

            <label>
                Address
                <input
                    name="a"
                    required
                    autocomplete="street-address"
                    value="<?= $user ? htmlspecialchars($user['address'] ?? '') : '' ?>"
                >
            </label>

            <label>
                City
                <input
                    name="c"
                    required
                    value="<?= $user ? htmlspecialchars($user['city'] ?? '') : '' ?>"
                >
            </label>

            <label>
                Postal code
                <input
                    name="z"
                    required
                    inputmode="numeric"
                    pattern="[0-9]{5}"
                    title="5 digits"
                    value="<?= $user ? htmlspecialchars($user['zip'] ?? '') : '' ?>"
                >
            </label>

            <fieldset>
                <legend>Payment</legend>

                <?php foreach (['Bank transfer', 'E-wallet'] as $i => $m): ?>
                    <label class="rad">
                        <input
                            type="radio"
                            name="m"
                            value="<?= $m ?>"
                            <?= $i === 0 ? 'checked' : '' ?>
                        >
                        <?= $m ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </div>

        <aside>
            <?php foreach ($lines as $x): ?>
                <div class="mini">
                    <span>
                        <?= $x['qty'] ?> ×
                        <?= htmlspecialchars($x['p']['name']) ?>
                        (<?= htmlspecialchars($x['size']) ?>)
                    </span>

                    <span><?= rp($x['total']) ?></span>
                </div>
            <?php endforeach; ?>

            <div class="sum">
                <div>
                    <span>Subtotal</span>
                    <span><?= rp($subtotal) ?></span>
                </div>

                <div>
                    <span>Shipping</span>
                    <span><?= $shipping ? rp($shipping) : 'Free' ?></span>
                </div>

                <div class="tot">
                    <span>Total</span>
                    <span><?= rp($total) ?></span>
                </div>
            </div>

            <button
                class="pill dk"
                style="margin-top:24px"
                type="submit"
            >
                Continue to payment <i></i>
            </button>

            <p class="cap" style="color:#555;margin:16px 0 0">
                You will receive payment instructions on the next step.
            </p>
        </aside>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
