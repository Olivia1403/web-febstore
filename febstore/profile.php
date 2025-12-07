<?php
require_once __DIR__ . '/middlewares/require_login.php';
require_once __DIR__ . '/partials/header.php';

// ambil data user saat ini
$stmt = $pdo->prepare("
    SELECT
        id,
        NAME     AS name,
        email,
        PASSWORD AS password_hash,
        role,
        created_at
    FROM users
    WHERE id = ?
");
$stmt->execute([$currentUserId]);
$user = $stmt->fetch();

if (!$user) {
    echo '<p>Data pengguna tidak ditemukan.</p>';
    require_once __DIR__ . '/partials/footer.php';
    exit;
}

$errors  = [];
$success = '';

// nilai default form
$nameForm  = $user['name'];
$emailForm = $user['email'];

// proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nameForm  = trim($_POST['name']  ?? $user['name']);
    $emailForm = trim($_POST['email'] ?? $user['email']);

    $currentPassword = $_POST['current_password']      ?? '';
    $newPassword     = $_POST['new_password']          ?? '';
    $newPassword2    = $_POST['new_password_confirm']  ?? '';

    // validasi nama & email
    if ($nameForm === '') {
        $errors[] = 'Nama tidak boleh kosong.';
    }
    if (!filter_var($emailForm, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    // cek email tidak dipakai user lain
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
    $stmt->execute([$emailForm, $currentUserId]);
    if ($stmt->fetch()) {
        $errors[] = 'Email sudah digunakan pengguna lain.';
    }

    // validasi password baru (opsional)
    $changePassword = ($newPassword !== '' || $newPassword2 !== '');

    if ($changePassword) {
        if (strlen($newPassword) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        }
        if ($newPassword !== $newPassword2) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        }
        // wajib isi password saat ini
        if ($currentPassword === '') {
            $errors[] = 'Masukkan password saat ini untuk mengganti password.';
        } elseif (!password_verify($currentPassword, $user['password_hash'])) {
            $errors[] = 'Password saat ini tidak sesuai.';
        }
    }

    // kalau tidak ada error, update database
    if (!$errors) {
        $fields = ['NAME = ?', 'email = ?'];
        $params = [$nameForm, $emailForm];

        if ($changePassword) {
            $fields[] = 'PASSWORD = ?';
            $params[] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $params[] = $currentUserId;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // update data di memori & session
        $user['name']  = $nameForm;
        $user['email'] = $emailForm;
        if ($changePassword) {
            $user['password_hash'] = $params[count($params) - 2];
        }
        $_SESSION['user_name'] = $nameForm;

        $success = 'Profil berhasil diperbarui.';
    }
}

// ambil statistik sederhana
// total produk yang dijual (sebagai penjual)
$stmt = $pdo->prepare("SELECT COUNT(*) AS jml FROM products WHERE seller_id = ?");
$stmt->execute([$currentUserId]);
$totalProduk = (int) $stmt->fetch()['jml'];

// total pesanan sebagai pembeli
$stmt = $pdo->prepare("SELECT COUNT(*) AS jml FROM orders WHERE buyer_id = ?");
$stmt->execute([$currentUserId]);
$totalOrderBuyer = (int) $stmt->fetch()['jml'];

// total pesanan yang masuk sebagai penjual
$stmt = $pdo->prepare("SELECT COUNT(*) AS jml FROM orders WHERE seller_id = ?");
$stmt->execute([$currentUserId]);
$totalOrderSeller = (int) $stmt->fetch()['jml'];
?>

<h5 class="fw-bold mb-3">Profil Saya</h5>

<div class="row g-3">
  <!-- FORM PROFIL -->
  <div class="col-12 col-md-7">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <?php if ($success): ?>
          <div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $e): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <h6 class="fw-semibold mb-3">Informasi Akun</h6>

        <form method="post">
          <div class="mb-2">
            <label class="form-label small">Nama</label>
            <input
              type="text"
              name="name"
              class="form-control"
              value="<?= htmlspecialchars($nameForm) ?>"
              required
            >
          </div>

          <div class="mb-2">
            <label class="form-label small">Email</label>
            <input
              type="email"
              name="email"
              class="form-control"
              value="<?= htmlspecialchars($emailForm) ?>"
              required
            >
          </div>

          <div class="mb-3">
            <label class="form-label small d-block">Role</label>
            <span class="badge text-bg-<?= $currentUserRole === 'admin' ? 'primary' : 'warning' ?>">
              <?= htmlspecialchars(ucfirst($currentUserRole)) ?>
            </span>
          </div>

          <hr>

          <h6 class="fw-semibold mb-2">Ganti Password</h6>
          <p class="small text-muted">
            Isi bagian ini hanya jika Anda ingin mengganti password.
          </p>

          <div class="mb-2">
            <label class="form-label small">Password Saat Ini</label>
            <input
              type="password"
              name="current_password"
              class="form-control"
              autocomplete="current-password"
            >
          </div>

          <div class="mb-2">
            <label class="form-label small">Password Baru</label>
            <input
              type="password"
              name="new_password"
              class="form-control"
              autocomplete="new-password"
            >
          </div>

          <div class="mb-3">
            <label class="form-label small">Konfirmasi Password Baru</label>
            <input
              type="password"
              name="new_password_confirm"
              class="form-control"
              autocomplete="new-password"
            >
          </div>

          <button class="btn btn-primary w-100">
            Simpan Perubahan
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- STATISTIK SINGKAT -->
  <div class="col-12 col-md-5">
    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <div class="small text-muted mb-1">Bergabung sejak</div>
        <div class="fw-semibold">
          <?= date('d M Y', strtotime($user['created_at'])) ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <div class="small text-muted mb-1">Total Produk yang Dijual</div>
        <div class="fw-bold fs-5"><?= $totalProduk ?></div>
      </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <div class="small text-muted mb-1">Pesanan sebagai Pembeli</div>
        <div class="fw-bold fs-5"><?= $totalOrderBuyer ?></div>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="small text-muted mb-1">Pesanan diterima sebagai Penjual</div>
        <div class="fw-bold fs-5"><?= $totalOrderSeller ?></div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
