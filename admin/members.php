<?php
require_once 'auth.php';
require_once '../config/db.php'; // Sesuaikan dengan path file koneksi PDO kamu

$successMsg = '';

// Hapus Member (hanya role member)
if (isset($_GET['delete_member'])) {
    $delId = (int)$_GET['delete_member'];
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'member'");
        $stmt->execute([$delId]);
        $successMsg = "Akun member berhasil dihapus.";
    } catch (PDOException $e) {
        $successMsg = "Akun tidak bisa dihapus karena masih terhubung dengan riwayat pesanan.";
    }
}

// Hapus Subscriber
if (isset($_GET['delete_sub'])) {
    $subId = (int)$_GET['delete_sub'];
    $stmt = $pdo->prepare("DELETE FROM subscribers WHERE id = ?");
    $stmt->execute([$subId]);
    $successMsg = "Email subscriber berhasil dihapus.";
}

// Pencarian Member
$search = trim($_GET['q'] ?? '');
$sqlMembers = "
    SELECT u.id, u.name, u.email, u.phone, u.city, u.created_at,
           COUNT(o.id) AS total_orders
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    WHERE u.role = 'member'
";
$params = [];

if ($search !== '') {
    $sqlMembers .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.city LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
}

$sqlMembers .= " GROUP BY u.id ORDER BY u.created_at DESC";
$stmtMembers = $pdo->prepare($sqlMembers);
$stmtMembers->execute($params);
$members = $stmtMembers->fetchAll(PDO::FETCH_ASSOC);

// Daftar Subscriber
$subscribers = $pdo->query("SELECT * FROM subscribers ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Admin — The 5ive Ways</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        .alert-ok { background: #D4EDDA; color: #155724; padding: 14px 20px; border-radius: 14px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .search-box { display: flex; gap: 8px; margin-bottom: 20px; }
        .search-box input { height: 42px; border: 0; border-radius: 99px; padding: 0 18px; font: inherit; font-size: 14px; background: var(--card); width: 280px; outline: none; }
        .search-box button { height: 42px; border: 0; border-radius: 99px; padding: 0 20px; background: var(--pill); color: #fff; font: inherit; font-size: 12px; font-weight: 600; text-transform: uppercase; cursor: pointer; }
        .section-gap { margin-top: 36px; }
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
            <a href="index.php" class="nav-item">Dashboard <span class="nav-dot"></span></a>
            <a href="orders.php" class="nav-item">Pesanan <span class="nav-dot"></span></a>
            <a href="products.php" class="nav-item">Produk <span class="nav-dot"></span></a>
            <a href="members.php" class="nav-item active">Member <span class="nav-dot"></span></a>
        </nav>
    </div>

    <div class="sidebar-footer">
        <a href="../index.php" class="btn-pill btn-outline">Lihat Toko <span class="nav-dot"></span></a>
        <a href="logout.php" class="btn-pill btn-dark">Keluar <span class="nav-dot"></span></a>
        <div class="admin-email"><?= htmlspecialchars($_SESSION['admin_email']) ?></div>
    </div>
</aside>

<main class="main">
    <div class="breadcrumb">Admin / Member</div>
    <div class="page-header">
        <h1 class="page-title">Member 5 Club</h1>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-ok"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="q" placeholder="Cari nama, email, atau kota..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Cari</button>
    </form>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email &amp; Telepon</th>
                    <th>Kota</th>
                    <th>Total Pesanan</th>
                    <th>Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:var(--muted); padding:28px;">Belum ada member terdaftar.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($m['name']) ?></strong></td>
                            <td>
                                <div><?= htmlspecialchars($m['email']) ?></div>
                                <div style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($m['phone'] ?: '-') ?></div>
                            </td>
                            <td><?= htmlspecialchars($m['city'] ?: '-') ?></td>
                            <td><?= (int)$m['total_orders'] ?>x</td>
                            <td><?= !empty($m['created_at']) ? date('d M Y', strtotime($m['created_at'])) : '-' ?></td>
                            <td>
                                <a href="members.php?delete_member=<?= (int)$m['id'] ?>" onclick="return confirm('Hapus akun member ini?')" style="text-decoration:none; color:#B00020; font-size:13px;">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="section-head section-gap">
        <h2 class="section-title">Subscriber Newsletter (<?= count($subscribers) ?>)</h2>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Tanggal Daftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($subscribers)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center; color:var(--muted); padding:28px;">Belum ada subscriber newsletter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($subscribers as $sub): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($sub['email']) ?></strong></td>
                            <td><?= !empty($sub['created_at']) ? date('d M Y, H:i', strtotime($sub['created_at'])) : '-' ?></td>
                            <td>
                                <a href="members.php?delete_sub=<?= (int)$sub['id'] ?>" onclick="return confirm('Hapus email ini?')" style="text-decoration:none; color:#B00020; font-size:13px;">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>