<?php
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?pesan=login_dulu');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$suksesOrderId = (isset($_GET['sukses']) && $_GET['sukses'] === '1') ? (int)($_GET['order_id'] ?? 0) : 0;

// Ambil semua pesanan milik user yang sedang login
$orders = [];
$stmt = mysqli_prepare($conn, "SELECT id, total_harga, alamat, status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $oid, $oTotal, $oAlamat, $oStatus, $oTanggal);
while (mysqli_stmt_fetch($stmt)) {
    $orders[] = [
        'id' => $oid,
        'total_harga' => $oTotal,
        'alamat' => $oAlamat,
        'status' => $oStatus,
        'created_at' => $oTanggal,
        'items' => []
    ];
}
mysqli_stmt_close($stmt);

// Ambil detail produk untuk setiap pesanan
if (!empty($orders)) {
    $stmtDetail = mysqli_prepare(
        $conn,
        "SELECT oi.qty, oi.harga_satuan, p.nama, p.jenis_hewan, p.berat_gram
         FROM order_items oi
         LEFT JOIN products p ON oi.product_id = p.id
         WHERE oi.order_id = ?"
    );

    foreach ($orders as $idx => $order) {
        $currentOrderId = (int)$order['id'];
        mysqli_stmt_bind_param($stmtDetail, "i", $currentOrderId);
        mysqli_stmt_execute($stmtDetail);
        mysqli_stmt_bind_result($stmtDetail, $iQty, $iHarga, $pNama, $pHewan, $pBerat);
        while (mysqli_stmt_fetch($stmtDetail)) {
            $orders[$idx]['items'][] = [
                'qty' => (int)$iQty,
                'harga_satuan' => (int)$iHarga,
                'nama' => $pNama ?: 'Produk sudah dihapus',
                'jenis_hewan' => $pHewan ?: '-',
                'berat_gram' => (int)($pBerat ?: 0)
            ];
        }
        mysqli_stmt_free_result($stmtDetail);
    }
    mysqli_stmt_close($stmtDetail);
}

$totalKeranjang = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya — ZPetshop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">🐾 Z<span>Petshop</span></a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link">Katalog</a>
                <a href="keranjang.php" class="cart-pill">
                    Keranjang <span class="cart-count"><?= (int)$totalKeranjang ?></span>
                </a>
                <a href="pesanan.php" class="nav-link active">Pesanan</a>
                <span class="nav-user">Halo, <?= htmlspecialchars($_SESSION['user_nama'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="admin/index.php" class="nav-link">Admin</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link nav-link-logout">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Riwayat Pesanan Saya</h1>
                <p>Pantau status pesanan dan rincian produk yang sudah kamu beli di ZPetshop.</p>
            </div>
            <a href="index.php" class="btn btn-outline">&larr; Belanja Lagi</a>
        </div>

        <?php if ($suksesOrderId > 0): ?>
            <div class="alert alert-success">
                Pesanan <strong>#ZP-<?= str_pad((string)$suksesOrderId, 4, '0', STR_PAD_LEFT) ?></strong> berhasil dibuat! Stok produk sudah otomatis diperbarui di database.
            </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <section class="cart-empty show">
                <div class="cart-empty-icon">📦</div>
                <h2>Belum ada pesanan</h2>
                <p>Kamu belum pernah melakukan transaksi di ZPetshop.</p>
                <a href="index.php" class="btn btn-primary" style="display: inline-block; margin-top: 16px; padding: 11px 22px;">Mulai Belanja</a>
            </section>
        <?php else: ?>
            <section class="order-list">
                <?php foreach ($orders as $order): ?>
                    <article class="order-card">
                        <div class="order-card-head">
                            <div>
                                <div class="order-code">Pesanan #ZP-<?= str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT) ?></div>
                                <div class="order-date"><?= htmlspecialchars(date('d M Y, H:i', strtotime($order['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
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

                        <div class="order-card-foot">
                            <span>Total Pembayaran</span>
                            <strong><?= htmlspecialchars(rupiah($order['total_harga']), ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Toko Makanan &amp; Perlengkapan Hewan</div>
    </footer>

</body>
</html>