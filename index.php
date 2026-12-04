<?php
require 'config/db.php';
$pageTitle = 'Home';

// Ambil 4 featured pieces (id 1, 4, 5, 9 sesuai template HTML awal)
$stmt = $pdo->query("SELECT * FROM products WHERE id IN (1, 4, 5, 9) ORDER BY FIELD(id, 1, 4, 5, 9)");
$featured = $stmt->fetchAll();

$ways = [
    ['k' => 'everyday', 'n' => 'Everyday', 'd' => 'Basics that go with everything.'],
    ['k' => 'street',   'n' => 'Street',   'd' => 'Loose cuts, utility details.'],
    ['k' => 'work',     'n' => 'Work',     'd' => 'Sharp enough for the office.'],
    ['k' => 'move',     'n' => 'Move',     'd' => 'Light fabric that keeps up.'],
    ['k' => 'night',    'n' => 'Night',    'd' => 'Satin and structure after dark.'],
];

require 'includes/header.php';
?>

<div class="hf">
    <div class="hero wrap">
        <svg class="arc" viewBox="0 0 700 700" fill="none" aria-hidden="true">
            <path d="M-20 60C260 120 520 300 590 700" stroke="#7B3243" stroke-width="44"/>
        </svg>
        <svg class="arc" viewBox="0 0 700 700" fill="none" aria-hidden="true">
            <path d="M-20 60C260 120 520 300 590 700" stroke="#7B3243" stroke-width="44"/>
        </svg>
        <img class="star" src="assets/strokee.png" alt="" aria-hidden="true">
        <h1 class="big">
            <span><b style="padding-left:12vw">Five ways</b></span>
            <span><b>to wear it all</b></span>
        </h1>
        <div class="hero-row">
            <div>
                <div class="art wide" style="--bg-c:#E9EEF0">
                    <!-- Ganti dengan <img src="assets/img/hero.jpg"> jika sudah ada fotonya -->
                    <div class="art wide" style="--bg-c:#E9EEF0">
                     <img src="assets/img/hero.jpg" alt="The 5ive Ways lookbook">
                    </div>
                </div>
            </div>
            <div>
                <p>The 5ive Ways is a clothing label built around five ways of getting dressed: everyday, street, work, move and night. One catalog, every day covered.</p>
                <a class="pill wh" href="catalog.php">Shop the catalog <i></i></a>
            </div>
        </div>
    </div>

    <section class="wrap">
        <div class="head">
            <h2 class="mid">Featured pieces</h2>
            <div class="cap">New this season, one from each way of dressing.</div>
        </div>
        <div class="grid4">
            <?php foreach ($featured as $p): ?>
                <a class="card" href="product.php?id=<?= $p['id'] ?>">
                    <div class="art" style="--bg-c:#E9EEF0;--fg-c:#000">
                        <?php if ($p['image']): ?>
                            <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                        <?php endif; ?>
                        <span><?= htmlspecialchars($p['name']) ?></span>
                    </div>
                    <div class="meta cap"><?= ucfirst($p['way']) ?></div>
                    <h3><?= htmlspecialchars($p['name']) ?><span class="price"><?= rp($p['price']) ?></span></h3>
                </a>
            <?php endforeach; ?>
        </div>
        <a class="more" href="catalog.php">See more ↗</a>
    </section>
</div>

<div class="ways">
    <svg class="sw" viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-20 200C200 160 420 120 1020 20" stroke="#E7DBCC" stroke-width="40" fill="none"/>
    </svg>
    <section class="wrap" style="padding-top:200px">
        <h2 class="mid">The five ways</h2>
        <div class="wcards">
            <?php foreach ($ways as $i => $w): ?>
                <a class="wc" href="catalog.php?way=<?= $w['k'] ?>">
                    <div class="n"><?= $i + 1 ?></div>
                    <div>
                        <h3><?= $w['n'] ?></h3>
                        <p><?= $w['d'] ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<div class="cta">
    <div class="cap">Not sure where to start?</div>
    <h2 class="big">Find your way</h2>
    <a class="pill wh" href="about.php">About us</a>
</div>
<div class="pat" id="pat-wrap">
    <canvas id="pat-canvas"></canvas>
</div>

<?php require 'includes/footer.php'; ?>