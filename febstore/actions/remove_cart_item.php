<?php
require_once __DIR__ . '/../middlewares/require_login.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['item_id'])) {
    header('Location: /febstore/cart.php'); exit;
}

$itemId = (int) $_POST['item_id'];

$pdo->prepare("
    DELETE ci FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    WHERE ci.id = ? AND c.user_id = ?
")->execute([$itemId, $currentUserId]);

header('Location: /febstore/cart.php'); exit;
