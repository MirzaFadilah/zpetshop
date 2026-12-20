<?php
require_once 'auth.php';

$pesan = '';
$statusValid = ['pending', 'diproses', 'selesai', 'batal'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $orderId = (int)$_POST['order_id'];
    $statusBaru = $_POST['status'];

    if ($orderId > 0 && in_array($statusBaru, $statusValid, true)) {
        $stmtUpd = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmtUpd, "si", $statusBaru, $orderId);
        if (mysqli_stmt_execute($stmtUpd)) {
            $pesan = 'Status pesanan #ZP-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT) . ' berhasil diubah menjadi "' . ucfirst($statusBaru) . '".';
        }
        mysqli_stmt_close($stmtUpd);
    }
}

// Ambil semua pesanan beserta data pembeli
$orders = [];
$query = mysqli_query(
    $conn,
    "SELECT o.id, o.total_harga, o.alamat, o.status, o.created_at, u.nama AS nama_user, u.email AS email_user
     FROM orders o
     JOIN users u ON o.user_id = u.id
     ORDER BY o.id DESC"
);

while ($row = mysqli_fetch_assoc($query)) {
    $row['items'] = [];
    $orders[] = $row;
}

if (!empty($orders)) {
    $stmtDetail = mysqli_prepare(
        $conn,
        "SELECT oi.qty, oi.harga_satuan, p.nama
         FROM order_items oi
         LEFT JOIN products p ON oi.product_id = p.id
         WHERE oi.order_id = ?"
    );

    foreach ($orders as $idx => $order) {
        $oid = (int)$order['id'];
        mysqli_stmt_bind_param($stmtDetail, "i", $oid);
        mysqli_stmt_execute($stmtDetail);
        mysqli_stmt_bind_result($stmtDetail, $iQty, $iHarga, $pNama);
        while (mysqli_stmt_fetch($stmtDetail)) {
            $orders[$idx]['items'][] = [
                'qty' => (int)$iQty,
                'harga_satuan' => (int)$iHarga,
                'nama' => $pNama ?: 'Produk sudah dihapus'
            ];
        }
        mysqli_stmt_free_result($stmtDetail);
    }
    mysqli_stmt_close($stmtDetail);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan — Admin ZPetshop</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">🐾 Z<span>Petshop</span> <small class="admin-tag">ADMIN</small></a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link">Produk</a>
                <a href="pesanan.php" class="nav-link active">Kelola Pesanan</a>
                <a href="../index.php" class="nav-link">Lihat Toko</a>
                <a href="../logout.php" class="nav-link nav-link-logout">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Kelola Pesanan Masuk</h1>
                <p>Perbarui status pesanan pembeli dari Pending, Diproses, hingga Selesai.</p>
            </div>
            <a href="index.php" class="btn btn-outline">&larr; Kembali ke Produk</a>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <section class="cart-empty show">
                <div class="cart-empty-icon">🧾</div>
                <h2>Belum ada pesanan masuk</h2>
                <p>Pesanan dari pembeli akan otomatis muncul di halaman ini.</p>
            </section>
        <?php else: ?>
            <section class="order-list">
                <?php foreach ($orders as $order): ?>
                    <article class="order-card">
                        <div class="order-card-head">
                            <div>
                                <div class="order-code">
                                    Pesanan #ZP-<?= str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT) ?>
                                    &bull; <?= htmlspecialchars($order['nama_user'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="order-date">
                                    <?= htmlspecialchars($order['email_user'], ENT_QUOTES, 'UTF-8') ?> &bull;
                                    <?= htmlspecialchars(date('d M Y, H:i', strtotime($order['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <span class="status-badge status-<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(ucfirst($order['status']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="order-address">
                            <?= htmlspecialchars($order['alamat'], ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <div class="order-items-box">
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="order-item-line">
                                    <span>
                                        <strong><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        &times; <?= (int)$item['qty'] ?>
                                        <small>(<?= htmlspecialchars(rupiah($item['harga_satuan']), ENT_QUOTES, 'UTF-8') ?>/pcs)</small>
                                    </span>
                                    <strong><?= htmlspecialchars(rupiah($item['qty'] * $item['harga_satuan']), ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="admin-order-foot">
                            <div class="order-total-admin">
                                Total: <strong><?= htmlspecialchars(rupiah($order['total_harga']), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <form method="POST" action="pesanan.php" class="status-form">
                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                <select name="status">
                                    <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="diproses" <?= $order['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                    <option value="selesai" <?= $order['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                    <option value="batal" <?= $order['status'] === 'batal' ? 'selected' : '' ?>>Batal</option>
                                </select>
                                <button type="submit" class="btn btn-primary" style="flex: initial; padding: 8px 14px;">Update Status</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Panel Administrator</div>
    </footer>

</body>
</html>