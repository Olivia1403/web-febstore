<?php
require_once __DIR__ . '/../middlewares/require_login.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['cart_id'])) {
    header('Location: /febstore/cart.php'); exit;
}
$cartId = (int) $_POST['cart_id'];

$stmt = $pdo->prepare("
    SELECT c.*, ci.*, p.seller_id, p.id AS pid
    FROM carts c
    JOIN cart_items ci ON ci.cart_id = c.id
    JOIN products p ON p.id = ci.product_id
    WHERE c.id = ? AND c.user_id = ?
");
$stmt->execute([$cartId, $currentUserId]);
$rows = $stmt->fetchAll();
if (!$rows) { header('Location: /febstore/cart.php'); exit; }

// pastikan hanya 1 penjual
$sellerIds = array_unique(array_column($rows, 'seller_id'));
if (count($sellerIds) > 1) {
    $_SESSION['cart_error'] = 'Keranjang mengandung beberapa penjual. Hapus sebagian item agar hanya 1 penjual.';
    header('Location: /febstore/cart.php'); exit;
}

$sellerId = $sellerIds[0];
$total = 0;
foreach ($rows as $r) { $total += $r['qty'] * $r['price']; }

try {
    $pdo->beginTransaction();

    $code = 'TRX' . date('His');
    $stmt = $pdo->prepare("
        INSERT INTO orders (code,buyer_id,seller_id,total)
        VALUES (?,?,?,?)
    ");
    $stmt->execute([$code, $currentUserId, $sellerId, $total]);
    $orderId = $pdo->lastInsertId();

    $stmtItem  = $pdo->prepare("INSERT INTO order_items (order_id,product_id,qty,price) VALUES (?,?,?,?)");
    $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

    foreach ($rows as $r) {
        $stmtItem->execute([$orderId, $r['pid'], $r['qty'], $r['price']]);
        $stmtStock->execute([$r['qty'], $r['pid']]);
    }

    $pdo->prepare("UPDATE carts SET is_checked_out = 1 WHERE id = ?")->execute([$cartId]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    die('Gagal membuat pesanan: ' . $e->getMessage());
}

header('Location: /febstore/chat.php?order_id=' . $orderId);
exit;
