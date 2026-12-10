<?php
require 'config/db.php';
$pageTitle = 'Payment';

// Batas waktu bayar (jam). Lewat dari ini pesanan otomatis dibatalkan.
const PAY_WINDOW_HOURS = 24;

// Data tujuan pembayaran. GANTI dengan rekening / nomor e-wallet asli toko.
$payTargets = [
    'Bank transfer' => ['Bank BCA', '123 456 7890', 'a.n. The 5ive Ways'],
    'E-wallet'      => ['GoPay / OVO / DANA', '0812 0000 0000', 'a.n. The 5ive Ways'],
];

function loadOrder(PDO $pdo, string $code, string $email) {
    if ($code === '' || $email === '') return null;
    $stmt = $pdo->prepare("
        SELECT *, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
        FROM orders
        WHERE UPPER(order_code) = UPPER(?) AND LOWER(customer_email) = LOWER(?)
        LIMIT 1
    ");
    $stmt->execute([$code, $email]);
    return $stmt->fetch() ?: null;
}

// Pembayaran sukses -> status jadi 'dibayar' (hanya jika masih 'menunggu')
function markPaid(PDO $pdo, int $orderId): bool {
    $st = $pdo->prepare("UPDATE orders SET status = 'dibayar' WHERE id = ? AND status = 'menunggu'");
    $st->execute([$orderId]);
    return $st->rowCount() > 0;
}

// Pembayaran gagal / kedaluwarsa -> batalkan pesanan & kembalikan stok
function cancelAndRestock(PDO $pdo, int $orderId): bool {
    $sizes = ['xs', 's', 'm', 'l', 'xl'];
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
        $st->execute([$orderId]);
        if ($st->fetchColumn() !== 'menunggu') {
            $pdo->rollBack();
            return false;
        }
        $it = $pdo->prepare("SELECT product_id, size, qty FROM order_items WHERE order_id = ?");
        $it->execute([$orderId]);
        foreach ($it->fetchAll() as $row) {
            $s = strtolower($row['size']);
            if (!in_array($s, $sizes, true)) continue;
            $col = 'stock_' . $s;
            $up = $pdo->prepare("UPDATE products SET $col = $col + ? WHERE id = ?");
            $up->execute([$row['qty'], $row['product_id']]);
        }
        $pdo->prepare("UPDATE orders SET status = 'dibatalkan' WHERE id = ?")->execute([$orderId]);
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

$code  = trim($_GET['code'] ?? $_POST['code'] ?? '');
$email = trim($_GET['email'] ?? $_POST['email'] ?? '');
$order = loadOrder($pdo, $code, $email);
$window = PAY_WINDOW_HOURS * 3600;

// Proses hasil pembayaran (tombol di halaman instruksi)
if ($order && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($order['status'] === 'menunggu') {
        $action = $_POST['action'] ?? '';
        if ((int)$order['age'] > $window) {
            cancelAndRestock($pdo, (int)$order['id']);
        } elseif ($action === 'success') {
            markPaid($pdo, (int)$order['id']);
        } elseif ($action === 'fail') {
            cancelAndRestock($pdo, (int)$order['id']);
        }
    }
    header('Location: payment.php?code=' . urlencode($order['order_code']) . '&email=' . urlencode($email));
    exit;
}

// Kedaluwarsa: pesanan menunggu yang lewat batas waktu dibatalkan otomatis
if ($order && $order['status'] === 'menunggu' && (int)$order['age'] > $window) {
    cancelAndRestock($pdo, (int)$order['id']);
    $order = loadOrder($pdo, $code, $email);
}

$status = $order ? strtolower(trim($order['status'])) : '';
$paidStatuses = ['dibayar', 'diproses', 'dikirim', 'selesai'];
$trackUrl = $order
    ? 'orders.php?code=' . urlencode($order['order_code']) . '&email=' . urlencode($email)
    : 'orders.php';

require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <h1 class="big">Payment</h1>

    <?php if (!$order): ?>
        <p style="margin-top:32px">We couldn’t find that order. <a href="orders.php" style="text-decoration:underline">Check your order</a>.</p>

    <?php elseif ($status === 'menunggu'): ?>
        <?php
            $target = $payTargets[$order['payment_method']] ?? [$order['payment_method'], '-', ''];
            $deadline = strtotime($order['created_at']) + $window;
        ?>
        <div class="cap" style="margin-top:24px">Order saved. Complete your payment to confirm it.</div>

        <div class="ord" style="margin-top:40px">
            <div class="top">
                <div>
                    <div class="cap">Order code</div>
                    <h2><?= htmlspecialchars($order['order_code']) ?></h2>
                    <div class="cap" style="margin-top:10px;color:#555">Pay before <?= date('d M Y, H:i', $deadline) ?></div>
                </div>
                <span class="badge" style="background:#FFF3CD">Waiting for payment</span>
            </div>

            <div class="sum" style="margin-top:32px">
                <div><span>Method</span><span><?= htmlspecialchars($order['payment_method']) ?></span></div>
                <div><span><?= htmlspecialchars($target[0]) ?></span><span><?= htmlspecialchars($target[1]) ?></span></div>
                <?php if ($target[2] !== ''): ?>
                    <div><span>Account name</span><span><?= htmlspecialchars($target[2]) ?></span></div>
                <?php endif; ?>
                <div><span>Reference</span><span><?= htmlspecialchars($order['order_code']) ?></span></div>
                <div class="tot"><span>Amount to pay</span><span><?= rp($order['total']) ?></span></div>
            </div>

            <form method="POST" action="payment.php" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:32px">
                <input type="hidden" name="code" value="<?= htmlspecialchars($order['order_code']) ?>">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <button class="pill dk" type="submit" name="action" value="success">I’ve paid <i></i></button>
                <button class="pill" type="submit" name="action" value="fail">Simulate failed payment</button>
            </form>
            <p class="cap" style="color:#555;margin:20px 0 0">Demo mode: no real money moves. The two buttons stand in for the result that a payment provider would send.</p>
        </div>

    <?php elseif (in_array($status, $paidStatuses, true)): ?>
        <div class="ord" style="margin-top:40px">
            <div class="top">
                <div>
                    <div class="cap">Order code</div>
                    <h2><?= htmlspecialchars($order['order_code']) ?></h2>
                </div>
                <span class="badge">Payment received</span>
            </div>
            <p style="margin:28px 0 0">Thank you. We got your payment of <b><?= rp($order['total']) ?></b> via <?= htmlspecialchars($order['payment_method']) ?>. We’ll start packing your order next.</p>
            <div class="btns" style="margin-top:28px">
                <a class="pill dk" href="<?= htmlspecialchars($trackUrl) ?>">Track order <i></i></a>
                <a class="pill" href="catalog.php">Keep shopping</a>
            </div>
        </div>

    <?php else: ?>
        <div class="ord" style="margin-top:40px">
            <div class="top">
                <div>
                    <div class="cap">Order code</div>
                    <h2><?= htmlspecialchars($order['order_code']) ?></h2>
                </div>
                <span class="badge" style="background:#F8D7DA">Payment failed</span>
            </div>
            <p style="margin:28px 0 0">Your payment didn’t go through, so this order was cancelled and the items went back to stock. You haven’t been charged. You can place a new order any time.</p>
            <div class="btns" style="margin-top:28px">
                <a class="pill dk" href="catalog.php">Back to catalog <i></i></a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>