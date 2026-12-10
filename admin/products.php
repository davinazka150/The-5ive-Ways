<?php
require_once 'auth.php';
require_once '../config/db.php'; // Sesuaikan dengan path file koneksi PDO kamu

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$successMsg = '';
$errorMsg = '';

// Proses Hapus Produk
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$delId]);
        $successMsg = "Produk berhasil dihapus.";
    } catch (PDOException $e) {
        // Jika produk sudah pernah dibeli (nyangkut di order_items), ubah status jadi draft aja
        $stmt = $pdo->prepare("UPDATE products SET status = 'draft' WHERE id = ?");
        $stmt->execute([$delId]);
        $successMsg = "Produk sudah ada di riwayat pesanan, statusnya otomatis diubah menjadi DRAFT.";
    }
}

// Proses Tambah / Edit Produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $way         = strtolower($_POST['way'] ?? 'everyday');
    $price       = (int)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status      = $_POST['status'] ?? 'aktif';
    $stock_xs    = max(0, (int)($_POST['stock_xs'] ?? 0));
    $stock_s     = max(0, (int)($_POST['stock_s'] ?? 0));
    $stock_m     = max(0, (int)($_POST['stock_m'] ?? 0));
    $stock_l     = max(0, (int)($_POST['stock_l'] ?? 0));
    $stock_xl    = max(0, (int)($_POST['stock_xl'] ?? 0));
    $imagePath   = trim($_POST['existing_image'] ?? '');

    // Handle Upload Gambar jika ada file baru
    if (!empty($_FILES['image_file']['name'])) {
        $uploadDir = '../assets/img/products/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowedExt, true)) {
            $newFileName = 'prod_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $newFileName)) {
                $imagePath = 'assets/img/products/' . $newFileName;
            }
        } else {
            $errorMsg = "Format gambar harus JPG, PNG, atau WEBP.";
        }
    }

    if ($errorMsg === '') {
        if ($name === '' || $price <= 0) {
            $errorMsg = "Nama produk dan harga wajib diisi.";
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE products 
                    SET name = ?, way = ?, price = ?, description = ?, image = ?, 
                        stock_xs = ?, stock_s = ?, stock_m = ?, stock_l = ?, stock_xl = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $way, $price, $description, $imagePath, $stock_xs, $stock_s, $stock_m, $stock_l, $stock_xl, $status, $id]);
                $successMsg = "Produk berhasil diperbarui.";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO products (name, way, price, description, image, stock_xs, stock_s, stock_m, stock_l, stock_xl, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $way, $price, $description, $imagePath, $stock_xs, $stock_s, $stock_m, $stock_l, $stock_xl, $status]);
                $successMsg = "Produk baru berhasil ditambahkan.";
            }
            $action = 'list';
        }
    }
}

// Ambil data untuk form Edit
$editData = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$editData) {
        $action = 'list';
    }
}

// Filter & List Produk
$wayFilter = strtolower($_GET['way'] ?? 'semua');
$ways = ['Everyday', 'Street', 'Work', 'Move', 'Night'];

$sql = "SELECT * FROM products";
$params = [];
if ($wayFilter !== 'semua' && in_array($wayFilter, array_map('strtolower', $ways), true)) {
    $sql .= " WHERE way = ?";
    $params[] = $wayFilter;
}
$sql .= " ORDER BY id DESC";

