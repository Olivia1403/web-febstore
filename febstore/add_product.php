<?php
require_once __DIR__ . '/middlewares/require_login.php';
require_once __DIR__ . '/partials/header.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $price       = (int) ($_POST['price'] ?? 0);
    $stock       = (int) ($_POST['stock'] ?? 0);
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $image_url   = trim($_POST['image_url'] ?? '');

    if ($name === '')   $errors[] = 'Nama wajib diisi.';
    if ($price <= 0)    $errors[] = 'Harga tidak valid.';
    if ($stock < 0)     $errors[] = 'Stok tidak valid.';
    if ($category_id <= 0) $errors[] = 'Kategori wajib dipilih.';

    // handle upload file (optional)
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $safeName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $uploadDir . $safeName;

        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array(strtolower($ext), $allowed)) {
            $errors[] = 'Format gambar harus jpg, png, gif, atau webp.';
        } elseif (!move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $errors[] = 'Gagal mengupload gambar.';
        } else {
            $image_url = '/febstore/uploads/' . $safeName;
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            INSERT INTO products (seller_id,name,price,stock,category_id,description,image_url)
            VALUES (?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $currentUserId, $name, $price, $stock,
            $category_id, $description, $image_url
        ]);
        echo '<div class="alert alert-success">Makanan berhasil ditambahkan.</div>';
    }
}

$stmtCat = $pdo->query("SELECT id,name FROM categories ORDER BY name");
$categories = $stmtCat->fetchAll();
?>

<h5 class="fw-bold mb-3">Tambah Makanan Baru</h5>
<p class="text-muted mb-3">Jual makanan Anda di FEBStore</p>

<?php foreach ($errors as $e): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data">
  <div class="mb-2">
    <label class="form-label">Nama Makanan *</label>
    <input type="text" name="name" class="form-control"
           placeholder="Contoh: Nasi Goreng Special" required>
  </div>
  <div class="mb-2">
    <label class="form-label">Harga (Rp) *</label>
    <input type="number" name="price" class="form-control" value="15000" required>
  </div>
  <div class="mb-2">
    <label class="form-label">Stok *</label>
    <input type="number" name="stock" class="form-control" value="20" required>
  </div>
  <div class="mb-2">
    <label class="form-label">Kategori *</label>
    <select name="category_id" class="form-select" required>
      <option value="">Pilih kategori</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="mb-2">
    <label class="form-label">Deskripsi Makanan</label>
    <textarea name="description" rows="3" class="form-control"
              placeholder="Jelaskan menu, bahan, dan varian rasa..."></textarea>
  </div>
  <div class="mb-2">
    <label class="form-label">Upload Gambar (opsional)</label>
    <input type="file" name="image" class="form-control">
    <small class="text-muted">JPG/PNG/GIF/WEBP, ukuran kecil saja.</small>
  </div>
  <div class="mb-3">
    <label class="form-label">Atau URL Gambar (opsional)</label>
    <input type="url" name="image_url" class="form-control"
           placeholder="https://example.com/image.jpg">
  </div>
  <button class="btn btn-primary w-100">Simpan Makanan</button>
</form>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
