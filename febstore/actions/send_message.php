<?php
require_once __DIR__ . '/../middlewares/require_login.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_POST['order_id']) || empty($_POST['message'])) {
    header('Location: /febstore/index.php'); exit;
}

$orderId = (int) $_POST['order_id'];
$message = trim($_POST['message']);

$stmt = $pdo->prepare("
    SELECT id FROM orders
    WHERE id = ? AND (buyer_id = ? OR seller_id = ?)
");
$stmt->execute([$orderId, $currentUserId, $currentUserId]);
if (!$stmt->fetch()) {
    header('Location: /febstore/index.php'); exit;
}

$stmt = $pdo->prepare("
    INSERT INTO chats (order_id,sender_id,message) VALUES (?,?,?)
");
$stmt->execute([$orderId, $currentUserId, $message]);

header('Location: /febstore/chat.php?order_id=' . $orderId);
exit;
