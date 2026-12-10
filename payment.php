<?php
require 'config/db.php';

/*
 * Alur (sesuai activity diagram):
 * Checkout -> order dibuat (status "menunggu") -> Instruksi pembayaran
 * -> Customer melakukan pembayaran -> Bayar sukses?
 *      Ya    : terima hasil bayar -> update status pesanan -> tampilkan status pembayaran
 *      Tidak : tampilkan informasi bayar gagal
 *
 * Catatan: belum ada payment gateway sungguhan, jadi hasil pembayaran
 * disimulasikan lewat dua tombol (sukses / gagal).
 * Untuk produksi, ganti blok "terima hasil bayar" dengan callback/webhook gateway.
 */

$code  = trim($_GET['code'] ?? $_POST['code'] ?? '');
$email = trim($_GET['email'] ?? $_POST['email'] ?? '');

$order = null;
if ($code !== '' && $email !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE UPPER(order_code) = UPPER(?) AND LOWER(customer_email) = LOWER(?)");
    $stmt->execute([$code, $email]);
    $order = $stmt->fetch();
}
if (!$order) {
    $pageTitle = 'Payment';
    require 'includes/header.php';
    echo '<div class="page wrap" style="padding-bottom:110px"><h1 class="big">Payment</h1><p style="margin-top:32px">Pesanan tidak ditemukan. <a href="orders.php" style="text-decoration:underline">Cek pesanan</a></p></div>';
    require 'includes/footer.php';
    exit;
}

$self = 'payment.php?code=' . urlencode($order['order_code']) . '&email=' . urlencode($order['customer_email']);
$ordersUrl = 'orders.php?code=' . urlencode($order['order_code']) . '&email=' . urlencode($order['customer_email']);

// Sudah dibayar / diproses dst -> langsung tampilkan status
if ($order['status'] !== 'menunggu' && $order['status'] !== 'dibatalkan') {
    header("Location: $ordersUrl");
    exit;
}

