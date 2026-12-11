
<?php
require 'config/db.php';

$pageTitle = 'Orders';

$code  = trim($_GET['code'] ?? $_POST['c'] ?? '');
$email = trim($_GET['email'] ?? $_POST['e'] ?? '');

$order = null;
$items = [];
$notFound = false;

if ($code !== '' && $email !== '') {
    $stmt = $pdo->prepare("
        SELECT *
        FROM orders
        WHERE UPPER(order_code) = UPPER(?)
        AND LOWER(customer_email) = LOWER(?)
    ");
    $stmt->execute([$code, $email]);

    $order = $stmt->fetch();

    if ($order) {
        $itStmt = $pdo->prepare("
            SELECT oi.*, p.name, p.image
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $itStmt->execute([$order['id']]);

        $items = $itStmt->fetchAll();
    } else {
        $notFound = true;
    }
}

$stages = [
    ['Paid', 'Payment received'],
    ['Processing', 'Packing your order'],
    ['Shipped', 'On its way to you'],
    ['Completed', 'Delivered'],
];

$stageIndex = 0;

if ($order) {
    $statusMap = [
        'menunggu'   => -1,
        'dibatalkan' => -1,
        'dibayar'    => 0,
        'paid'       => 0,
        'diproses'   => 1,
        'processing' => 1,
        'dikirim'    => 2,
        'shipped'    => 2,
        'selesai'    => 3,
        'completed'  => 3,
    ];

    $stLower = strtolower(trim($order['status'] ?? ''));
    $stageIndex = $statusMap[$stLower] ?? 0;
}

require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <h1 class="big">Orders</h1>

    <div class="cap" style="margin-top:24px">
        Enter your order code and the email used at checkout.
    </div>

    <form class="of" method="GET" action="orders.php">
        <label>
            Order code
            <input
                name="code"
                required
                placeholder="5W-XXXXXX"
                autocomplete="off"
                value="<?= htmlspecialchars($code) ?>"
            >
        </label>

        <label>
            Email
            <input
                name="email"
                type="email"
                required
                autocomplete="email"
                value="<?= htmlspecialchars($email) ?>"
            >
        </label>

        <button class="pill dk" type="submit">
            Check order <i></i>
        </button>
    </form>

    <?php if ($order): ?>
        <?php
            $subtotal = 0;

            foreach ($items as $it) {
                $subtotal += $it['price'] * $it['qty'];
            }

            $shipping = $subtotal >= 500000 ? 0 : 25000;
        ?>

        <div class="ord">
            <?php if (!empty($_GET['paid'])): ?>
                <p class="note" style="background:var(--lime);margin:0 0 28px">
                    <b>Pembayaran berhasil.</b>
                    Terima kasih, pesanan Anda sedang kami siapkan.
                </p>

            <?php elseif (strtolower($order['status']) === 'menunggu'): ?>
                <p class="note" style="background:#FFF3CD;margin:0 0 28px">
                    <b>Menunggu pembayaran.</b>
                    <a
                        href="payment.php?code=<?= urlencode($order['order_code']) ?>&email=<?= urlencode($order['customer_email']) ?>"
                        style="text-decoration:underline"
                    >
                        Lihat instruksi &amp; bayar sekarang
                    </a>
                </p>

            <?php elseif (strtolower($order['status']) === 'dibatalkan'): ?>
                <p class="note" style="background:#F8D7DA;margin:0 0 28px">
                    <b>Pesanan dibatalkan.</b>
                </p>
            <?php endif; ?>

            <div class="top">
                <div>
                    <div class="cap">Order code</div>

                    <h2>
                        <?= htmlspecialchars($order['order_code']) ?>
                    </h2>

                    <div class="cap" style="margin-top:10px;color:#555">
                        <?= date('d M Y, H:i', strtotime($order['created_at'])) ?>
                    </div>
                </div>

                <span class="badge">
                    <?= htmlspecialchars($order['status']) ?>
                </span>
            </div>

            <div class="tl" role="list">
                <?php foreach ($stages as $i => $st): ?>
                    <div
                        class="st <?= $i < $stageIndex ? 'done' : ($i === $stageIndex ? 'now' : '') ?>"
                        role="listitem"
                    >
                        <i>
                            <?= $i < $stageIndex ? '✓' : '' ?>
                        </i>

                        <b><?= $st[0] ?></b>
                        <small><?= $st[1] ?></small>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php foreach ($items as $it): ?>
                <div class="line">
                    <a
                        class="th"
                        href="product.php?id=<?= $it['product_id'] ?>"
                    >
                        <div class="art" style="--bg-c:#E9EEF0;--fg-c:#000">
                            <?php if ($it['image']): ?>
                                <img
                                    src="<?= htmlspecialchars($it['image']) ?>"
                                    alt=""
                                >
                            <?php endif; ?>
                        </div>
                    </a>

                    <div>
                        <h3><?= htmlspecialchars($it['name']) ?></h3>

                        <div class="cap">
                            Size <?= htmlspecialchars($it['size']) ?>
                            · Qty <?= $it['qty'] ?>
                        </div>
                    </div>

                    <div class="lt">
                        <?= rp($it['price'] * $it['qty']) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="sum" style="margin-top:24px">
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
                    <span><?= rp($order['total']) ?></span>
                </div>
            </div>

            <p style="margin:24px 0 0;color:#444">
                Ship to <?= htmlspecialchars($order['address']) ?>
                · Payment: <?= htmlspecialchars($order['payment_method']) ?>
            </p>
        </div>

    <?php elseif ($notFound): ?>
        <p style="margin:0">
            We couldn’t find an order with that code and email.
        </p>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
