<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// hitung item cart kalau sudah login
$cartCount = 0;
if ($currentUserId) {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.qty),0) AS jml
        FROM carts c
        LEFT JOIN cart_items ci ON ci.cart_id = c.id
        WHERE c.user_id = ? AND c.is_checked_out = 0
    ");
    $stmt->execute([$currentUserId]);
    $cartCount = (int) $stmt->fetch()['jml'];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>FEBStore</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background:#f5f5f5; }
        .navbar-brand img { height:32px; margin-right:8px; }
        .card-product img { height:140px; object-fit:cover; }
        .badge-role { position:fixed;bottom:12px;right:12px;border-radius:999px; }
        .chat-box { height:320px; overflow-y:auto; background:#fff;
                    border-radius:12px; border:1px solid #eee; padding:16px; }
        .message.me { text-align:right; }
        .message .bubble { display:inline-block;padding:8px 12px;border-radius:12px;margin-bottom:4px; }
        .message.me .bubble { background:#0d6efd;color:#fff;border-bottom-right-radius:0; }
        .message.other .bubble { background:#e9ecef;border-bottom-left-radius:0; }
    </style>
</head>
<body>
<nav class="navbar bg-white shadow-sm sticky-top">
  <div class="container-fluid px-3">
    <a class="navbar-brand d-flex align-items-center" href="/febstore/index.php">
      <img src="/febstore/assets/logo.png" alt="Logo">
      <span class="fw-semibold">FEBStore</span>
    </a>
    <div class="d-flex align-items-center gap-3">
      <?php if ($currentUserId): ?>
        <span class="small text-muted d-none d-sm-inline">
          Hi, <?= htmlspecialchars($currentUserName) ?>
        </span>
        <a href="/febstore/cart.php" class="position-relative text-dark me-1">
          <i class="bi bi-cart3 fs-5"></i>
          <?php if ($cartCount > 0): ?>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark">
            <?= $cartCount ?>
          </span>
          <?php endif; ?>
        </a>
      <?php endif; ?>
      <button class="btn btn-outline-secondary border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
        <i class="bi bi-list fs-4"></i>
      </button>
    </div>
  </div>
</nav>

<div class="offcanvas offcanvas-end" tabindex="-1" id="mobileMenu">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title">Menu</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <div class="list-group">
      <a href="/febstore/index.php" class="list-group-item list-group-item-action">
        <i class="bi bi-box-seam me-2"></i> Marketplace
      </a>

      <?php if ($currentUserId): ?>
        <a href="/febstore/add_product.php" class="list-group-item list-group-item-action">
          <i class="bi bi-plus-lg me-2"></i> Jual Makanan
        </a>
        <a href="/febstore/cart.php" class="list-group-item list-group-item-action">
          <i class="bi bi-cart3 me-2"></i> Keranjang Belanja
        </a>
        <!-- Profil Saya sekarang AKTIF, tidak disabled -->
        <a href="/febstore/profile.php" class="list-group-item list-group-item-action">
          <i class="bi bi-person me-2"></i> Profil Saya
        </a>
      <?php else: ?>
        <a href="/febstore/auth/login.php" class="list-group-item list-group-item-action">
          <i class="bi bi-box-arrow-in-right me-2"></i> Masuk
        </a>
        <a href="/febstore/auth/register.php" class="list-group-item list-group-item-action">
          <i class="bi bi-person-plus me-2"></i> Daftar
        </a>
      <?php endif; ?>

      <?php if ($currentUserRole === 'admin'): ?>
        <a href="/febstore/admin/dashboard.php" class="list-group-item list-group-item-action mt-3">
          <i class="bi bi-speedometer2 me-2"></i> Dashboard Admin
        </a>
      <?php endif; ?>

      <?php if ($currentUserId): ?>
        <a href="/febstore/auth/logout.php" class="list-group-item list-group-item-action mt-3">
          <i class="bi bi-box-arrow-right me-2"></i> Keluar
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="container my-3">

<?php if ($currentUserId): ?>
  <button class="btn btn-warning badge-role">
    <?php if ($currentUserRole === 'admin'): ?>
      <i class="bi bi-person-badge me-1"></i> Admin
    <?php else: ?>
      <i class="bi bi-hourglass-split me-1"></i> Mahasiswa
    <?php endif; ?>
  </button>
<?php endif; ?>
