<?php
/**
 * StoqMaster - Script Instalasi Database
 * Jalankan sekali: http://localhost/inventory/install.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';

// 1. Buat koneksi tanpa database
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("<h2 style='color:red;font-family:sans-serif'>❌ Gagal konek ke MySQL: " . $conn->connect_error . 
        "<br><small>Pastikan XAMPP/WAMP/Laragon sudah berjalan.</small></h2>");
}

// 2. Baca dan jalankan SQL
$sql = file_get_contents(__DIR__ . '/database.sql');
$queries = array_filter(array_map('trim', explode(';', $sql)));

$conn->query("CREATE DATABASE IF NOT EXISTS inventory_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db('inventory_db');

$errors = [];
foreach ($queries as $q) {
    if (!empty($q) && $q !== '--') {
        if (!$conn->query($q)) {
            // Abaikan error duplikat
            if ($conn->errno !== 1062 && $conn->errno !== 1050) {
                $errors[] = $conn->error . " | Query: " . substr($q, 0, 80);
            }
        }
    }
}

// 3. Update password dengan hash yang benar
$hash_admin = password_hash('admin123', PASSWORD_DEFAULT);
$hash_user  = password_hash('user123',  PASSWORD_DEFAULT);
$conn->query("UPDATE users SET password='$hash_admin' WHERE username='admin'");
$conn->query("UPDATE users SET password='$hash_user'  WHERE username='user'");

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalasi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow" style="max-width:500px;width:100%">
  <div class="card-body p-5 text-center">
    <?php if (empty($errors)): ?>
      <div class="mb-4" style="font-size:60px">✅</div>
      <h3 class="fw-bold text-success mb-2">Instalasi Berhasil!</h3>
      <p class="text-muted mb-4">Database <strong>inventory_db</strong> berhasil dibuat beserta tabel dan data contoh.</p>
      <div class="bg-light rounded p-3 text-start mb-4">
        <small class="text-muted d-block mb-2 fw-semibold">Akun Login:</small>
        <div class="d-flex justify-content-between"><span>👑 Admin</span><code>admin / admin123</code></div>
        <div class="d-flex justify-content-between mt-1"><span>👤 User</span><code>user / user123</code></div>
      </div>
      <a href="index.php" class="btn btn-primary btn-lg px-5">Buka Aplikasi →</a>
      <div class="mt-3 text-danger small">⚠️ Hapus file <code>install.php</code> setelah instalasi!</div>
    <?php else: ?>
      <div class="mb-4" style="font-size:60px">⚠️</div>
      <h3 class="fw-bold text-warning mb-2">Instalasi Selesai dengan Peringatan</h3>
      <p class="text-muted">Beberapa query tidak dieksekusi (mungkin sudah ada):</p>
      <ul class="text-start text-danger small">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      </ul>
      <a href="index.php" class="btn btn-primary mt-3">Coba Buka Aplikasi →</a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
