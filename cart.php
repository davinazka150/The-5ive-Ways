<?php
require 'config/db.php';
$pageTitle = 'Cart';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['index'])) {
    $idx = (int)$_POST['index'];
    $act = $_POST['action'];

    if (isset($_SESSION['cart'][$idx])) {
        if ($act === 'inc') {
            $_SESSION['cart'][$idx]['qty']++;
        } elseif ($act === 'dec') {
            $_SESSION['cart'][$idx]['qty']--;
            if ($_SESSION['cart'][$idx]['qty'] < 1) {
                array_splice($_SESSION['cart'], $idx, 1);
            }
        } elseif ($act === 'rm') {
            array_splice($_SESSION['cart'], $idx, 1);
        }
    }
    header("Location: cart.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$lines = [];
$subtotal = 0;

if ($cart) {
    $ids = array_unique(array_column($cart, 'id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $prodMap = [];
    foreach ($stmt->fetchAll() as $row) {
        $prodMap[$row['id']] = $row;
    }

    foreach ($cart as $i => $c) {
        if (isset($prodMap[$c['id']])) {
            $p = $prodMap[$c['id']];
            $lineTotal = $p['price'] * $c['qty'];
            $subtotal += $lineTotal;
            $lines[] = ['index' => $i, 'p' => $p, 'size' => $c['size'], 'qty' => $c['qty'], 'total' => $lineTotal];
        }
    }
}

$shipping = ($subtotal > 0 && $subtotal < 500000) ? 25000 : 0;
$total = $subtotal + $shipping;

require 'includes/header.php';
?>

<div class="page wrap" style="padding-top:175px;padding-bottom:110px">
    <div style="position:relative">
        <a class="back cap" href="catalog.php" style="position:absolute; top:-36px; left:0; margin:0">← Back</a>
    </div>
    <h1 class="big">Cart</h1>

    <?php if ($lines): ?>
        <div class="cw">
            <div>
                <?php foreach ($lines as $x): ?>
                    <div class="line">
                        <a class="th" href="product.php?id=<?= $x['p']['id'] ?>">
                            <div class="art" style="--bg-c:#E9EEF0;--fg-c:#000">
                                <?php if ($x['p']['image']): ?>
                                    <img src="<?= htmlspecialchars($x['p']['image']) ?>" alt="">
                                <?php endif; ?>
                            </div>
                        </a>
                        <div>
                            <h3><?= htmlspecialchars($x['p']['name']) ?></h3>
                            <div class="cap">Size <?= htmlspecialchars($x['size']) ?></div>
                            <form method="POST" action="cart.php" class="qty">
                                <input type="hidden" name="index" value="<?= $x['index'] ?>">
                                <button type="submit" name="action" value="dec" aria-label="Decrease quantity">−</button>
                                <b><?= $x['qty'] ?></b>
                                <button type="submit" name="action" value="inc" aria-label="Increase quantity">+</button>
                            </form>
                        </div>
                        <div class="lt">
                            <?= rp($x['total']) ?>
                            <form method="POST" action="cart.php">
                                <input type="hidden" name="index" value="<?= $x['index'] ?>">
                                <button class="rm" type="submit" name="action" value="rm">Remove</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <aside>
                <div class="sum">
                    <div><span>Subtotal</span><span><?= rp($subtotal) ?></span></div>
                    <div><span>Shipping</span><span><?= $shipping ? rp($shipping) : 'Free' ?></span></div>
                    <div class="tot"><span>Total</span><span><?= rp($total) ?></span></div>
                    <p class="cap" style="color:#555;margin:12px 0 0">Free shipping over Rp 500.000</p>
                </div>
                <a class="pill dk" href="checkout.php" style="margin-top:24px">Checkout <i></i></a>
            </aside>
        </div>
    <?php else: ?>
        <p style="margin:40px 0">Your cart is empty. Pick something from the catalog.</p>
        <a class="pill dk" href="catalog.php">Browse catalog <i></i></a>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>