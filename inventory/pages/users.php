<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $username = trim($_POST['username']);
        $nama     = trim($_POST['nama']);
        $role     = $_POST['role'] === 'admin' ? 'admin' : 'user';
        $pass     = $_POST['password'];

        if (empty($username) || empty($nama) || empty($pass)) {
            flashError('Semua field wajib diisi.');
        } elseif (strlen($pass) < 6) {
            flashError('Password minimal 6 karakter.');
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, nama, role) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $username, $hash, $nama, $role);
            if ($stmt->execute()) flashSuccess("User $username berhasil ditambahkan.");
            else flashError('Gagal: Username mungkin sudah ada.');
        }
    } elseif ($action === 'reset_pass') {
        $id   = (int)$_POST['id'];
        $pass = $_POST['password'];
        if (strlen($pass) < 6) {
            flashError('Password minimal 6 karakter.');
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            flashSuccess('Password berhasil direset.');
        }
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        if ($id == authUser()) { flashError('Tidak bisa menghapus akun sendiri.'); }
        else { $db->query("DELETE FROM users WHERE id=$id"); flashSuccess('User berhasil dihapus.'); }
    }
    header('Location: ' . BASE_URL . 'pages/users.php'); exit;
}

$users = $db->query("SELECT * FROM users ORDER BY role, nama");
$pageTitle = 'Manajemen User'; $activePage = 'users';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div></div>
  <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-person-plus me-1"></i> Tambah User
  </button>
</div>

<div class="card">
  <div class="card-header"><i class="bi bi-people me-2"></i>Daftar User</div>
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-light">
        <tr><th>#</th><th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Dibuat</th><th class="text-center">Aksi</th></tr>
      </thead>
      <tbody>
      <?php $no=1; while ($u = $users->fetch_assoc()): ?>
      <tr>
        <td class="text-muted"><?= $no++ ?></td>
        <td><code><?= htmlspecialchars($u['username']) ?></code></td>
        <td class="fw-semibold"><?= htmlspecialchars($u['nama']) ?></td>
        <td>
          <?php if ($u['role']==='admin'): ?>
            <span class="badge bg-danger bg-opacity-15 text-danger border border-danger">👑 Admin</span>
          <?php else: ?>
            <span class="badge bg-primary bg-opacity-15 text-primary border border-primary">👤 User</span>
          <?php endif; ?>
        </td>
        <td class="text-muted" style="font-size:12px"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
        <td class="text-center">
          <button class="btn btn-sm btn-outline-warning me-1"
                  onclick="resetPass(<?= $u['id'] ?>, '<?= addslashes($u['username']) ?>')"
                  data-bs-toggle="modal" data-bs-target="#modalReset">
            <i class="bi bi-key"></i>
          </button>
          <?php if ($u['id'] != authUser()): ?>
          <button class="btn btn-sm btn-outline-danger"
                  onclick="hapusUser(<?= $u['id'] ?>, '<?= addslashes($u['nama']) ?>')"
                  data-bs-toggle="modal" data-bs-target="#modalHapus">
            <i class="bi bi-trash"></i>
          </button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="tambah">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Tambah User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Username *</label>
            <input type="text" name="username" class="form-control" placeholder="username_unik" required></div>
          <div class="mb-3"><label class="form-label">Nama Lengkap *</label>
            <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required></div>
          <div class="mb-3"><label class="form-label">Password *</label>
            <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required></div>
          <div class="mb-3"><label class="form-label">Role</label>
            <select name="role" class="form-select">
              <option value="user">👤 User (Keluar saja)</option>
              <option value="admin">👑 Admin (Full Access)</option>
            </select></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success">Simpan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="modalReset" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="reset_pass">
      <input type="hidden" name="id" id="reset-id">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-key me-2"></i>Reset Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p>Reset password untuk: <strong id="reset-name"></strong></p>
          <div class="mb-3"><label class="form-label">Password Baru *</label>
            <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning">Reset Password</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="modalHapus" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="hapus">
      <input type="hidden" name="id" id="hapus-id">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title text-danger">Hapus User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          Yakin hapus user <strong id="hapus-nama"></strong>?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Hapus</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php
$extraJs = "
function resetPass(id, name) {
  document.getElementById('reset-id').value = id;
  document.getElementById('reset-name').textContent = name;
}
function hapusUser(id, nama) {
  document.getElementById('hapus-id').value = id;
  document.getElementById('hapus-nama').textContent = nama;
}
";
include __DIR__ . '/../includes/footer.php';
?>
