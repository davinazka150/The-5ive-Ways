<?php
require 'config/db.php';
$pageTitle = 'About';

$ways = [
    ['Everyday', 'Basics that go with everything.'],
    ['Street',   'Loose cuts, utility details.'],
    ['Work',     'Sharp enough for the office.'],
    ['Move',     'Light fabric that keeps up.'],
    ['Night',    'Satin and structure after dark.'],
];

$teamPos = [[46.4, 11.8], [9.6, 31.3], [73.8, 36.4], [21.8, 76.9], [70.7, 73.7]];
$teamImgs = [
    'assets/img/team/member-1.jpg',
    'assets/img/team/member-2.jpg',
    'assets/img/team/member-3.jpg',
    'assets/img/team/member-4.jpg',
    'assets/img/team/member-5.jpg',
];

require 'includes/header.php';
?>

<div class="ab">
    <div class="page wrap">
        <h1 class="big">One label,<br>five ways</h1>
        <div class="grid2" style="margin:70px 0 110px">
            <p style="font-size:26px;letter-spacing:-.02em;line-height:1.25;margin:0">We make clothes for people who change gears all day. Same wardrobe, different moments.</p>
            <p style="margin:0;max-width:30em">The 5ive Ways started with a simple question: why own five wardrobes when one good one can do it all? Every piece is cut to move between the five ways we dress.</p>
        </div>
    </div>
</div>

<div class="dark">
    <section class="wrap" style="padding-bottom:40px">
        <?php foreach ($ways as $w): ?>
            <div class="wl">
                <h3><?= $w[0] ?></h3>
                <p><?= $w[1] ?></p>
            </div>
        <?php endforeach; ?>
    </section>

    <div class="meet">
        <?php foreach ($teamPos as $i => $pos): ?>
            <div class="ph" style="left:<?= $pos[0] ?>%;top:<?= $pos[1] ?>%">
                <img src="<?= $teamImgs[$i] ?>" alt="Team member <?= $i + 1 ?>">
            </div>
        <?php endforeach; ?>

        <img class="ms" src="assets/v3_variasi_per_lengan.png" alt="" aria-hidden="true">

        <div class="mc">
            <div class="cap">Meet</div>
            <h2>The 5ive</h2>
            <a class="pill wh" href="catalog.php">Start shopping</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>