<?php
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'];
    }
}
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — The 5ive Ways' : 'The 5ive Ways' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= trim((!empty($isSky) ? 'sky ' : '') . ($bodyClass ?? '')) ?>">
<header>
    <a class="logo" id="logo" href="index.php" aria-label="The 5ive Ways, home">
        <img src="assets/5-WAY.png" alt="The 5ive Ways">
    </a>
    <div class="nav">
        <a class="pill hb ci" href="cart.php" aria-label="Cart">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 4h2l2.2 10.2a1 1 0 0 0 1 .8h8.6a1 1 0 0 0 1-.8L20 8H6"/>
                <circle cx="9" cy="19" r="1.3"/><circle cx="17" cy="19" r="1.3"/>
            </svg>
            <span id="cc" class="cb" <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span>
        </a>
        <a class="pill hb dk hu" id="hu" href="<?= $user ? 'account.php' : 'register.php' ?>">
            <?= $user ? htmlspecialchars(explode(' ', $user['name'])[0]) : 'Join <b>5</b> Club' ?>
        </a>
        <button class="pill hb" id="mb" aria-expanded="false">Menu <i></i></button>
    </div>
</header>

<nav id="menu" aria-label="Main menu">
    <button class="pill x" id="mx">Close</button>
    <a href="index.php">Home</a>
    <a href="catalog.php">Catalog</a>
    <a href="about.php">About</a>
    <a href="orders.php">Orders</a>
</nav>
<main id="app">