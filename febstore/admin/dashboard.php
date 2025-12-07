<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($currentUserRole !== 'admin') {
    header('Location: /febstore/index.php');
    exit;
}
require_once __DIR__ . '/../partials/header.php';

// paksa badge admin di pojok
$_SESSION['role'] = 'admin';
$currentUserRole  = 'admin';
?>

<h5 class="fw-bold mb-1">Dashboard Admin</h5>
<p class="text-muted mb-3">Monitoring aktivitas FEBStore</p>

<div class="d-flex justify-content-end mb-3">
  <a href="#" class="btn btn-primary">
    <i class="bi bi-download me-1"></i> Export Data
  </a>
</div>

<?php
$totalProduk     = $pdo->query("SELECT COUNT(*) AS c FROM products")->fetch()['c'];
$penjualAktif    = $pdo->query("SELECT COUNT(DISTINCT seller_id) AS c FROM products")->fetch()['c'];
$totalTransaksi  = $pdo->query("
    SELECT COUNT(*) AS c FROM orders
    WHERE MONTH(created_at) = MONTH(CURDATE())
      AND YEAR(created_at)  = YEAR(CURDATE())
")->fetch()['c'];
$totalPendapatan = $pdo->query("SELECT COALESCE(SUM(total),0) AS s FROM orders")->fetch()['s'];
?>

<div class="row g-2 mb-3">
  <div class="col-12">
    <div class="card shadow-sm border-0">
      <div class="card-body d-flex justify-content-between">
        <div>
          <div class="text-muted small">Total Produk</div>
          <div class="fs-4 fw-bold"><?= $totalProduk ?></div>
        </div>
        <i class="bi bi-box-seam fs-3 text-secondary"></i>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card shadow-sm border-0">
      <div class="card-body d-flex justify-content-between">
        <div>
          <div class="text-muted small">Penjual Aktif</div>
          <div class="fs-4 fw-bold"><?= $penjualAktif ?></div>
        </div>
        <i class="bi bi-people fs-3 text-secondary"></i>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card shadow-sm border-0">
      <div class="card-body d-flex justify-content-between">
        <div>
          <div class="text-muted small">Total Transaksi (bulan ini)</div>
          <div class="fs-4 fw-bold"><?= $totalTransaksi ?></div>
        </div>
        <i class="bi bi-cart-check fs-3 text-secondary"></i>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="text-muted small">Total Pendapatan</div>
        <div class="fs-4 fw-bold"><?= rupiah($totalPendapatan); ?></div>
      </div>
    </div>
  </div>
</div>

<?php
// transaksi terbaru
$stmt = $pdo->query("
    SELECT o.code, ub.name AS buyer, p.name AS product, o.created_at
    FROM orders o
    JOIN users ub     ON ub.id = o.buyer_id
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p   ON p.id = oi.product_id
    ORDER BY o.created_at DESC
    LIMIT 8
");
$trx = $stmt->fetchAll();

// stok menipis
$stmt = $pdo->query("
    SELECT p.name, u.name AS seller_name, c.name AS category_name, p.stock
    FROM products p
    JOIN users u ON u.id = p.seller_id
    JOIN categories c ON c.id = p.category_id
    WHERE p.stock <= 5
    ORDER BY p.stock ASC
");
$lowStocks = $stmt->fetchAll();
?>

<div class="card shadow-sm border-0 mb-3">
  <div class="card-body">
    <h6 class="fw-semibold mb-2">Transaksi Terbaru</h6>
    <p class="text-muted small mb-2">Daftar transaksi yang sedang berlangsung</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>ID Transaksi</th>
            <th>Pembeli</th>
            <th>Produk</th>
            <th>Waktu</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($trx as $t): ?>
          <tr>
            <td><?= htmlspecialchars($t['code']); ?></td>
            <td><?= htmlspecialchars($t['buyer']); ?></td>
            <td><?= htmlspecialchars($t['product']); ?></td>
            <td><?= date('d/m H:i', strtotime($t['created_at'])); ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$trx): ?>
            <tr><td colspan="4" class="text-center text-muted">Belum ada transaksi.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card shadow-sm border-0 mb-3">
  <div class="card-body">
    <h6 class="fw-semibold mb-2 text-danger">
      <i class="bi bi-exclamation-circle me-1"></i> Peringatan Stok
    </h6>
    <p class="text-muted small mb-2">Produk dengan stok menipis</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Produk</th>
            <th>Penjual</th>
            <th>Kategori</th>
            <th>Stok</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lowStocks as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s['name']); ?></td>
            <td><?= htmlspecialchars($s['seller_name']); ?></td>
            <td><?= htmlspecialchars($s['category_name']); ?></td>
            <td><?= $s['stock']; ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$lowStocks): ?>
            <tr><td colspan="4" class="text-center text-muted">Belum ada yang menipis.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
