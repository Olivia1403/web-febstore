<?php
require_once __DIR__ . '/middlewares/require_login.php';
require_once __DIR__ . '/partials/header.php';
?>

<h5 class="fw-bold mb-3">Keranjang Belanja</h5>

<?php
if (!empty($_SESSION['cart_error'])) {
    echo '<div class="alert alert-warning">'.htmlspecialchars($_SESSION['cart_error']).'</div>';
    unset($_SESSION['cart_error']);
}

$stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND is_checked_out = 0");
$stmt->execute([$currentUserId]);
$cart = $stmt->fetch();

if (!$cart) {
    echo '<p class="text-muted">Keranjang belanja masih kosong.</p>';
    require_once __DIR__ . '/partials/footer.php'; exit;
}

$cartId = $cart['id'];

$stmt = $pdo->prepare("
    SELECT ci.*, p.name, p.image_url, p.seller_id, u.name AS seller_name
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    JOIN users u ON u.id = p.seller_id
    WHERE ci.cart_id = ?
");
$stmt->execute([$cartId]);
$items = $stmt->fetchAll();

$total = 0;
foreach ($items as $it) {
    $total += $it['qty'] * $it['price'];
}
?>

<?php foreach ($items as $it): ?>
<div class="card mb-2 shadow-sm border-0">
  <div class="card-body d-flex">
    <?php if ($it['image_url']): ?>
      <img src="<?= htmlspecialchars($it['image_url']) ?>" class="rounded me-2"
           style="width:70px;height:70px;object-fit:cover;">
    <?php endif; ?>
    <div class="flex-grow-1">
      <div class="d-flex justify-content-between">
        <div>
          <div class="fw-semibold"><?= htmlspecialchars($it['name']) ?></div>
          <small class="text-muted">by <?= htmlspecialchars($it['seller_name']) ?></small>
          <div class="mt-1"><?= rupiah($it['price']); ?></div>
        </div>
        <form method="post" action="actions/remove_cart_item.php" class="ms-2">
          <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
          <button class="btn btn-link text-danger p-0">
            <i class="bi bi-trash"></i>
          </button>
        </form>
      </div>
      <div class="d-flex justify-content-between align-items-center mt-2">
        <div class="btn-group btn-group-sm">
          <form method="post" action="actions/update_cart_item.php">
            <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
            <input type="hidden" name="action" value="minus">
            <button class="btn btn-outline-secondary">-</button>
          </form>
          <span class="px-2"><?= $it['qty'] ?></span>
          <form method="post" action="actions/update_cart_item.php">
            <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
            <input type="hidden" name="action" value="plus">
            <button class="btn btn-outline-secondary">+</button>
          </form>
        </div>
        <a href="chat.php?cart_id=<?= $cartId ?>"
           class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-chat-dots me-1"></i> Chat
        </a>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<div class="card mt-3 shadow-sm border-0">
  <div class="card-body">
    <h6 class="fw-semibold mb-3">Ringkasan Belanja</h6>
    <div class="d-flex justify-content-between">
      <span>Total</span>
      <span class="fw-bold"><?= rupiah($total); ?></span>
    </div>
    <form method="post" action="actions/create_order.php" class="mt-3">
      <input type="hidden" name="cart_id" value="<?= $cartId ?>">
      <button class="btn btn-primary w-100">
        <i class="bi bi-chat-dots me-1"></i> Konfirmasi via Chat
      </button>
    </form>
    <small class="text-muted d-block mt-2">
      Pesanan akan dikonfirmasi melalui chat dengan penjual.
    </small>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
