<?php
require_once 'config/koneksi.php';

// Wajib login sebelum checkout
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?pesan=login_dulu');
    exit;
}

$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
    header('Location: keranjang.php');
    exit;
}

function formatBerat($gram) {
    $gram = (int)$gram;
    if ($gram >= 1000) {
        return rtrim(rtrim(number_format($gram / 1000, 2, ',', '.'), '0'), ',') . ' kg';
    }
    return $gram . ' g';
}

// Ambil detail produk di keranjang
$cartItems = [];
$totalItems = 0;
$totalBerat = 0;
$grandTotal = 0;

$ids = array_filter(array_map('intval', array_keys($cart)), function ($id) { return $id > 0; });
if (!empty($ids)) {
    $idList = implode(',', $ids);
    $query = mysqli_query($conn, "SELECT id, nama, jenis_hewan, berat_gram, harga, stok FROM products WHERE id IN ($idList)");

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

if (empty($cartItems)) {
    header('Location: keranjang.php');
    exit;
}

$error = '';
$namaPenerima = $_SESSION['user_nama'] ?? '';
$noHp = '';
$alamatJalan = '';
$metodeBayar = 'Transfer Bank';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaPenerima = trim($_POST['nama_penerima'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $alamatJalan = trim($_POST['alamat'] ?? '');
    $metodeBayar = trim($_POST['metode_bayar'] ?? 'Transfer Bank');

    $metodeValid = ['Transfer Bank', 'COD (Bayar di Tempat)', 'E-Wallet (QRIS/DANA/OVO)'];
    if (!in_array($metodeBayar, $metodeValid, true)) {
        $metodeBayar = 'Transfer Bank';
    }

    if ($namaPenerima === '' || $noHp === '' || $alamatJalan === '') {
        $error = 'Nama penerima, nomor HP, dan alamat pengiriman wajib diisi.';
    } elseif (!preg_match('/^[0-9+\-\s]{9,18}$/', $noHp)) {
        $error = 'Format nomor HP tidak valid (gunakan 9–18 digit angka).';
    } elseif (strlen($alamatJalan) < 10) {
        $error = 'Mohon isi alamat pengiriman yang lebih lengkap (minimal 10 karakter).';
    } else {
        $alamatLengkap = "Penerima: {$namaPenerima} | HP: {$noHp} | Pembayaran: {$metodeBayar} | Alamat: {$alamatJalan}";

        mysqli_begin_transaction($conn);
        try {
            $itemTervalidasi = [];
            $totalBayarFinal = 0;

            // 1. Kunci baris produk & verifikasi ulang stok terbaru di database
            $stmtCek = mysqli_prepare($conn, "SELECT nama, harga, stok FROM products WHERE id = ? FOR UPDATE");
            foreach ($cartItems as $item) {
                $pid = (int)$item['id'];
                $qty = (int)$item['qty'];

                mysqli_stmt_bind_param($stmtCek, "i", $pid);
                mysqli_stmt_execute($stmtCek);
                mysqli_stmt_bind_result($stmtCek, $namaDb, $hargaDb, $stokDb);
                $ada = mysqli_stmt_fetch($stmtCek);
                mysqli_stmt_free_result($stmtCek);

                if (!$ada) {
                    throw new Exception("Produk tidak ditemukan di database.");
                }
                if ((int)$stokDb < $qty) {
                    throw new Exception("Stok {$namaDb} tinggal {$stokDb} unit. Silakan sesuaikan jumlah di keranjang.");
                }

                $itemTervalidasi[] = [
                    'id' => $pid,
                    'qty' => $qty,
                    'harga' => (int)$hargaDb
                ];
                $totalBayarFinal += (int)$hargaDb * $qty;
            }
            mysqli_stmt_close($stmtCek);

            // 2. Simpan header transaksi ke tabel orders
            $userId = (int)$_SESSION['user_id'];
            $status = 'pending';
            $stmtOrder = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_harga, alamat, status) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmtOrder, "iiss", $userId, $totalBayarFinal, $alamatLengkap, $status);
            if (!mysqli_stmt_execute($stmtOrder)) {
                throw new Exception("Gagal menyimpan data pesanan.");
            }
            $orderId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmtOrder);

            // 3. Simpan detail barang ke order_items & kurangi stok produk
            $stmtItem = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, qty, harga_satuan) VALUES (?, ?, ?, ?)");
            $stmtStok = mysqli_prepare($conn, "UPDATE products SET stok = stok - ? WHERE id = ?");

            foreach ($itemTervalidasi as $valid) {
                mysqli_stmt_bind_param($stmtItem, "iiii", $orderId, $valid['id'], $valid['qty'], $valid['harga']);
                if (!mysqli_stmt_execute($stmtItem)) {
                    throw new Exception("Gagal menyimpan detail item pesanan.");
                }

                mysqli_stmt_bind_param($stmtStok, "ii", $valid['qty'], $valid['id']);
                if (!mysqli_stmt_execute($stmtStok)) {
                    throw new Exception("Gagal memperbarui stok produk.");
                }
            }
            mysqli_stmt_close($stmtItem);
            mysqli_stmt_close($stmtStok);

            // 4. Selesaikan transaksi & kosongkan keranjang
            mysqli_commit($conn);
            $_SESSION['cart'] = [];

            header('Location: pesanan.php?sukses=1&order_id=' . $orderId);
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — ZPetshop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">🐾 Z<span>Petshop</span></a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link">Katalog</a>
                <a href="keranjang.php" class="cart-pill">
                    Keranjang <span class="cart-count"><?= (int)$totalItems ?></span>
                </a>
                <a href="pesanan.php" class="nav-link">Pesanan</a>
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
                <h1>Checkout Pesanan</h1>
                <p>Lengkapi alamat pengiriman dan pilih metode pembayaran.</p>
            </div>
            <a href="keranjang.php" class="btn btn-outline">&larr; Kembali ke Keranjang</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="checkout-layout">
            <div class="checkout-card">
                <h2>Data Pengiriman &amp; Pembayaran</h2>
                <form method="POST" action="checkout.php" id="checkoutForm">
                    <div class="form-group">
                        <label for="nama_penerima">Nama Penerima</label>
                        <input type="text" id="nama_penerima" name="nama_penerima" value="<?= htmlspecialchars($namaPenerima, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="no_hp">Nomor HP / WhatsApp</label>
                        <input type="text" id="no_hp" name="no_hp" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($noHp, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Lengkap Pengiriman</label>
                        <textarea id="alamat" name="alamat" rows="4" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota..." required><?= htmlspecialchars($alamatJalan, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="metode_bayar">Metode Pembayaran</label>
                        <select id="metode_bayar" name="metode_bayar">
                            <option value="Transfer Bank" <?= $metodeBayar === 'Transfer Bank' ? 'selected' : '' ?>>Transfer Bank (BCA / BRI / Mandiri)</option>
                            <option value="E-Wallet (QRIS/DANA/OVO)" <?= $metodeBayar === 'E-Wallet (QRIS/DANA/OVO)' ? 'selected' : '' ?>>E-Wallet (QRIS / DANA / OVO)</option>
                            <option value="COD (Bayar di Tempat)" <?= $metodeBayar === 'COD (Bayar di Tempat)' ? 'selected' : '' ?>>COD (Bayar di Tempat)</option>
                        </select>
                    </div>

                    <div class="payment-hint" id="paymentHint">
                        Instruksi: Lakukan transfer setelah pesanan dibuat, lalu admin ZPetshop akan memproses pengirimanmu.
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Buat Pesanan Sekarang</button>
                </form>
            </div>

            <aside class="cart-summary">
                <h2>Ringkasan Pesanan</h2>
                <div class="checkout-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="checkout-item-row">
                            <div>
                                <strong><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div class="checkout-item-sub">
                                    <?= (int)$item['qty'] ?> &times; <?= htmlspecialchars(rupiah($item['harga']), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars(formatBerat($item['berat_gram']), ENT_QUOTES, 'UTF-8') ?>)
                                </div>
                            </div>
                            <span class="checkout-item-price"><?= htmlspecialchars(rupiah($item['subtotal']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-divider"></div>
                <div class="summary-row">
                    <span>Total Barang</span>
                    <strong><?= (int)$totalItems ?> pcs</strong>
                </div>
                <div class="summary-row">
                    <span>Total Berat</span>
                    <strong><?= htmlspecialchars(formatBerat($totalBerat), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="summary-row">
                    <span>Ongkos Kirim</span>
                    <strong style="color: #15803d;">Gratis</strong>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row summary-total">
                    <span>Total Bayar</span>
                    <strong><?= htmlspecialchars(rupiah($grandTotal), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            </aside>
        </section>
    </main>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Toko Makanan &amp; Perlengkapan Hewan</div>
    </footer>

    <script>
        const metodeSelect = document.getElementById('metode_bayar');
        const paymentHint = document.getElementById('paymentHint');
        const checkoutForm = document.getElementById('checkoutForm');

        const infoMetode = {
            'Transfer Bank': 'Instruksi: Lakukan transfer setelah pesanan dibuat, lalu admin ZPetshop akan memproses pengirimanmu.',
            'E-Wallet (QRIS/DANA/OVO)': 'Instruksi: Pembayaran QRIS/E-Wallet diverifikasi otomatis oleh admin sebelum paket dikirim.',
            'COD (Bayar di Tempat)': 'Instruksi: Siapkan uang pas saat kurir ZPetshop tiba di alamat tujuan.'
        };

        metodeSelect.addEventListener('change', () => {
            paymentHint.textContent = infoMetode[metodeSelect.value] || '';
        });

        checkoutForm.addEventListener('submit', (e) => {
            const hp = document.getElementById('no_hp').value.trim();
            const alamat = document.getElementById('alamat').value.trim();
            if (!/^[0-9+\-\s]{9,18}$/.test(hp)) {
                e.preventDefault();
                alert('Nomor HP harus terdiri dari 9 sampai 18 digit angka.');
                return;
            }
            if (alamat.length < 10) {
                e.preventDefault();
                alert('Mohon lengkapi alamat pengiriman minimal 10 karakter.');
            }
        });
    </script>
</body>
</html>