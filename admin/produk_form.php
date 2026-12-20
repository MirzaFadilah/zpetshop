<?php
require_once 'auth.php';

$isEdit = false;
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$produk = [
    'nama' => '',
    'jenis_hewan' => 'kucing',
    'kategori' => 'makanan',
    'berat_gram' => 500,
    'harga' => 0,
    'stok' => 10,
    'deskripsi' => '',
    'gambar' => 'default.jpg'
];

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT nama, jenis_hewan, kategori, berat_gram, harga, stok, deskripsi, gambar FROM products WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $pNama, $pHewan, $pKat, $pBerat, $pHarga, $pStok, $pDesc, $pGambar);
    if (mysqli_stmt_fetch($stmt)) {
        $isEdit = true;
        $produk = [
            'nama' => $pNama,
            'jenis_hewan' => $pHewan,
            'kategori' => $pKat,
            'berat_gram' => (int)$pBerat,
            'harga' => (int)$pHarga,
            'stok' => (int)$pStok,
            'deskripsi' => (string)$pDesc,
            'gambar' => $pGambar ?: 'default.jpg'
        ];
    } else {
        mysqli_stmt_close($stmt);
        header('Location: index.php');
        exit;
    }
    mysqli_stmt_close($stmt);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $jenisHewan = $_POST['jenis_hewan'] ?? 'kucing';
    $kategori = $_POST['kategori'] ?? 'makanan';
    $beratGram = (int)($_POST['berat_gram'] ?? 0);
    $harga = (int)($_POST['harga'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $namaGambarFinal = $produk['gambar'];

    $hewanValid = ['kucing', 'anjing', 'hamster'];
    $kategoriValid = ['makanan', 'perlengkapan'];

    if ($nama === '') {
        $error = 'Nama produk wajib diisi.';
    } elseif (!in_array($jenisHewan, $hewanValid, true)) {
        $error = 'Jenis hewan tidak valid.';
    } elseif (!in_array($kategori, $kategoriValid, true)) {
        $error = 'Kategori produk tidak valid.';
    } elseif ($beratGram <= 0) {
        $error = 'Berat kemasan harus lebih dari 0 gram.';
    } elseif ($harga <= 0) {
        $error = 'Harga produk harus lebih dari 0.';
    } elseif ($stok < 0) {
        $error = 'Stok tidak boleh negatif.';
    }

    // Proses upload foto jika user memilih file gambar
    if ($error === '' && isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Gagal mengunggah gambar. Coba pilih file lain.';
        } elseif ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
            $error = 'Ukuran gambar maksimal 2 MB.';
        } else {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $extValid = ['jpg', 'jpeg', 'png', 'webp'];
            $cekGambar = @getimagesize($_FILES['gambar']['tmp_name']);

            if (!in_array($ext, $extValid, true) || $cekGambar === false) {
                $error = 'File harus berupa gambar berformat JPG, PNG, atau WEBP.';
            } else {
                $folderImg = __DIR__ . '/../assets/img/';
                if (!is_dir($folderImg)) {
                    mkdir($folderImg, 0755, true);
                }

                $namaBaru = 'produk_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderImg . $namaBaru)) {
                    // Hapus foto lama jika sedang edit dan bukan default.jpg
                    if ($isEdit && $produk['gambar'] !== 'default.jpg' && $produk['gambar'] !== '') {
                        $fileLama = $folderImg . basename($produk['gambar']);
                        if (is_file($fileLama)) {
                            @unlink($fileLama);
                        }
                    }
                    $namaGambarFinal = $namaBaru;
                } else {
                    $error = 'Gagal menyimpan file gambar ke folder assets/img/.';
                }
            }
        }
    }

    // Simpan ke database jika tidak ada error
    if ($error === '') {
        if ($isEdit) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE products SET nama = ?, jenis_hewan = ?, kategori = ?, berat_gram = ?, harga = ?, stok = ?, deskripsi = ?, gambar = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "sssiiissi", $nama, $jenisHewan, $kategori, $beratGram, $harga, $stok, $deskripsi, $namaGambarFinal, $id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                header('Location: index.php?msg=edit');
                exit;
            }
            $error = 'Gagal memperbarui produk di database.';
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO products (nama, jenis_hewan, kategori, berat_gram, harga, stok, deskripsi, gambar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "sssiiiss", $nama, $jenisHewan, $kategori, $beratGram, $harga, $stok, $deskripsi, $namaGambarFinal);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                header('Location: index.php?msg=tambah');
                exit;
            }
            $error = 'Gagal menyimpan produk baru ke database.';
        }
    }

    // Pertahankan isian form jika ada error
    $produk['nama'] = $nama;
    $produk['jenis_hewan'] = $jenisHewan;
    $produk['kategori'] = $kategori;
    $produk['berat_gram'] = $beratGram;
    $produk['harga'] = $harga;
    $produk['stok'] = $stok;
    $produk['deskripsi'] = $deskripsi;
}

