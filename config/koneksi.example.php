<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Salin file ini menjadi koneksi.php lalu isi sesuai database Anda
$host = "localhost";
$user = "root";
$pass = "";
$db   = "zpetshop";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    error_log("Koneksi DB gagal: " . mysqli_connect_error());
    die("Sistem sedang mengalami gangguan koneksi.");
}

mysqli_set_charset($conn, "utf8mb4");

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>