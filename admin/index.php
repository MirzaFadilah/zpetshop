<?php
require_once 'auth.php';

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

// Ambil statistik ringkas
$statProduk  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(stok), 0) AS total_stok FROM products"));
$statPesanan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending, COALESCE(SUM(CASE WHEN status != 'batal' THEN total_harga ELSE 0 END), 0) AS omzet FROM orders"));

// Ambil semua produk
$queryProduk = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
$products = [];
while ($row = mysqli_fetch_assoc($queryProduk)) {
    $products[] = $row;
}

$pesanSukses = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $pesanSukses = 'Produk baru berhasil ditambahkan!';
    elseif ($_GET['msg'] === 'edit') $pesanSukses = 'Data produk berhasil diperbarui!';
    elseif ($_GET['msg'] === 'hapus') $pesanSukses = 'Produk berhasil dihapus.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin — ZPetshop</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">🐾 Z<span>Petshop</span> <small class="admin-tag">ADMIN</small></a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link active">Produk</a>
                <a href="pesanan.php" class="nav-link">Kelola Pesanan</a>
                <a href="../index.php" class="nav-link">Lihat Toko</a>
                <a href="../logout.php" class="nav-link nav-link-logout">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Dashboard &amp; Kelola Produk</h1>
                <p>Tambah, ubah, hapus produk, dan perbarui foto katalog ZPetshop.</p>
            </div>
            <a href="produk_form.php" class="btn btn-primary" style="flex: initial; padding: 10px 18px;">+ Tambah Produk Baru</a>
        </div>

        <?php if ($pesanSukses !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <!-- Kartu Ringkasan -->
        <section class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Total Produk</span>
                <strong class="stat-value"><?= (int)$statProduk['total'] ?></strong>
                <small class="stat-sub">Total stok: <?= (int)$statProduk['total_stok'] ?> pcs</small>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Pesanan</span>
                <strong class="stat-value"><?= (int)$statPesanan['total'] ?></strong>
                <small class="stat-sub">Menunggu proses: <?= (int)($statPesanan['pending'] ?? 0) ?></small>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Omzet</span>
                <strong class="stat-value stat-primary"><?= htmlspecialchars(rupiah((int)$statPesanan['omzet']), ENT_QUOTES, 'UTF-8') ?></strong>
                <small class="stat-sub">Di luar pesanan batal</small>
            </div>
        </section>

        <!-- Tabel Produk -->
        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Daftar Produk (<?= count($products) ?>)</h2>
                <input type="text" id="adminSearch" class="admin-search" placeholder="Cari nama produk atau hewan...">
            </div>

            <div class="table-responsive">
                <table class="admin-table" id="produkTable">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Hewan</th>
                            <th>Kategori</th>
                            <th>Berat</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 28px; color: var(--muted);">Belum ada produk.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p):
                                $namaGambar = basename((string)($p['gambar'] ?? 'default.jpg'));
                                $pathGambar = '../assets/img/' . $namaGambar;
                                $punyaGambar = ($namaGambar !== 'default.jpg' && $namaGambar !== '' && file_exists($pathGambar));
                            ?>
                                <tr data-cari="<?= htmlspecialchars(strtolower($p['nama'] . ' ' . $p['jenis_hewan'] . ' ' . $p['kategori']), ENT_QUOTES, 'UTF-8') ?>">
                                    <td>
                                        <div class="table-product">
                                            <div class="table-thumb bg-<?= htmlspecialchars($p['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?php if ($punyaGambar): ?>
                                                    <img src="<?= htmlspecialchars($pathGambar, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                                <?php else: ?>
                                                    <span><?= ikonHewan($p['jenis_hewan']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <div class="table-sub">ID #<?= (int)$p['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="tag"><?= htmlspecialchars($p['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td style="text-transform: capitalize;"><?= htmlspecialchars($p['kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(formatBerat($p['berat_gram']), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><strong><?= htmlspecialchars(rupiah($p['harga']), ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td>
                                        <span class="stock-pill <?= (int)$p['stok'] <= 5 ? 'low' : '' ?>">
                                            <?= (int)$p['stok'] ?> pcs
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="produk_form.php?id=<?= (int)$p['id'] ?>" class="btn-sm btn-edit">Edit</a>
                                            <form method="POST" action="produk_hapus.php" onsubmit="return confirm('Yakin ingin menghapus produk ini?');" style="display:inline;">
                                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                <button type="submit" class="btn-sm btn-delete">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Panel Administrator</div>
    </footer>

    <script>
        const adminSearch = document.getElementById('adminSearch');
        const rows = document.querySelectorAll('#produkTable tbody tr[data-cari]');

        if (adminSearch) {
            adminSearch.addEventListener('input', () => {
                const keyword = adminSearch.value.trim().toLowerCase();
                rows.forEach((row) => {
                    const cocok = row.dataset.cari.includes(keyword);
                    row.style.display = cocok ? '' : 'none';
                });
            });
        }
    </script>
</body>
</html>