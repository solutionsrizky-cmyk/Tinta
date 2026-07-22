<?php
require_once __DIR__ . '/includes/config.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, username, password, nama, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['role']     = $user['role'];

            // Generate CSRF token baru setelah login
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $redirect = $_GET['redirect'] ?? BASE_URL . 'index.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — <?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { font-family: 'Inter', sans-serif; }
    body {
      background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #0f172a 100%);
      min-height: 100vh;
    }
    .login-card {
      border: none; border-radius: 20px;
      box-shadow: 0 25px 50px rgba(0,0,0,.4);
    }
    .login-card .card-body { padding: 44px 40px; }
    .brand-icon { font-size: 48px; }
    .form-control {
      border-radius: 10px; padding: 11px 14px;
      font-size: 14px; border: 1.5px solid #dee2e6;
    }
    .form-control:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
    .btn-login {
      background: #1d4ed8; border: none; border-radius: 10px;
      padding: 12px; font-size: 15px; font-weight: 600;
    }
    .btn-login:hover { background: #1e40af; }
    .demo-box {
      background: #f8fafc; border-radius: 10px;
      border: 1px solid #e2e8f0; padding: 14px 16px;
    }
    .demo-box code { font-size: 12.5px; }
  </style>
</head>
<body class="d-flex align-items-center justify-content-center">
<div style="width:100%;max-width:420px;padding:20px">

  <div class="text-center mb-4">
    <div class="brand-icon mb-2">💧</div>
    <h3 class="text-white fw-bold mb-1"><?= APP_NAME ?></h3>
    <p class="text-secondary" style="font-size:13px">System Inventori Tinta</p>
  </div>

  <div class="card login-card">
    <div class="card-body">
      <?php if ($error): ?>
        <div class="alert alert-danger alert-sm d-flex align-items-center gap-2 mb-4" role="alert">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="mb-3">
          <label class="form-label fw-semibold text-secondary" style="font-size:12.5px">USERNAME</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0">
              <i class="bi bi-person text-secondary"></i>
            </span>
            <input type="text" name="username" class="form-control border-start-0 ps-0"
                   placeholder="Masukkan username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   autofocus autocomplete="username" required>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label fw-semibold text-secondary" style="font-size:12.5px">PASSWORD</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0">
              <i class="bi bi-lock text-secondary"></i>
            </span>
            <input type="password" name="password" id="password"
                   class="form-control border-start-0 ps-0"
                   placeholder="Masukkan password"
                   autocomplete="current-password" required>
            <button type="button" class="btn btn-light border" onclick="togglePwd()">
              <i class="bi bi-eye" id="pwd-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-login btn-primary text-white w-100">
          <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
        </button>
      </form>

      <hr class="my-4">
      <div class="demo-box">
        <p class="text-muted fw-semibold mb-2" style="font-size:11.5px"></p>
        <div class="d-flex justify-content-between mb-1">
          <span style="font-size:13px">👑 Admin (Full Access)</span>
          <code class="text-primary">admin </code>
        </div>
        <div class="d-flex justify-content-between">
          <span style="font-size:13px">👤 User (Keluar saja)</span>
          <code class="text-success">user </code>
        </div>
      </div>
    </div>
  </div>

  <p class="text-center mt-3 text-secondary" style="font-size:11px">
    &copy; <?= date('Y') ?> <?= APP_NAME ?> v<?= APP_VERSION ?>
  </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
  const p = document.getElementById('password');
  const e = document.getElementById('pwd-eye');
  if (p.type === 'password') { p.type = 'text'; e.className = 'bi bi-eye-slash'; }
  else { p.type = 'password'; e.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
