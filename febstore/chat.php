<?php
require_once __DIR__ . '/middlewares/require_login.php';
require_once __DIR__ . '/partials/header.php';
?>

<?php
$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
$cartId  = isset($_GET['cart_id']) ? (int) $_GET['cart_id'] : 0;

if ($cartId && !$orderId) {
    echo '<p class="mb-3">Silakan klik "Konfirmasi via Chat" di halaman Keranjang untuk membuat transaksi.</p>';
    require_once __DIR__ . '/partials/footer.php'; exit;
}

$stmt = $pdo->prepare("
    SELECT o.*, ub.name AS buyer_name, us.name AS seller_name
    FROM orders o
    JOIN users ub ON ub.id = o.buyer_id
    JOIN users us ON us.id = o.seller_id
    WHERE o.id = ? AND (o.buyer_id = ? OR o.seller_id = ?)
");
$stmt->execute([$orderId, $currentUserId, $currentUserId]);
$order = $stmt->fetch();

if (!$order) {
    echo '<p>Transaksi tidak ditemukan atau Anda tidak berhak mengakses.</p>';
    require_once __DIR__ . '/partials/footer.php'; exit;
}

$stmt = $pdo->prepare("
    SELECT p.name, oi.qty
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT c.*, u.name AS sender_name
    FROM chats c
    JOIN users u ON u.id = c.sender_id
    WHERE c.order_id = ?
    ORDER BY c.created_at ASC
");
$stmt->execute([$orderId]);
$messages = $stmt->fetchAll();
?>

<h5 class="fw-bold text-center mb-1">Chat dengan Penjual</h5>
<p class="text-center text-muted mb-3">
  Chat tentang:
  <?php foreach ($items as $idx => $it): ?>
    <?= htmlspecialchars($it['name']) ?><?= $idx < count($items) - 1 ? ', ' : '' ?>
  <?php endforeach; ?>
</p>

<div class="chat-box mb-3">
  <?php if (!$messages): ?>
    <div class="text-center text-muted">
      Mulai chat dengan penjual untuk konfirmasi pesanan
    </div>
  <?php endif; ?>

  <?php foreach ($messages as $m):
      $isMe = $m['sender_id'] == $currentUserId;
  ?>
    <div class="message <?= $isMe ? 'me' : 'other'; ?>">
      <div class="bubble">
        <div class="small fw-semibold">
          <?= $isMe ? 'Saya' : htmlspecialchars($m['sender_name']); ?>
        </div>
        <div><?= nl2br(htmlspecialchars($m['message'])); ?></div>
        <div class="small text-muted">
          <?= date('H:i', strtotime($m['created_at'])); ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<form method="post" action="actions/send_message.php" class="d-flex">
  <input type="hidden" name="order_id" value="<?= $orderId ?>">
  <input type="text" name="message" class="form-control me-2" placeholder="Ketik pesan..." required>
  <button class="btn btn-primary"><i class="bi bi-send-fill"></i></button>
</form>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
