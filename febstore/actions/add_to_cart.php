<?php
require_once __DIR__ . '/../middlewares/require_login.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['product_id'])) {
    header('Location: /febstore/index.php'); exit;
}

$productId = (int) $_POST['product_id'];

$stmt = $pdo->prepare("SELECT price, seller_id FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();
if (!$product) { header('Location: /febstore/index.php'); exit; }

$price    = $product['price'];
$sellerId = $product['seller_id'];

// cari cart aktif
$stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND is_checked_out = 0");
$stmt->execute([$currentUserId]);
$cart = $stmt->fetch();

if ($cart) {
    $cartId = $cart['id'];

    // cek aturan satu penjual per keranjang
    $stmt = $pdo->prepare("
        SELECT DISTINCT p.seller_id
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.cart_id = ?
    ");
    $stmt->execute([$cartId]);
    $existingSellers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if ($existingSellers && !in_array($sellerId, $existingSellers)) {
        $_SESSION['cart_error'] = 'Maaf, 1 keranjang hanya boleh berisi produk dari 1 penjual. Selesaikan atau kosongkan keranjang dulu.';
        header('Location: /febstore/cart.php'); exit;
    }
} else {
    $stmt = $pdo->prepare("INSERT INTO carts (user_id) VALUES (?)");
    $stmt->execute([$currentUserId]);
    $cartId = $pdo->lastInsertId();
}

// cek item
$stmt = $pdo->prepare("SELECT id, qty FROM cart_items WHERE cart_id = ? AND product_id = ?");
$stmt->execute([$cartId, $productId]);
$item = $stmt->fetch();

if ($item) {
    $pdo->prepare("UPDATE cart_items SET qty = qty + 1 WHERE id = ?")
        ->execute([$item['id']]);
} else {
    $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, qty, price)
                   VALUES (?,?,1,?)")
        ->execute([$cartId, $productId, $price]);
}

header('Location: /febstore/cart.php'); exit;
