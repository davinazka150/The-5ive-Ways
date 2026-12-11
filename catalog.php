
<?php
require 'config/db.php';

$pageTitle = 'Catalog';

$way = $_GET['way'] ?? '';
$q   = trim($_GET['q'] ?? '');

$validWays = ['everyday', 'street', 'work', 'move', 'night'];

if (!in_array($way, $validWays, true)) {
    $way = '';
}

$sql = "SELECT * FROM products WHERE status = 'aktif'";
$params = [];

if ($way !== '') {
    $sql .= " AND way = ?";
    $params[] = $way;
}

if ($q !== '') {
    $sql .= " AND (name LIKE ? OR way LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll();

require 'includes/header.php';
?>

<script>
    document.body.classList.add('gl-page', 'no-reveal');
</script>

<div class="page wrap">
    <div class="head">
        <h1 class="big">Catalog</h1>

        <div class="cap" id="cnt">
            <?= count($products) ?> pieces. Tap one for sizes and ordering.
        </div>
    </div>

    <form class="sb" method="GET" action="catalog.php" role="search">
        <?php if ($way): ?>
            <input
                type="hidden"
                name="way"
                value="<?= htmlspecialchars($way) ?>"
            >
        <?php endif; ?>

        <input
            id="sq"
            name="q"
            type="search"
            placeholder="Search pieces or categories"
            aria-label="Search pieces"
            value="<?= htmlspecialchars($q) ?>"
            autocomplete="off"
        >
    </form>

    <div class="filters">
        <a
            class="pill <?= $way === '' ? 'on' : '' ?>"
            href="catalog.php<?= $q ? '?q=' . urlencode($q) : '' ?>"
        >
            All
        </a>

        <?php foreach ($validWays as $w): ?>
            <a
                class="pill <?= $way === $w ? 'on' : '' ?>"
                href="catalog.php?way=<?= $w ?><?= $q ? '&q=' . urlencode($q) : '' ?>"
            >
                <?= ucfirst($w) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div
        class="cgrid"
        id="cg"
        style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));padding-bottom:110px"
    >
        <?php if ($products): ?>
            <?php foreach ($products as $p): ?>
                <a class="card" href="product.php?id=<?= $p['id'] ?>">
                    <div class="art" style="--bg-c:#E9EEF0;--fg-c:#000">
                        <?php if ($p['image']): ?>
                            <img
                                src="<?= htmlspecialchars($p['image']) ?>"
                                alt="<?= htmlspecialchars($p['name']) ?>"
                                loading="lazy"
                            >
                        <?php endif; ?>

                        <span>
                            <?= htmlspecialchars($p['name']) ?>
                        </span>
                    </div>

                    <div class="meta cap">
                        <?= ucfirst($p['way']) ?>
                    </div>

                    <h3>
                        <?= htmlspecialchars($p['name']) ?>
                        <span class="price">
                            <?= rp($p['price']) ?>
                        </span>
                    </h3>
                </a>
            <?php endforeach; ?>

        <?php else: ?>
            <p style="grid-column:1/-1;margin:0">
                No pieces match “<?= htmlspecialchars($q) ?>”.
                <a href="catalog.php" style="text-decoration:underline">
                    Clear filters
                </a>
            </p>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/catalog-warp.js"></script>

<?php require 'includes/footer.php'; ?>
