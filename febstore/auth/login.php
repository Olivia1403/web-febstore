<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$errors = [];
$email  = '';
$pass   = '';

// Proses hanya kalau form disubmit (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ambil email kalau ada
    if (isset($_POST['email'])) {
        $email = trim($_POST['email']);
    }

    // ambil password kalau ada
    if (isset($_POST['password'])) {
        $pass = (string) $_POST['password'];
    }

    if ($email === '' || $pass === '') {
        $errors[] = 'Email dan password wajib diisi.';
    } else {
        // pakai alias supaya key di PHP rapih (id, name, email, password, role)
$stmt = $pdo->prepare("
    SELECT
        id,
        NAME      AS name,
        email,
        PASSWORD  AS password,
        role
    FROM users
    WHERE email = ?
");
$stmt->execute([$email]);
$user = $stmt->fetch();


        // cek user ada + cocokkan hash password
        if (!$user || !password_verify($pass, $user['password'])) {
            $errors[] = 'Email atau password salah.';
        } else {
            // login sukses
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];

            $redirect = $_SESSION['redirect_after_login'] ?? '/febstore/index.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Login - FEBStore</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center" style="min-height:100vh;">
  <div class="card shadow-sm" style="max-width:380px;width:100%;">
    <div class="card-body">
      <h5 class="fw-bold mb-3 text-center">Masuk FEBStore</h5>

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <div class="mb-2">
          <label class="form-label">Email</label>
          <input
            type="email"
            name="email"
            class="form-control"
            value="<?= htmlspecialchars($email) ?>"
            required
          >
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input
            type="password"
            name="password"
            class="form-control"
            required
          >
        </div>
        <button class="btn btn-primary w-100 mb-2">Masuk</button>
      </form>

      <div class="text-center small mt-2">
        Belum punya akun? <a href="register.php">Daftar</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