$pathGambarSekarang = '';
if ($produk['gambar'] !== 'default.jpg' && $produk['gambar'] !== '' && file_exists(__DIR__ . '/../assets/img/' . basename($produk['gambar']))) {
    $pathGambarSekarang = '../assets/img/' . basename($produk['gambar']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit Produk' : 'Tambah Produk' ?> — Admin ZPetshop</title>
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
                <h1><?= $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' ?></h1>
                <p>Isi detail produk dengan lengkap agar muncul rapi di katalog pembeli.</p>
            </div>
            <a href="index.php" class="btn btn-outline">&larr; Kembali</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="admin-card" style="max-width: 760px;">
            <form method="POST" action="produk_form.php<?= $isEdit ? '?id=' . (int)$id : '' ?>" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nama">Nama Produk</label>
                    <input type="text" id="nama" name="nama" placeholder="Contoh: Whiskas Ocean Fish 1.2 kg" value="<?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="jenis_hewan">Jenis Hewan</label>
                        <select id="jenis_hewan" name="jenis_hewan" required>
                            <option value="kucing" <?= $produk['jenis_hewan'] === 'kucing' ? 'selected' : '' ?>>Kucing</option>
                            <option value="anjing" <?= $produk['jenis_hewan'] === 'anjing' ? 'selected' : '' ?>>Anjing</option>
                            <option value="hamster" <?= $produk['jenis_hewan'] === 'hamster' ? 'selected' : '' ?>>Hamster</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori" required>
                            <option value="makanan" <?= $produk['kategori'] === 'makanan' ? 'selected' : '' ?>>Makanan</option>
                            <option value="perlengkapan" <?= $produk['kategori'] === 'perlengkapan' ? 'selected' : '' ?>>Perlengkapan</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-3">
                    <div class="form-group">
                        <label for="berat_gram">Berat Kemasan (gram)</label>
                        <input type="number" id="berat_gram" name="berat_gram" min="1" value="<?= (int)$produk['berat_gram'] ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="harga">Harga (Rp)</label>
                        <input type="number" id="harga" name="harga" min="100" step="100" value="<?= (int)$produk['harga'] ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="stok">Stok (pcs)</label>
                        <input type="number" id="stok" name="stok" min="0" value="<?= (int)$produk['stok'] ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Produk</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4" placeholder="Jelaskan keunggulan, rasa, atau cara pakai produk..."><?= htmlspecialchars($produk['deskripsi'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="gambar">Foto Produk (Opsional — JPG / PNG / WEBP, maks 2 MB)</label>
                    <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp">
                    <div class="img-preview-box">
                        <img id="previewImg" src="<?= htmlspecialchars($pathGambarSekarang, ENT_QUOTES, 'UTF-8') ?>" alt="Preview foto" style="<?= $pathGambarSekarang !== '' ? 'display:block;' : 'display:none;' ?>">
                        <span id="previewEmpty" style="<?= $pathGambarSekarang !== '' ? 'display:none;' : 'display:block;' ?>">Belum ada foto (katalog akan menampilkan ikon hewan otomatis).</span>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1; padding: 11px;">
                        <?= $isEdit ? 'Simpan Perubahan' : 'Tambahkan Produk' ?>
                    </button>
                    <a href="index.php" class="btn btn-outline" style="flex: 0.4; padding: 11px;">Batal</a>
                </div>
            </form>
        </section>
    </main>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Panel Administrator</div>
    </footer>

    <script>
        const inputGambar = document.getElementById('gambar');
        const previewImg = document.getElementById('previewImg');
        const previewEmpty = document.getElementById('previewEmpty');

        inputGambar.addEventListener('change', () => {
            const file = inputGambar.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                previewEmpty.style.display = 'none';
            };
            reader.readAsDataURL(file);
        });
    </script>
</body>
</html>