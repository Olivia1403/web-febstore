<?php
require_once __DIR__ . '/../middlewares/require_login.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['item_id'])) {
    header('Location: /febstore/cart.php'); exit;
}

$itemId = (int) $_POST['item_id'];
$action = $_POST['action'] ?? '';

$stmt = $pdo->prepare("
    SELECT ci.*, c.user_id
    FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    WHERE ci.id = ?
");
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item || $item['user_id'] != $currentUserId) {
    header('Location: /febstore/cart.php'); exit;
}

$qty = $item['qty'];
if ($action === 'plus')  $qty++;
if ($action === 'minus') $qty--;

if ($qty <= 0) {
    $pdo->prepare("DELETE FROM cart_items WHERE id = ?")->execute([$itemId]);
} else {
    $pdo->prepare("UPDATE cart_items SET qty = ? WHERE id = ?")
        ->execute([$qty, $itemId]);
}

header('Location: /febstore/cart.php'); exit;
