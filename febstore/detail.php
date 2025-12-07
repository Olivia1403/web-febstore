<?php
require_once __DIR__ . '/partials/header.php';

// ambil id produk dari URL
$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($productId <= 0) {
    echo '<p>Produk tidak ditemukan.</p>';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

// ambil detail produk
$stmt = $pdo->prepare("
    SELECT p.*, u.name AS seller_name, u.email AS seller_email, c.name AS category_name, u.id AS seller_id
    FROM products p
    JOIN users u ON u.id = p.seller_id
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = ?
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    echo '<p>Produk tidak ditemukan.</p>';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

// tentukan status stok untuk badge
$statusText  = 'Tersedia';
$statusClass = 'success';

if ($product['stock'] <= 0) {
    $statusText  = 'Habis';
    $statusClass = 'secondary';
} elseif ($product['stock'] <= 5) {
    $statusText  = 'Stok menipis';
    $statusClass = 'danger';
}

// buat flag apakah bisa dibeli
$canBuy = $product['stock'] > 0;
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb small">
    <li class="breadcrumb-item">
      <a href="index.php">Marketplace</a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">
      <?= htmlspecialchars($product['name']) ?>
    </li>
  </ol>
</nav>

<div class="row g-3">
  <div class="col-12 col-md-5">
    <div class="card shadow-sm border-0">
      <?php if (!empty($product['image_url'])): ?>
      <img src="<?= htmlspecialchars($product['image_url']) ?>"
           class="card-img-top"
           style="max-height:280px;object-fit:cover;"
           alt="<?= htmlspecialchars($product['name']) ?>">
      <?php else: ?>
      <div class="p-5 text-center text-muted">
        Tidak ada gambar
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-md-7">
    <h5 class="fw-bold mb-1"><?= htmlspecialchars($product['name']) ?></h5>
    <div class="mb-2">
      <span class="badge text-bg-warning text-dark me-1">
        <?= htmlspecialchars($product['category_name']) ?>
      </span>
      <span class="badge text-bg-<?= $statusClass ?>">
        <?= $statusText ?>
      </span>
    </div>

    <div class="mb-2">
      <span class="fs-5 fw-semibold"><?= rupiah($product['price']); ?></span>
    </div>
    <div class="mb-2 text-muted">
      Stok tersedia:
      <strong><?= $product['stock'] ?></strong>
    </div>

    <div class="mb-3">
      <div class="small text-muted">Penjual</div>
      <div class="fw-semibold"><?= htmlspecialchars($product['seller_name']) ?></div>
      <div class="small text-muted"><?= htmlspecialchars($product['seller_email']) ?></div>
    </div>

    <div class="mb-3">
      <div class="small text-muted mb-1">Deskripsi</div>
      <div>
        <?= nl2br(htmlspecialchars($product['description'] ?: 'Belum ada deskripsi.')); ?>
      </div>
    </div>

    <?php if ($currentUserId): ?>
      <div class="d-flex flex-column flex-sm-row gap-2">
        <!-- Tambah ke Keranjang -->
        <form method="post" action="actions/add_to_cart.php" class="flex-grow-1">
          <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
          <button class="btn btn-primary w-100"
                  <?= $canBuy ? '' : 'disabled' ?>>
            <i class="bi bi-cart-plus me-1"></i>
            <?= $canBuy ? 'Tambah ke Keranjang' : 'Stok Habis' ?>
          </button>
        </form>

        <!-- Chat Penjual langsung dari detail -->
        <form method="post" action="actions/start_chat.php">
          <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
          <button class="btn btn-outline-secondary w-100">
            <i class="bi bi-chat-dots me-1"></i> Chat Penjual
          </button>
        </form>
      </div>
      <small class="text-muted d-block mt-1">
        Chat penjual untuk tanya detail atau negosiasi sebelum checkout.
      </small>
    <?php else: ?>
      <a href="/febstore/auth/login.php" class="btn btn-primary w-100">
        Masuk untuk memesan atau chat penjual
      </a>
    <?php endif; ?>

  </div>
</div>

<hr class="my-4">

<?php
// produk lain dari penjual yang sama
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.seller_id = ? AND p.id <> ?
    ORDER BY p.created_at DESC
    LIMIT 4
");
$stmt->execute([$product['seller_id'], $productId]);
$otherProducts = $stmt->fetchAll();
?>

<?php if ($otherProducts): ?>
<h6 class="fw-semibold mb-3">Produk lain dari penjual ini</h6>
<div class="row g-3 row-cols-2 row-cols-md-4">
  <?php foreach ($otherProducts as $op): ?>
    <div class="col">
      <div class="card card-product shadow-sm border-0 h-100">
        <?php if (!empty($op['image_url'])): ?>
        <a href="detail.php?id=<?= $op['id'] ?>">
          <img src="<?= htmlspecialchars($op['image_url']) ?>"
               class="card-img-top"
               style="height:100px;object-fit:cover;"
               alt="<?= htmlspecialchars($op['name']) ?>">
        </a>
        <?php endif; ?>
        <div class="card-body p-2">
          <h6 class="mb-1 text-truncate" title="<?= htmlspecialchars($op['name']) ?>">
            <a href="detail.php?id=<?= $op['id'] ?>" class="text-decoration-none text-dark">
              <?= htmlspecialchars($op['name']) ?>
            </a>
          </h6>
          <small class="text-muted d-block mb-1">
            <?= htmlspecialchars($op['category_name']) ?>
          </small>
          <div class="fw-semibold small"><?= rupiah($op['price']); ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