$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$products = $stmtList->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk Admin — The 5ive Ways</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        .filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .tab-pill { padding: 9px 16px; border-radius: 99px; background: var(--card); color: var(--ink); text-decoration: none; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
        .tab-pill.active { background: var(--maroon); color: #fff; }
        .alert-ok { background: #D4EDDA; color: #155724; padding: 14px 20px; border-radius: 14px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-err { background: #F8D7DA; color: #721C24; padding: 14px 20px; border-radius: 14px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .prod-thumb { width: 48px; height: 48px; border-radius: 10px; object-fit: cover; background: #FAF7F0; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .field { margin-bottom: 16px; }
        .field label { display: block; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--muted); margin-bottom: 8px; }
        .field input, .field select, .field textarea { width: 100%; border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; font: inherit; font-size: 14px; background: #FAF7F0; outline: none; }
        .stock-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
        .btn-save { height: 46px; border: 0; border-radius: 99px; padding: 0 28px; background: var(--maroon); color: #fff; font: inherit; font-size: 13px; font-weight: 600; text-transform: uppercase; cursor: pointer; }
        .badge-aktif { background: #D4EDDA; color: #155724; }
        .badge-habis { background: #FFF3CD; color: #856404; }
        .badge-draft { background: #E2E3E5; color: #383D41; }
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
            <a href="products.php" class="nav-item active">Produk <span class="nav-dot"></span></a>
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
    <?php if ($action === 'add' || $action === 'edit'): ?>
        <div class="breadcrumb">Admin / Produk / <?= $action === 'edit' ? 'Edit' : 'Tambah' ?></div>
        <div class="page-header">
            <h1 class="page-title"><?= $action === 'edit' ? 'Edit Produk' : 'Tambah Produk' ?></h1>
            <a href="products.php" class="btn-pill btn-outline" style="gap:10px;">← Kembali</a>
        </div>

        <?php if ($errorMsg): ?>
            <div class="alert-err"><?= htmlspecialchars($errorMsg) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= (int)($editData['id'] ?? 0) ?>">
                <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editData['image'] ?? '') ?>">

                <div class="form-grid">
                    <div class="field">
                        <label>Nama Produk</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label>Kategori (Way)</label>
                        <select name="way">
                            <?php foreach ($ways as $w): ?>
                                <option value="<?= strtolower($w) ?>" <?= strtolower($editData['way'] ?? '') === strtolower($w) ? 'selected' : '' ?>><?= $w ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Harga (Rp)</label>
                        <input type="number" name="price" value="<?= (int)($editData['price'] ?? 0) ?>" required>
                    </div>
                    <div class="field">
                        <label>Status</label>
                        <select name="status">
                            <?php foreach (['aktif', 'habis', 'draft'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($editData['status'] ?? 'aktif') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label>Stok per Ukuran</label>
                    <div class="stock-grid">
                        <div>
                            <small style="color:var(--muted);">XS</small>
                            <input type="number" name="stock_xs" value="<?= (int)($editData['stock_xs'] ?? 10) ?>" min="0">
                        </div>
                        <div>
                            <small style="color:var(--muted);">S</small>
                            <input type="number" name="stock_s" value="<?= (int)($editData['stock_s'] ?? 10) ?>" min="0">
                        </div>
                        <div>
                            <small style="color:var(--muted);">M</small>
                            <input type="number" name="stock_m" value="<?= (int)($editData['stock_m'] ?? 10) ?>" min="0">
                        </div>
                        <div>
                            <small style="color:var(--muted);">L</small>
                            <input type="number" name="stock_l" value="<?= (int)($editData['stock_l'] ?? 10) ?>" min="0">
                        </div>
                        <div>
                            <small style="color:var(--muted);">XL</small>
                            <input type="number" name="stock_xl" value="<?= (int)($editData['stock_xl'] ?? 10) ?>" min="0">
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label>Deskripsi</label>
                    <textarea name="description" rows="3"><?= htmlspecialchars($editData['description'] ?? '') ?></textarea>
                </div>

                <div class="field">
                    <label>Foto Produk (Opsional jika tidak diganti)</label>
                    <input type="file" name="image_file" accept="image/*">
                    <?php if (!empty($editData['image'])): ?>
                        <div style="margin-top:8px; font-size:12px; color:var(--muted);">Saat ini: <?= htmlspecialchars($editData['image']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" name="save_product" class="btn-save">Simpan Produk</button>
            </form>
        </div>

    <?php else: ?>
        <div class="breadcrumb">Admin / Produk</div>
        <div class="page-header">
            <h1 class="page-title">Produk</h1>
            <a href="products.php?action=add" class="btn-pill" style="background:var(--maroon); color:#fff; gap:10px;">+ Tambah Produk</a>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert-ok"><?= htmlspecialchars($successMsg) ?></div>
        <?php endif; ?>

        <div class="filter-bar">
            <div class="tabs" style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="products.php?way=semua" class="tab-pill <?= $wayFilter === 'semua' ? 'active' : '' ?>">Semua</a>
                <?php foreach ($ways as $w): ?>
                    <a href="products.php?way=<?= $w ?>" class="tab-pill <?= $wayFilter === strtolower($w) ? 'active' : '' ?>"><?= $w ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Way</th>
                        <th>Harga</th>
                        <th>Total Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center; color:var(--muted); padding:28px;">Belum ada produk.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <?php 
                                $totalStock = (int)($p['stock_xs'] ?? 0) + (int)($p['stock_s'] ?? 0) + (int)($p['stock_m'] ?? 0) + (int)($p['stock_l'] ?? 0) + (int)($p['stock_xl'] ?? 0);
                                $st = $p['status'] ?? 'aktif';
                            ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <?php if (!empty($p['image'])): ?>
                                            <img src="../<?= htmlspecialchars($p['image']) ?>" class="prod-thumb" alt="">
                                        <?php endif; ?>
                                        <strong><?= htmlspecialchars($p['name']) ?></strong>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($p['way']) ?></td>
                                <td><?= rupiah($p['price']) ?></td>
                                <td><?= $totalStock ?> pcs</td>
                                <td><span class="badge badge-<?= htmlspecialchars($st) ?>"><?= htmlspecialchars($st) ?></span></td>
                                <td>
                                    <a href="products.php?action=edit&id=<?= (int)$p['id'] ?>" style="text-decoration:none; color:var(--maroon); font-weight:600; margin-right:12px;">Edit</a>
                                    <a href="products.php?delete=<?= (int)$p['id'] ?>" onclick="return confirm('Hapus produk ini?')" style="text-decoration:none; color:#B00020; font-size:13px;">Hapus</a>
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