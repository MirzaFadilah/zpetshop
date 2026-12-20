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

$query = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
$products = [];
while ($row = mysqli_fetch_assoc($query)) {
    $products[] = $row;
}

$totalKeranjang = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZPetshop — Makanan &amp; Perlengkapan Hewan</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">🐾 Z<span>Petshop</span></a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link active">Katalog</a>
                <a href="keranjang.php" class="cart-pill">
                    Keranjang <span class="cart-count" id="navCartCount"><?= (int)$totalKeranjang ?></span>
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
        <section class="hero">
            <div>
                <h1>Kebutuhan <span>Kucing, Anjing &amp; Hamster</span> Lengkap di Satu Tempat</h1>
                <p>Filter cepat berdasarkan jenis hewan, kategori, dan ukuran berat kemasan untuk menemukan pakan atau perlengkapan terbaik bagi sahabat bulumu.</p>
            </div>
            <div class="hero-badge" aria-hidden="true">🐱🐶🐹</div>
        </section>

        <section class="filter-panel" aria-label="Filter Produk">
            <div class="filter-top">
                <div class="chip-group">
                    <button type="button" class="chip-hewan active" data-hewan="semua">Semua Hewan</button>
                    <button type="button" class="chip-hewan" data-hewan="kucing">🐱 Kucing</button>
                    <button type="button" class="chip-hewan" data-hewan="anjing">🐶 Anjing</button>
                    <button type="button" class="chip-hewan" data-hewan="hamster">🐹 Hamster</button>
                </div>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Cari produk, misalnya Whiskas atau pasir...">
                </div>
            </div>

            <div class="filter-bottom">
                <div class="filter-field">
                    <label for="filterKategori">Kategori</label>
                    <select id="filterKategori">
                        <option value="semua">Semua Kategori</option>
                        <option value="makanan">Makanan</option>
                        <option value="perlengkapan">Perlengkapan</option>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filterBerat">Berat Kemasan</label>
                    <select id="filterBerat">
                        <option value="semua">Semua Berat</option>
                        <option value="kecil">Ringan (&le; 500 g)</option>
                        <option value="sedang">Sedang (501 g – 1,5 kg)</option>
                        <option value="besar">Besar (&gt; 1,5 kg)</option>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="sortProduk">Urutkan</label>
                    <select id="sortProduk">
                        <option value="default">Terbaru</option>
                        <option value="harga_asc">Harga Termurah</option>
                        <option value="harga_desc">Harga Termahal</option>
                        <option value="berat_asc">Berat Terkecil</option>
                    </select>
                </div>

                <button type="button" id="btnReset" class="btn-reset">Reset Filter</button>
            </div>
        </section>

        <p class="result-info" id="jumlahTampil">Menampilkan <?= count($products) ?> dari <?= count($products) ?> produk</p>

        <section class="product-grid" id="productGrid">
            <?php foreach ($products as $index => $p):
                $namaFileGambar = basename((string)($p['gambar'] ?? 'default.jpg'));
                $pathGambar = 'assets/img/' . $namaFileGambar;
                $punyaGambar = ($namaFileGambar !== 'default.jpg' && $namaFileGambar !== '' && file_exists($pathGambar));
                $deskripsi = (string)($p['deskripsi'] ?? '');
                $ikon = ikonHewan($p['jenis_hewan']);
                $beratTampil = formatBerat($p['berat_gram']);
                $hargaTampil = rupiah($p['harga']);
                $stok = (int)$p['stok'];
            ?>
                <article
                    class="product-card"
                    data-id="<?= (int)$p['id'] ?>"
                    data-urutan="<?= (int)$index ?>"
                    data-nama="<?= htmlspecialchars(strtolower($p['nama']), ENT_QUOTES, 'UTF-8') ?>"
                    data-deskripsi="<?= htmlspecialchars(strtolower($deskripsi), ENT_QUOTES, 'UTF-8') ?>"
                    data-hewan="<?= htmlspecialchars($p['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?>"
                    data-kategori="<?= htmlspecialchars($p['kategori'], ENT_QUOTES, 'UTF-8') ?>"
                    data-berat="<?= (int)$p['berat_gram'] ?>"
                    data-harga="<?= (int)$p['harga'] ?>"
                    data-nama-tampil="<?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>"
                    data-desc-tampil="<?= htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8') ?>"
                    data-harga-tampil="<?= htmlspecialchars($hargaTampil, ENT_QUOTES, 'UTF-8') ?>"
                    data-berat-tampil="<?= htmlspecialchars($beratTampil, ENT_QUOTES, 'UTF-8') ?>"
                    data-stok-tampil="<?= $stok ?>"
                    data-ikon-tampil="<?= $ikon ?>"
                    data-gambar-tampil="<?= $punyaGambar ? htmlspecialchars($pathGambar, ENT_QUOTES, 'UTF-8') : '' ?>"
                >
                    <div class="product-thumb bg-<?= htmlspecialchars($p['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($punyaGambar): ?>
                            <img src="<?= htmlspecialchars($pathGambar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <span class="product-emoji" aria-hidden="true"><?= $ikon ?></span>
                        <?php endif; ?>
                        <span class="badge-hewan <?= htmlspecialchars($p['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($p['jenis_hewan'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="badge-berat"><?= htmlspecialchars($beratTampil, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="product-body">
                        <div class="product-cat"><?= htmlspecialchars($p['kategori'], ENT_QUOTES, 'UTF-8') ?></div>
                        <h3 class="product-title"><?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="product-desc"><?= htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="product-footer">
                            <div class="price-row">
                                <span class="product-price"><?= htmlspecialchars($hargaTampil, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="product-stock <?= $stok <= 0 ? 'habis' : '' ?>">
                                    <?= $stok > 0 ? 'Stok: ' . $stok : 'Habis' ?>
                                </span>
                            </div>

                            <div class="card-actions">
                                <button type="button" class="btn btn-outline btn-detail">Detail</button>
                                <button type="button" class="btn btn-primary btn-cart" <?= $stok <= 0 ? 'disabled' : '' ?>>
                                    + Keranjang
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="empty-state" id="emptyState">
            <h3>Produk tidak ditemukan</h3>
            <p>Coba ubah kata kunci pencarian atau tekan tombol Reset Filter.</p>
        </div>
    </main>

    <!-- Modal Detail Produk -->
    <div class="modal-overlay" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="modalNama">
        <div class="modal-box">
            <button type="button" class="modal-close" id="modalClose" aria-label="Tutup">&times;</button>
            <div class="modal-visual">
                <img id="modalImg" src="" alt="">
                <div id="modalIconWrap"><span class="modal-emoji" id="modalIcon">🐾</span></div>
            </div>
            <div class="modal-content">
                <div class="modal-tags">
                    <span class="tag" id="modalHewan"></span>
                    <span class="tag tag-muted" id="modalKategori"></span>
                </div>
                <h2 id="modalNama"></h2>
                <div class="modal-price" id="modalHarga"></div>
                <div class="modal-meta">
                    <span id="modalBerat"></span>
                    <span id="modalStok"></span>
                </div>
                <p class="modal-desc" id="modalDeskripsi"></p>
                <button type="button" class="btn btn-primary" style="width: 100%;" id="modalCartBtn">+ Tambah ke Keranjang</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast"></div>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Toko Makanan &amp; Perlengkapan Hewan</div>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>