<?php
require_once __DIR__ . '/../middlewares/require_login.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['product_id'])) {
    header('Location: /febstore/index.php');
    exit;
}

$productId = (int) $_POST['product_id'];

// ambil info produk + penjual
$stmt = $pdo->prepare("
    SELECT p.*, u.id AS seller_id
    FROM products p
    JOIN users u ON u.id = p.seller_id
    WHERE p.id = ?
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /febstore/index.php');
    exit;
}

$sellerId = $product['seller_id'];
$price    = $product['price'];

try {
    $pdo->beginTransaction();

    // buat order "dummy" khusus untuk percakapan ini
    $code = 'CHAT' . date('His');

    $stmt = $pdo->prepare("
        INSERT INTO orders (code, buyer_id, seller_id, total)
        VALUES (?,?,?,?)
    ");
    $stmt->execute([$code, $currentUserId, $sellerId, $price]);
    $orderId = $pdo->lastInsertId();

    // simpan 1 item produk di order_items (qty default 1)
    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, qty, price)
        VALUES (?,?,?,?)
    ");
    $stmtItem->execute([$orderId, $productId, 1, $price]);

    // TIDAK mengurangi stok di sini, karena ini baru chat/negosiasi
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    // kalau gagal, balik ke detail
    header('Location: /febstore/detail.php?id=' . $productId);
    exit;
}

// langsung arahkan ke halaman chat untuk order ini
header('Location: /febstore/chat.php?order_id=' . $orderId);
exit;
