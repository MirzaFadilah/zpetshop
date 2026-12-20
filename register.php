<?php
require_once 'config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$nama = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $email === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = 'Email ini sudah terdaftar. Silakan gunakan email lain atau langsung login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';

            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssss", $nama, $email, $hash, $role);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_stmt_close($cek);
                header('Location: login.php?registered=1');
                exit;
            } else {
                $error = 'Terjadi kesalahan saat menyimpan akun. Silakan coba lagi.';
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($cek);
    }
}

$totalKeranjang = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — ZPetshop</title>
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
                <a href="login.php" class="nav-link">Login</a>
            </nav>
        </div>
    </header>

    <main class="container auth-wrapper">
        <section class="auth-card">
            <div class="auth-header">
                <h1>Buat Akun Pembeli</h1>
                <p>Daftar gratis untuk melanjutkan belanja dan melihat riwayat pesanan di ZPetshop.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate>
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Contoh: Budi Santoso" value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="contoh@email.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password (minimal 6 karakter)</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                        <button type="button" class="toggle-pass" data-target="password">Lihat</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password">Ulangi Password</label>
                    <div class="password-wrap">
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ketik ulang password" required>
                        <button type="button" class="toggle-pass" data-target="konfirmasi_password">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
            </form>

            <p class="auth-footer">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </p>
        </section>
    </main>

    <footer>
        <div class="container">&copy; 2026 ZPetshop — Toko Makanan &amp; Perlengkapan Hewan</div>
    </footer>

    <script>
        document.querySelectorAll('.toggle-pass').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.target);
                if (!input) return;
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                btn.textContent = isHidden ? 'Tutup' : 'Lihat';
            });
        });
    </script>
</body>
</html>