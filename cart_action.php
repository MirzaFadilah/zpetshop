<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config/koneksi.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function hitungRingkasan($conn) {
    $totalItems = 0;
    $totalBerat = 0;
    $grandTotal = 0;
    $detailItem = [];

    if (empty($_SESSION['cart'])) {
        return [
            'total_items' => 0,
            'total_berat' => 0,
            'grand_total' => 0,
            'items' => []
        ];
    }

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $ids = array_filter($ids, function ($id) { return $id > 0; });

    if (empty($ids)) {
        $_SESSION['cart'] = [];
        return [
            'total_items' => 0,
            'total_berat' => 0,
            'grand_total' => 0,
            'items' => []
        ];
    }

    $idList = implode(',', $ids);
    $query = mysqli_query($conn, "SELECT id, harga, berat_gram, stok FROM products WHERE id IN ($idList)");

    $produkValid = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $produkValid[(int)$row['id']] = $row;
    }

    foreach ($_SESSION['cart'] as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;

        if (!isset($produkValid[$pid]) || $produkValid[$pid]['stok'] <= 0 || $qty <= 0) {
            unset($_SESSION['cart'][$pid]);
            continue;
        }

        if ($qty > (int)$produkValid[$pid]['stok']) {
            $qty = (int)$produkValid[$pid]['stok'];
            $_SESSION['cart'][$pid] = $qty;
        }

        $subtotal = (int)$produkValid[$pid]['harga'] * $qty;
        $totalItems += $qty;
        $totalBerat += (int)$produkValid[$pid]['berat_gram'] * $qty;
        $grandTotal += $subtotal;

        $detailItem[$pid] = [
            'qty' => $qty,
            'subtotal' => $subtotal
        ];
    }

    return [
        'total_items' => $totalItems,
        'total_berat' => $totalBerat,
        'grand_total' => $grandTotal,
        'items' => $detailItem
    ];
}

$action = $_POST['action'] ?? '';
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($action === 'add') {
    $stmt = mysqli_prepare($conn, "SELECT id, nama, stok FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($res);

    if (!$produk) {
        echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan.']);
        exit;
    }

    $stok = (int)$produk['stok'];
    $qtySekarang = (int)($_SESSION['cart'][$productId] ?? 0);

    if ($stok <= 0 || $qtySekarang + 1 > $stok) {
        $ringkasan = hitungRingkasan($conn);
        echo json_encode([
            'success' => false,
            'message' => 'Stok tidak mencukupi (maksimal ' . $stok . ' unit).',
            'total_items' => $ringkasan['total_items']
        ]);
        exit;
    }

    $_SESSION['cart'][$productId] = $qtySekarang + 1;
    $ringkasan = hitungRingkasan($conn);

    echo json_encode([
        'success' => true,
        'message' => $produk['nama'] . ' ditambahkan ke keranjang.',
        'total_items' => $ringkasan['total_items'],
        'total_berat' => $ringkasan['total_berat'],
        'grand_total' => $ringkasan['grand_total']
    ]);
    exit;
}

if ($action === 'update') {
    $qtyBaru = isset($_POST['qty']) ? (int)$_POST['qty'] : 0;

    if ($qtyBaru <= 0) {
        unset($_SESSION['cart'][$productId]);
        $ringkasan = hitungRingkasan($conn);
        echo json_encode([
            'success' => true,
            'removed' => true,
            'message' => 'Produk dihapus dari keranjang.',
            'total_items' => $ringkasan['total_items'],
            'total_berat' => $ringkasan['total_berat'],
            'grand_total' => $ringkasan['grand_total']
        ]);
        exit;
    }

    $stmt = mysqli_prepare($conn, "SELECT stok FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $productId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($res);

    if (!$produk) {
        unset($_SESSION['cart'][$productId]);
        $ringkasan = hitungRingkasan($conn);
        echo json_encode([
            'success' => false,
            'removed' => true,
            'message' => 'Produk sudah tidak tersedia.',
            'total_items' => $ringkasan['total_items'],
            'total_berat' => $ringkasan['total_berat'],
            'grand_total' => $ringkasan['grand_total']
        ]);
        exit;
    }

    $stok = (int)$produk['stok'];
    if ($qtyBaru > $stok) {
        $ringkasan = hitungRingkasan($conn);
        echo json_encode([
            'success' => false,
            'message' => 'Jumlah melebihi stok tersedia (' . $stok . ' unit).',
            'item_qty' => $_SESSION['cart'][$productId] ?? $stok,
            'total_items' => $ringkasan['total_items'],
            'total_berat' => $ringkasan['total_berat'],
            'grand_total' => $ringkasan['grand_total']
        ]);
        exit;
    }

    $_SESSION['cart'][$productId] = $qtyBaru;
    $ringkasan = hitungRingkasan($conn);
    $itemData = $ringkasan['items'][$productId] ?? ['qty' => 0, 'subtotal' => 0];

    echo json_encode([
        'success' => true,
        'removed' => false,
        'item_qty' => $itemData['qty'],
        'item_subtotal' => $itemData['subtotal'],
        'total_items' => $ringkasan['total_items'],
        'total_berat' => $ringkasan['total_berat'],
        'grand_total' => $ringkasan['grand_total']
    ]);
    exit;
}

if ($action === 'remove') {
    unset($_SESSION['cart'][$productId]);
    $ringkasan = hitungRingkasan($conn);

    echo json_encode([
        'success' => true,
        'message' => 'Produk dihapus dari keranjang.',
        'total_items' => $ringkasan['total_items'],
        'total_berat' => $ringkasan['total_berat'],
        'grand_total' => $ringkasan['grand_total']
    ]);
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    echo json_encode([
        'success' => true,
        'message' => 'Keranjang berhasil dikosongkan.',
        'total_items' => 0,
        'total_berat' => 0,
        'grand_total' => 0
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali.']);
?>