$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order['status'] === 'menunggu') {
    $action = $_POST['action'] ?? '';

    if ($action === 'pay_success') {
        // Terima hasil bayar -> update status pesanan
        $upd = $pdo->prepare("UPDATE orders SET status = 'dibayar' WHERE id = ? AND status = 'menunggu'");
        $upd->execute([$order['id']]);
        header("Location: $ordersUrl&paid=1");
        exit;
    }

    if ($action === 'pay_failed') {
        // Informasi bayar gagal (pesanan tetap menunggu, bisa dicoba lagi)
        $failed = true;
    }

    if ($action === 'cancel') {
        // Batalkan pesanan & kembalikan stok
        $pdo->beginTransaction();
        try {
            $it = $pdo->prepare("SELECT product_id, size, qty FROM order_items WHERE order_id = ?");
            $it->execute([$order['id']]);
            foreach ($it->fetchAll() as $row) {
                $col = 'stock_' . strtolower($row['size']);
                if (!in_array($col, ['stock_xs', 'stock_s', 'stock_m', 'stock_l', 'stock_xl'], true)) continue;
                $pdo->prepare("UPDATE products SET $col = $col + ? WHERE id = ?")->execute([$row['qty'], $row['product_id']]);
            }
            $pdo->prepare("UPDATE orders SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'")->execute([$order['id']]);
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
        header("Location: $ordersUrl");
        exit;
    }
}

// Instruksi pembayaran
$isBank = $order['payment_method'] === 'Bank transfer';
$payNo  = $isBank
    ? '8808 ' . substr(str_pad($order['id'], 4, '0', STR_PAD_LEFT), -4) . ' ' . substr(preg_replace('/\D/', '', $order['customer_phone']) . '0000', 0, 4)
    : '0812 5555 ' . str_pad($order['id'] % 10000, 4, '0', STR_PAD_LEFT);

$pageTitle = 'Payment';
require 'includes/header.php';
?>

<div class="page wrap" style="padding-bottom:110px">
    <h1 class="big">Payment</h1>

    <?php if ($failed): ?>
        <p class="note" role="alert" style="background:#F8D7DA;color:#721C24"><b>Pembayaran gagal.</b> Pembayaran belum berhasil diproses. Silakan coba lagi atau batalkan pesanan.</p>
    <?php endif; ?>

    <?php if ($order['status'] === 'dibatalkan'): ?>
        <p class="note">Pesanan <b><?= htmlspecialchars($order['order_code']) ?></b> sudah dibatalkan.</p>
        <a class="pill dk" href="catalog.php" style="margin-top:32px">Back to catalog <i></i></a>
    <?php else: ?>
        <div class="cw">
            <div>
                <div class="ord">
                    <div class="top">
                        <div>
                            <div class="cap">Order code</div>
                            <h2><?= htmlspecialchars($order['order_code']) ?></h2>
                        </div>
                        <span class="badge" style="background:#FFF3CD">Menunggu pembayaran</span>
                    </div>

                    <h3 style="font-weight:400;font-size:28px;letter-spacing:-.03em;margin:36px 0 12px">Instruksi pembayaran</h3>
                    <p style="margin:0 0 20px;color:#444">Metode: <b><?= htmlspecialchars($order['payment_method']) ?></b></p>

                    <div class="note" style="background:var(--lav);margin:0">
                        <div class="cap"><?= $isBank ? 'Nomor Virtual Account' : 'Nomor e-wallet tujuan' ?></div>
                        <div style="font-size:clamp(28px,4vw,44px);letter-spacing:-.02em;margin:6px 0 14px"><?= htmlspecialchars($payNo) ?></div>
                        <div class="cap">Jumlah yang harus dibayar</div>
                        <div style="font-size:clamp(28px,4vw,44px);letter-spacing:-.02em;margin-top:6px"><?= rp($order['total']) ?></div>
                    </div>

                    <ol style="margin:24px 0 0;padding-left:22px;color:#444;line-height:1.7">
                        <?php if ($isBank): ?>
                            <li>Buka aplikasi m-banking atau ATM bank Anda.</li>
                            <li>Pilih transfer ke Virtual Account dan masukkan nomor di atas.</li>
                            <li>Pastikan nominal sesuai, lalu selesaikan pembayaran.</li>
                        <?php else: ?>
                            <li>Buka aplikasi e-wallet Anda (GoPay, OVO, DANA, dll).</li>
                            <li>Kirim ke nomor di atas dengan nominal yang sesuai.</li>
                            <li>Selesaikan pembayaran di aplikasi.</li>
                        <?php endif; ?>
                        <li>Setelah membayar, tekan tombol konfirmasi di bawah.</li>
                    </ol>
                </div>
            </div>

            <aside>
                <h3 style="font-weight:400;font-size:24px;letter-spacing:-.02em;margin:0 0 6px">Konfirmasi pembayaran</h3>
                <p class="cap" style="color:#555;margin:0 0 20px">Mode demo: belum terhubung ke payment gateway, pilih hasil pembayaran untuk simulasi.</p>

                <form method="POST" action="payment.php" style="display:grid;gap:12px">
                    <input type="hidden" name="code" value="<?= htmlspecialchars($order['order_code']) ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($order['customer_email']) ?>">
                    <button class="pill dk" type="submit" name="action" value="pay_success" style="justify-content:space-between">Saya sudah bayar <i></i></button>
                    <button class="pill" type="submit" name="action" value="pay_failed" style="justify-content:space-between">Simulasi bayar gagal <i></i></button>
                    <button class="pill" type="submit" name="action" value="cancel" style="justify-content:space-between;background:#F8D7DA;color:#721C24" onclick="return confirm('Batalkan pesanan ini?')">Batalkan pesanan <i></i></button>
                </form>

                <div class="sum" style="margin-top:24px">
                    <div class="tot"><span>Total</span><span><?= rp($order['total']) ?></span></div>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
