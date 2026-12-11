
<?php
require_once 'auth.php';
require_once '../config/db.php'; // Sesuaikan dengan path file koneksi PDO kamu

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$successMsg = '';

// Proses Update Status Pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['order_id'];
    $newStatus = $_POST['status'] ?? 'menunggu';

    $allowed = [
        'menunggu',
        'dibayar',
        'diproses',
        'dikirim',
        'selesai',
        'dibatalkan'
    ];

    if (in_array($newStatus, $allowed, true)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);

        $successMsg = "Status pesanan berhasil diperbarui menjadi " . strtoupper($newStatus) . ".";
    }

    $orderId = $id;
}

// MODE DETAIL PESANAN (jika ada ?id=...)
$orderDetail = null;
$orderItems = [];

if ($orderId > 0) {
    $stmt = $pdo->prepare("
        SELECT o.*,
            COALESCE(o.customer_name, u.name) AS customer_name,
            COALESCE(o.customer_email, u.email) AS customer_email,
            COALESCE(o.customer_phone, u.phone) AS customer_phone
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ?
        LIMIT 1
    ");

    $stmt->execute([$orderId]);
    $orderDetail = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($orderDetail) {
        $stmtItems = $pdo->prepare("
            SELECT oi.*, p.name AS product_name, p.image AS product_image
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");

        $stmtItems->execute([$orderId]);
        $orderItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
    }
}

// MODE DAFTAR PESANAN
$statusFilter = $_GET['status'] ?? 'semua';
$search = trim($_GET['q'] ?? '');

// Hitung jumlah per status untuk tab filter
$counts = [
    'semua' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'menunggu' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'menunggu'")->fetchColumn(),
    'dibayar' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'dibayar'")->fetchColumn(),
    'diproses' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'diproses'")->fetchColumn(),
    'dikirim' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'dikirim'")->fetchColumn(),
    'selesai' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'selesai'")->fetchColumn(),
    'dibatalkan' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'dibatalkan'")->fetchColumn(),
];

$where = [];
$params = [];

if ($statusFilter !== 'semua' && isset($counts[$statusFilter])) {
    $where[] = "o.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(o.order_code LIKE ? OR COALESCE(o.customer_name, u.name) LIKE ? OR COALESCE(o.customer_email, u.email) LIKE ?)";

    $like = "%$search%";

    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "
    SELECT o.*,
        COALESCE(o.customer_name, u.name) AS customer_name,
        COALESCE(o.customer_email, u.email) AS customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY o.created_at DESC";

$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$orders = $stmtList->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Admin — The 5ive Ways</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="admin.css">

    <style>
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            align-items: center;
            justify-content: space-between;
        }

        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .tab-pill {
            padding: 9px 16px;
            border-radius: 99px;
            background: var(--card);
            color: var(--ink);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .tab-pill.active {
            background: var(--maroon);
            color: #fff;
        }

        .search-box {
            display: flex;
            gap: 8px;
        }

        .search-box input {
            height: 40px;
            border: 0;
            border-radius: 99px;
            padding: 0 18px;
            font: inherit;
            font-size: 14px;
            background: var(--card);
            width: 240px;
            outline: none;
        }

        .search-box button {
            height: 40px;
            border: 0;
            border-radius: 99px;
            padding: 0 18px;
            background: var(--pill);
            color: #fff;
            font: inherit;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            cursor: pointer;
        }

        .alert-ok {
            background: #D4EDDA;
            color: #155724;
            padding: 14px 20px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 20px;
        }

        .status-form {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-top: 16px;
        }

        .status-form select {
            height: 44px;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 0 14px;
            font: inherit;
            font-size: 14px;
            background: #FAF7F0;
            flex: 1;
        }

        .btn-save {
            height: 44px;
            border: 0;
            border-radius: 99px;
            padding: 0 24px;
            background: var(--maroon);
            color: #fff;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <aside class="sidebar">
        <div>
            <div class="brand-box">
                <p class="brand-title">The 5ive Ways</p>
                <div class="brand-sub">Admin</div>
            </div>

            <nav class="nav-list">
                <a href="index.php" class="nav-item">
                    Dashboard <span class="nav-dot"></span>
                </a>

                <a href="orders.php" class="nav-item active">
                    Pesanan <span class="nav-dot"></span>
                </a>

                <a href="products.php" class="nav-item">
                    Produk <span class="nav-dot"></span>
                </a>

                <a href="members.php" class="nav-item">
                    Member <span class="nav-dot"></span>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">
            <a href="../index.php" class="btn-pill btn-outline">
                Lihat Toko <span class="nav-dot"></span>
            </a>

            <a href="logout.php" class="btn-pill btn-dark">
                Keluar <span class="nav-dot"></span>
            </a>

            <div class="admin-email">
                <?= htmlspecialchars($_SESSION['admin_email']) ?>
            </div>
        </div>
    </aside>

    <main class="main">
        <?php if ($orderDetail): ?>

            <div class="breadcrumb">
                Admin / Pesanan / Detail
            </div>

            <div class="page-header">
                <h1 class="page-title">
                    <?= htmlspecialchars($orderDetail['order_code'] ?? '#' . $orderDetail['id']) ?>
                </h1>

                <a
                    href="orders.php"
                    class="btn-pill btn-outline"
                    style="gap:10px;"
                >
                    ← Semua Pesanan
                </a>
            </div>

            <?php if ($successMsg): ?>
                <div class="alert-ok">
                    <?= htmlspecialchars($successMsg) ?>
                </div>
            <?php endif; ?>

            <div class="detail-grid">
                <div class="card">
                    <h2 class="card-title">Item Pesanan</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Ukuran</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($item['product_name'] ?? 'Produk') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['size'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= (int)$item['qty'] ?> pcs
                                    </td>

                                    <td>
                                        <?= rupiah($item['price'] * $item['qty']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="text-align:right; padding-top:16px; font-size:18px; font-weight:600;">
                        Total: <?= rupiah($orderDetail['total']) ?>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:20px;">
                    <div class="card">
                        <h2 class="card-title">Pelanggan</h2>

                        <p style="margin:0 0 6px;">
                            <strong>
                                <?= htmlspecialchars($orderDetail['customer_name'] ?? 'Guest') ?>
                            </strong>
                        </p>

                        <p style="margin:0 0 6px; color:var(--muted); font-size:14px;">
                            <?= htmlspecialchars($orderDetail['customer_email'] ?? '-') ?>
                        </p>

                        <p style="margin:0 0 12px; color:var(--muted); font-size:14px;">
                            <?= htmlspecialchars($orderDetail['customer_phone'] ?? '-') ?>
                        </p>

                        <?php if (!empty($orderDetail['address'])): ?>
                            <div style="font-size:13px; color:#444; background:#FAF7F0; padding:12px; border-radius:12px;">
                                <?= nl2br(htmlspecialchars($orderDetail['address'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h2 class="card-title">
                            Status Pengiriman (Kurir Internal)
                        </h2>

                        <div>
                            Status saat ini:
                            <span class="badge badge-<?= htmlspecialchars($orderDetail['status']) ?>">
                                <?= htmlspecialchars($orderDetail['status']) ?>
                            </span>
                        </div>

                        <form method="POST" class="status-form">
                            <input
                                type="hidden"
                                name="order_id"
                                value="<?= (int)$orderDetail['id'] ?>"
                            >

                            <select name="status">
                                <?php foreach (['menunggu', 'dibayar', 'diproses', 'dikirim', 'selesai', 'dibatalkan'] as $st): ?>
                                    <option
                                        value="<?= $st ?>"
                                        <?= $orderDetail['status'] === $st ? 'selected' : '' ?>
                                    >
                                        <?= ucfirst($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <button
                                type="submit"
                                name="update_status"
                                class="btn-save"
                            >
                                Simpan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>

            <div class="breadcrumb">
                Admin / Pesanan
            </div>

            <div class="page-header">
                <h1 class="page-title">Pesanan</h1>
            </div>

            <div class="filter-bar">
                <div class="tabs">
                    <?php foreach ($counts as $key => $cnt): ?>
                        <a
                            href="orders.php?status=<?= $key ?>&q=<?= urlencode($search) ?>"
                            class="tab-pill <?= $statusFilter === $key ? 'active' : '' ?>"
                        >
                            <?= ucfirst($key) ?> (<?= (int)$cnt ?>)
                        </a>
                    <?php endforeach; ?>
                </div>

                <form method="GET" class="search-box">
                    <input
                        type="hidden"
                        name="status"
                        value="<?= htmlspecialchars($statusFilter) ?>"
                    >

                    <input
                        type="text"
                        name="q"
                        placeholder="Cari kode, nama, email..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <button type="submit">Cari</button>
                </form>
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
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td
                                    colspan="6"
                                    style="text-align:center; color:var(--muted); padding: 28px;"
                                >
                                    Tidak ada pesanan ditemukan.
                                </td>
                            </tr>

                        <?php else: ?>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($o['order_code'] ?? '#' . $o['id']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                                    </td>

                                    <td>
                                        <div>
                                            <?= htmlspecialchars($o['customer_name'] ?? 'Guest') ?>
                                        </div>

                                        <div style="font-size:12px; color:var(--muted);">
                                            <?= htmlspecialchars($o['customer_email'] ?? '-') ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= rupiah($o['total']) ?>
                                    </td>

                                    <td>
                                        <span class="badge badge-<?= htmlspecialchars($o['status']) ?>">
                                            <?= htmlspecialchars($o['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            href="orders.php?id=<?= (int)$o['id'] ?>"
                                            style="text-decoration:none; color:var(--ink); font-weight:600;"
                                        >
                                            Detail →
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </main>

</body>
</html>
