<?php
require 'config/db.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    header("Location: catalog.php");
    exit;
}

$added = false;
$errorMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $size = $_POST['size'] ?? 'M';
    if (!in_array($size, ['XS', 'S', 'M', 'L', 'XL'], true)) {
        $size = 'M';
    }

    $stockCol = 'stock_' . strtolower($size);
    $avail = (int)($p[$stockCol] ?? 0);

    if ($avail <= 0) {
        $errorMsg = "Maaf, stok ukuran $size sedang habis.";
    } else {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] === $p['id'] && $item['size'] === $size) {
                $item['qty']++;
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            $_SESSION['cart'][] = [
                'id'   => $p['id'],
                'size' => $size,
                'qty'  => 1
            ];
        }
        $added = true;
    }
}

// Ambil 4 produk terkait
$relStmt = $pdo->prepare("SELECT * FROM products WHERE id != ? AND status = 'aktif' ORDER BY (way = ?) DESC, id ASC LIMIT 4");
$relStmt->execute([$p['id'], $p['way']]);
$related = $relStmt->fetchAll();

$pageTitle = $p['name'];
require 'includes/header.php';
?>

<div class="page wrap">
    <a class="back" href="catalog.php?way=<?= urlencode($p['way']) ?>">← Back to <?= ucfirst($p['way']) ?></a>

    <div class="pd">
        <div class="art" style="--bg-c:#E9EEF0;--fg-c:#000">
            <?php if ($p['image']): ?>
                <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
            <?php endif; ?>
            <span><?= htmlspecialchars($p['name']) ?></span>
        </div>

        <div>
            <div class="cap"><?= ucfirst($p['way']) ?></div>
            <h1><?= htmlspecialchars($p['name']) ?></h1>
            <div class="price"><?= rp($p['price']) ?></div>
            <p style="max-width:28em"><?= htmlspecialchars($p['description']) ?></p>

            <form method="POST" action="product.php?id=<?= $p['id'] ?>">
                <input type="hidden" name="size" id="selected-size" value="M">
                <div class="cap">Size</div>
                <div class="sizes" role="group" aria-label="Size">
                    <?php foreach (['XS', 'S', 'M', 'L', 'XL'] as $s): 
                        $stk = (int)($p['stock_' . strtolower($s)] ?? 0);
                    ?>
                        <button type="button" class="size-btn" data-size="<?= $s ?>" 
                            aria-pressed="<?= $s === 'M' && $stk > 0 ? 'true' : 'false' ?>"
                            <?= $stk <= 0 ? 'disabled style="opacity:0.35;cursor:not-allowed;text-decoration:line-through;" title="Stok habis"' : '' ?>>
                            <?= $s ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php if ($errorMsg): ?>
                    <p class="err" style="margin:0 0 16px"><?= htmlspecialchars($errorMsg) ?></p>
                <?php endif; ?>
                <button class="pill bk" type="submit">Add to cart <i></i></button>
                <?php if ($added): ?>
                    <span role="status" style="margin-left:20px">Added · <a href="cart.php" style="text-decoration:underline">View cart</a></span>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <section style="padding-bottom:110px">
        <h2 class="mid" style="margin-bottom:40px">You may also like</h2>
        <div class="grid4">
            <?php foreach ($related as $r): ?>
                <a class="card" href="product.php?id=<?= $r['id'] ?>">
                    <div class="art" style="--bg-c:#E9EEF0;--fg-c:#000">
                        <?php if ($r['image']): ?>
                            <img src="<?= htmlspecialchars($r['image']) ?>" alt="<?= htmlspecialchars($r['name']) ?>" loading="lazy">
                        <?php endif; ?>
                        <span><?= htmlspecialchars($r['name']) ?></span>
                    </div>
                    <div class="meta cap"><?= ucfirst($r['way']) ?></div>
                    <h3><?= htmlspecialchars($r['name']) ?><span class="price"><?= rp($r['price']) ?></span></h3>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<script>
document.querySelectorAll('.size-btn').forEach(btn => {
    btn.onclick = () => {
        document.getElementById('selected-size').value = btn.dataset.size;
        document.querySelectorAll('.size-btn').forEach(b => b.setAttribute('aria-pressed', b === btn));
    };
});
</script>

<?php require 'includes/footer.php'; ?>