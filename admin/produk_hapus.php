<?php
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Ambil nama file foto dulu sebelum data dihapus
$stmtCek = mysqli_prepare($conn, "SELECT gambar FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtCek, "i", $id);
mysqli_stmt_execute($stmtCek);
mysqli_stmt_bind_result($stmtCek, $gambarLama);
$ada = mysqli_stmt_fetch($stmtCek);
mysqli_stmt_close($stmtCek);

if ($ada) {
    $stmtDel = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmtDel, "i", $id);
    if (mysqli_stmt_execute($stmtDel)) {
        if ($gambarLama && $gambarLama !== 'default.jpg') {
            $path = __DIR__ . '/../assets/img/' . basename($gambarLama);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
    mysqli_stmt_close($stmtDel);
}

header('Location: index.php?msg=hapus');
exit;
?>