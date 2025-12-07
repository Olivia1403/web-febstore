<?php
require_once __DIR__ . '/partials/header.php';

// =====================
// AMBIL DATA KATEGORI
// =====================
$stmtCat = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $stmtCat->fetchAll();

$selectedCat = $_GET['cat'] ?? '';
$search      = $_GET['q']   ?? '';

// =====================
// QUERY DATA PRODUK
// =====================
$sql = "
    SELECT
        p.id,
        p.name,
        p.price,
        p.stock,
        p.category_id,
        p.seller_id,
        p.description,
        p.image_url,
        p.created_at,
        u.NAME AS seller_name,
        c.name AS category_name
    FROM products p
    JOIN users u      ON u.id = p.seller_id
    JOIN categories c ON c.id = p.category_id
    WHERE 1
";
$params = [];

// filter kata kunci (opsional)
if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR u.NAME LIKE ?)";
    $kw = '%' . $search . '%';
    $params[] = $kw;
    $params[] = $kw;
}

// filter kategori (opsional)
if ($selectedCat !== '') {
    $sql .= " AND p.category_id = ?";
    $params[] = $selectedCat;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<h5 class="fw-bold">Marketplace FEBStore</h5>
<p class="text-muted mb-3">Temukan berbagai makanan lezat dari sesama mahasiswa FEB</p>

<!-- FORM PENCARIAN & FILTER -->
<form class="mb-3" method="get">
  <div class="input-group mb-2">
    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
    <input
      type="text"
      class="form-control"
      name="q"
      placeholder="Cari makanan atau penjual..."
      value="<?= htmlspecialchars($search) ?>"
    >
  </div>

  <select name="cat" class="form-select" onchange="this.form.submit()">
    <option value="">Semua Kategori</option>
    <?php foreach ($categories as $cat): ?>
      <option
        value="<?= $cat['id'] ?>"
        <?= $selectedCat == $cat['id'] ? 'selected' : '' ?>
      >
        <?= htmlspecialchars($cat['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>
</form>

<?php if ($products): ?>

<!-- GRID PRODUK -->
<div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-4">
  <?php foreach ($products as $p): ?>
    <?php
      // boleh kelola kalau dia penjual produk itu atau admin
      $canManage = $currentUserId && (
        $currentUserRole === 'admin' || $p['seller_id'] == $currentUserId
      );
    ?>
    <div class="col">
      <div class="card card-product shadow-sm border-0 h-100">
        <?php if (!empty($p['image_url'])): ?>
        <a href="detail.php?id=<?= $p['id'] ?>">
          <img
            src="<?= htmlspecialchars($p['image_url']) ?>"
            class="card-img-top"
            style="height:120px;object-fit:cover;"
            alt="<?= htmlspecialchars($p['name']) ?>"
          >
        </a>
        <?php else: ?>
        <a href="detail.php?id=<?= $p['id'] ?>">
          <div class="d-flex align-items-center justify-content-center"
               style="height:120px;background:#f0f0f0;">
            <span class="text-muted small">Tanpa gambar</span>
          </div>
        </a>
        <?php endif; ?>

        <div class="card-body d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <h6 class="card-title mb-0 text-truncate" title="<?= htmlspecialchars($p['name']) ?>">
              <a
                href="detail.php?id=<?= $p['id'] ?>"
                class="text-decoration-none text-dark"
              >
                <?= htmlspecialchars($p['name']) ?>
              </a>
            </h6>
            <span class="badge text-bg-warning text-dark small">
              <?= htmlspecialchars($p['category_name']) ?>
            </span>
          </div>

          <small class="text-muted d-block mb-2 text-truncate">
            by <?= htmlspecialchars($p['seller_name']) ?>
          </small>

          <div class="mt-auto">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="fw-semibold"><?= rupiah($p['price']); ?></span>
              <small class="text-muted">Stok: <?= (int)$p['stock'] ?></small>
            </div>

            <div class="d-flex flex-column gap-1">
              <?php if ($currentUserId): ?>
                <form method="post" action="actions/add_to_cart.php">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <button class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-cart-plus me-1"></i> Keranjang
                  </button>
                </form>
              <?php else: ?>
                <a href="/febstore/auth/login.php" class="btn btn-outline-primary btn-sm w-100">
                  Masuk untuk beli
                </a>
              <?php endif; ?>

              <?php if ($canManage): ?>
              <div class="d-flex gap-1 mt-1">
                <a href="edit_product.php?id=<?= $p['id'] ?>"
                   class="btn btn-outline-secondary btn-sm w-100">
                  <i class="bi bi-pencil-square me-1"></i> Edit
                </a>
                <form method="post"
                      action="actions/delete_product.php"
                      onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <button class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php else: ?>

  <p class="text-center text-muted mt-4">
    Belum ada produk. Tambahkan produk baru melalui menu <strong>Jual Makanan</strong>.
  </p>

<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
