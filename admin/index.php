<?php
require_once 'auth.php';
require_once '../config/db.php'; // Sesuaikan dengan path file koneksi PDO kamu

// 1. Total Pendapatan (dari pesanan yang tidak dibatalkan)
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'dibatalkan'")->fetchColumn();

// 2. Total Pesanan
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

// 3. Perlu Tindakan (sudah dibayar atau diproses)
$needAction = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('dibayar', 'diproses')")->fetchColumn();

// 4. Total Member 5 Club
$totalMembers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();

// 5. Penjualan per Way
$ways = ['Everyday', 'Street', 'Work', 'Move', 'Night'];
$waySales = array_fill_keys($ways, 0);

$stmtWay = $pdo->query("
    SELECT p.way, COALESCE(SUM(oi.qty * oi.price), 0) AS total_way
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status != 'dibatalkan'
    GROUP BY p.way
");
foreach ($stmtWay->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $wayKey = ucfirst(strtolower(trim($row['way'])));
    if (isset($waySales[$wayKey])) {
        $waySales[$wayKey] = (float)$row['total_way'];
    }
}
$maxWaySale = max($waySales) ?: 1;

// 6. Top 5 Produk Terlaris
$topProducts = $pdo->query("
    SELECT p.name, COALESCE(SUM(oi.qty), 0) AS sold
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    GROUP BY p.id, p.name
    ORDER BY sold DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// 7. 5 Pesanan Terbaru
$recentOrders = $pdo->query("
    SELECT o.id, o.order_code, o.created_at, o.total, o.status, 
       COALESCE(o.customer_name, u.name) AS customer_name, 
       COALESCE(o.customer_email, u.email) AS customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
     LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — The 5ive Ways</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<aside class="sidebar">
    <div>
        <div class="brand-box">
            <p class="brand-title">The 5ive Ways</p>
            <div class="brand-sub">Admin</div>
        </div>
        <nav class="nav-list">
            <a href="index.php" class="nav-item active">Dashboard <span class="nav-dot"></span></a>
            <a href="orders.php" class="nav-item">Pesanan <span class="nav-dot"></span></a>
            <a href="products.php" class="nav-item">Produk <span class="nav-dot"></span></a>
            <a href="members.php" class="nav-item">Member <span class="nav-dot"></span></a>
        </nav>
    </div>

    <div class="sidebar-footer">
        <a href="../index.php" class="btn-pill btn-outline">Lihat Toko <span class="nav-dot"></span></a>
        <a href="logout.php" class="btn-pill btn-dark">Keluar <span class="nav-dot"></span></a>
        <div class="admin-email"><?= htmlspecialchars($_SESSION['admin_email']) ?></div>
    </div>
</aside>

<main class="main">
    <div class="breadcrumb">Admin / Dashboard</div>
    <div class="page-header">
        <h1 class="page-title">Dashboard</h1>
    </div>

    <div class="kpi-grid">
        <div class="card">
            <div class="kpi-label">Pendapatan</div>
            <div class="kpi-value"><?= rupiah($totalRevenue) ?></div>
            <div class="kpi-sub">Total transaksi aktif</div>
        </div>
        <div class="card">
            <div class="kpi-label">Pesanan</div>
            <div class="kpi-value"><?= (int)$totalOrders ?></div>
            <div class="kpi-sub">Semua pesanan masuk</div>
        </div>
        <div class="card card-maroon">
            <div class="kpi-label">Perlu Tindakan</div>
            <div class="kpi-value"><?= (int)$needAction ?></div>
            <div class="kpi-sub">Menunggu &amp; diproses</div>
        </div>
        <div class="card">
            <div class="kpi-label">Member 5 Club</div>
            <div class="kpi-value"><?= (int)$totalMembers ?></div>
            <div class="kpi-sub">Akun terdaftar</div>
        </div>
    </div>

    <div class="mid-grid">
        <div class="card">
            <h2 class="card-title">Penjualan per Way</h2>
            <?php foreach ($waySales as $way => $amount): ?>
                <?php $pct = ($amount / $maxWaySale) * 100; ?>
                <div class="way-row">
                    <div><?= htmlspecialchars($way) ?></div>
                    <div class="way-bar-bg">
                        <div class="way-bar-fill" style="width: <?= round($pct) ?>%;"></div>
                    </div>
                    <div class="way-val"><?= rupiah($amount) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h2 class="card-title">Terlaris</h2>
            <?php foreach ($topProducts as $idx => $tp): ?>
                <div class="top-item">
                    <div class="top-left">
                        <span class="top-num"><?= $idx + 1 ?></span>
                        <span><?= htmlspecialchars($tp['name']) ?></span>
                    </div>
                    <span style="color: var(--muted);"><?= (int)$tp['sold'] ?> pcs</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="section-head">
        <h2 class="section-title">Pesanan terbaru</h2>
        <a href="orders.php" class="btn-pill btn-outline" style="gap:10px;">Lihat Semua <span class="nav-dot"></span></a>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:var(--muted); padding: 28px;">Belum ada pesanan masuk.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($o['order_code'] ?? '#' . $o['id']) ?></strong></td>
                            <td><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
                            <td>
                                <div><?= htmlspecialchars($o['customer_name'] ?? 'Guest') ?></div>
                                <div style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($o['customer_email'] ?? '-') ?></div>
                            </td>
                            <td><?= rupiah($o['total']) ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars($o['status']) ?></span></td>
                            <td><a href="orders.php?id=<?= (int)$o['id'] ?>" style="text-decoration:none; color:var(--ink);">→</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>