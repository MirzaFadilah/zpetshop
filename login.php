<?php
require_once 'config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'admin' && file_exists('admin/index.php')) {
        header('Location: admin/index.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$error = '';
$sukses = '';
$email = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $sukses = 'Pendaftaran berhasil! Silakan login dengan email dan password yang baru dibuat.';
} elseif (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $sukses = 'Kamu berhasil logout dari akun ZPetshop.';
} elseif (isset($_GET['pesan']) && $_GET['pesan'] === 'login_dulu') {
    $error = 'Silakan login terlebih dahulu untuk melanjutkan.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $id, $nama, $userEmail, $hashedPassword, $role);
        $ditemukan = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if ($ditemukan && password_verify($password, $hashedPassword)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$id;
            $_SESSION['user_nama'] = $nama;
            $_SESSION['user_email'] = $userEmail;
            $_SESSION['user_role'] = $role;

            if ($role === 'admin' && file_exists('admin/index.php')) {
                header('Location: admin/index.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $error = 'Email atau password salah.';
        }
    }
}

$totalKeranjang = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — ZPetshop</title>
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
                <a href="login.php" class="nav-link active">Login</a>
            </nav>
        </div>
    </header>

    <main class="container auth-wrapper">
        <section class="auth-card">
            <div class="auth-header">
                <h1>Masuk ke ZPetshop</h1>
                <p>Gunakan akun pembeli atau akun admin kamu untuk melanjutkan.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($sukses, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="contoh@email.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                        <button type="button" class="toggle-pass" data-target="password">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>

            <p class="auth-footer">
                Belum punya akun? <a href="register.php">Daftar gratis</a>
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