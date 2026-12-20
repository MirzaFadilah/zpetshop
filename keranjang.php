<?php
require_once 'config/koneksi.php';

function formatBerat($gram) {
    $gram = (int)$gram;
    if ($gram >= 1000) {
        return rtrim(rtrim(number_format($gram / 1000, 2, ',', '.'), '0'), ',') . ' kg';
    }
    return $gram . ' g';
}

function ikonHewan($hewan) {
    switch ($hewan) {
        case 'kucing': return '🐱';
        case 'anjing': return '🐶';
        case 'hamster': return '🐹';
        default: return '🐾';
    }
}

$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cartItems = [];
$totalItems = 0;
$totalBerat = 0;
$grandTotal = 0;

if (!empty($cart)) {
    $ids = array_map('intval', array_keys($cart));
    $ids = array_filter($ids, function ($id) { return $id > 0; });

    if (!empty($ids)) {
        $idList = implode(',', $ids);
        $query = mysqli_query($conn, "SELECT * FROM products WHERE id IN ($idList)");

        while ($p = mysqli_fetch_assoc($query)) {
            $pid = (int)$p['id'];
            $qty = (int)($cart[$pid] ?? 0);
            $stok = (int)$p['stok'];

            if ($qty <= 0 || $stok <= 0) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }
            if ($qty > $stok) {
                $qty = $stok;
                $_SESSION['cart'][$pid] = $qty;
            }

            $subtotal = (int)$p['harga'] * $qty;
            $p['qty'] = $qty;
            $p['subtotal'] = $subtotal;
            $cartItems[] = $p;

            $totalItems += $qty;
            $totalBerat += (int)$p['berat_gram'] * $qty;
            $grandTotal += $subtotal;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja — ZPetshop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">🐾 Z<span>Petshop</span></a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link">Katalog</a>
                <a href="keranjang.php" class="cart-pill">
                    Keranjang <span class="cart-count" id="navCartCount"><?= (int)$totalItems ?></span>
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="pesanan.php" class="nav-link">Pesanan</a>
                    <span class="nav-user">Halo, <?= htmlspecialchars($_SESSION['user_nama'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="admin/index.php" class="nav-link">Admin</a>
                <?php endif; ?>
                    <a href="logout.php" class="nav-link nav-link-logout">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Keranjang Belanja</h1>
                <p>Atur jumlah produk sebelum melanjutkan ke proses checkout.</p>
            </div>
            <a href="index.php" class="btn btn-outline">&larr; Lanjut Belanja</a>
        </div>

        <section class="cart-layout <?= empty($cartItems) ? 'hidden' : '' ?>" id="cartLayout">
            <div class="cart-list" id="cartList">
                <?php foreach ($cartItems as $item):
                    $namaFileGambar = basename((string)($item['gambar'] ?? 'default.jpg'));
                    $pathGambar = 'assets/img/' . $namaFileGambar;
                    $punyaGambar = ($namaFileGambar !== 'default.jpg' && $namaFileGambar !== '' && file_exists($pathGambar));
                ?>
                    <article class="cart-item" data-id="<?= (int)$item['id'] ?>">
                        <div class="cart-item-visual bg-<?= htmlspecialchars($item['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($punyaGambar): ?>
                                <img src="<?= htmlspecialchars($pathGambar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <span><?= ikonHewan($item['jenis_hewan']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="cart-item-info">
                            <div class="cart-item-meta">
                                <span class="tag"><?= htmlspecialchars($item['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="tag tag-muted"><?= htmlspecialchars(formatBerat($item['berat_gram']), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <h3><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="cart-unit-price"><?= htmlspecialchars(rupiah($item['harga']), ENT_QUOTES, 'UTF-8') ?> / pcs &bull; Stok: <?= (int)$item['stok'] ?></p>
                        </div>

                        <div class="cart-item-controls">
                            <div class="qty-control">
                                <button type="button" class="qty-btn btn-qty-minus" data-id="<?= (int)$item['id'] ?>" aria-label="Kurangi jumlah">&minus;</button>
                                <span class="qty-value"><?= (int)$item['qty'] ?></span>
                                <button type="button" class="qty-btn btn-qty-plus" data-id="<?= (int)$item['id'] ?>" aria-label="Tambah jumlah">+</button>
                            </div>
                            <div class="item-subtotal"><?= htmlspecialchars(rupiah($item['subtotal']), ENT_QUOTES, 'UTF-8') ?></div>
                            <button type="button" class="btn-hapus-item" data-id="<?= (int)$item['id'] ?>">Hapus</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <aside class="cart-summary">
                <h2>Ringkasan Belanja</h2>
                <div class="summary-row">
                    <span>Total Barang</span>
                    <strong id="summaryTotalItem"><?= (int)$totalItems ?> pcs</strong>
                </div>
                <div class="summary-row">
                    <span>Estimasi Total Berat</span>
                    <strong id="summaryTotalBerat"><?= htmlspecialchars(formatBerat($totalBerat), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row summary-total">
                    <span>Total Bayar</span>
                    <strong id="summaryGrandTotal"><?= htmlspecialchars(rupiah($grandTotal), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>

                <a href="checkout.php" class="btn btn-primary btn-block">Lanjut ke Checkout</a>
                <button type="button" class="btn btn-danger-outline btn-block" id="btnClearCart">Kosongkan Keranjang</button>
            </aside>
        </section>

        <section class="cart-empty <?= empty($cartItems) ? 'show' : '' ?>" id="cartEmpty">
            <div class="cart-empty-icon">🛒</div>
            <h2>Keranjangmu masih kosong</h2>
            <p>Yuk pilih makanan atau perlengkapan untuk kucing, anjing, atau hamstermu di katalog.</p>
            <a href="index.php" class="btn btn-primary" style="display: inline-block; margin-top: 16px; padding: 11px 22px;">Lihat Katalog Produk</a>
        </section>
    </main>

    <div class="toast" id="toast"></div>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Toko Makanan &amp; Perlengkapan Hewan</div>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>