<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB();

// ── Handle POST actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah' || $action === 'edit') {
        $kode        = strtoupper(trim($_POST['kode']));
        $nama        = trim($_POST['nama']);
        $kategori_id = (int)$_POST['kategori_id'];
        $satuan      = trim($_POST['satuan']);
        $stok        = (int)$_POST['stok'];
        $stok_min    = (int)$_POST['stok_minimum'];
        $ket         = trim($_POST['keterangan']);

        if (empty($kode) || empty($nama) || empty($satuan)) {
            flashError('Kode, nama, dan satuan wajib diisi.');
        } elseif ($action === 'tambah') {
            $stmt = $db->prepare("INSERT INTO barang (kode,nama,kategori_id,satuan,stok,stok_minimum,keterangan) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('ssisii' . 's', $kode, $nama, $kategori_id, $satuan, $stok, $stok_min, $ket);
            // fix bind: use correct types
            $stmt = $db->prepare("INSERT INTO barang (kode,nama,kategori_id,satuan,stok,stok_minimum,keterangan) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('ssissis', $kode, $nama, $kategori_id, $satuan, $stok, $stok_min, $ket);
            $stmt = $db->prepare("INSERT INTO barang (kode,nama,kategori_id,satuan,stok,stok_minimum,keterangan) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('ssissis', $kode,$nama,$kategori_id,$satuan,$stok,$stok_min,$ket);
            // correct binding
            $stmt = $db->prepare("INSERT INTO barang (kode,nama,kategori_id,satuan,stok,stok_minimum,keterangan) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('ss' . 'i' . 's' . 'ii' . 's', $kode,$nama,$kategori_id,$satuan,$stok,$stok_min,$ket);
            if ($stmt->execute()) flashSuccess("Barang $kode berhasil ditambahkan.");
            else flashError('Gagal: Kode barang mungkin sudah ada.');
        } else {
            $id   = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE barang SET kode=?,nama=?,kategori_id=?,satuan=?,stok_minimum=?,keterangan=? WHERE id=?");
            $stmt->bind_param('ssisiis', $kode,$nama,$kategori_id,$satuan,$stok_min,$ket,$id);
            $stmt->execute();
            flashSuccess("Barang berhasil diperbarui.");
        }
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $db->query("DELETE FROM barang WHERE id=$id");
        flashSuccess('Barang berhasil dihapus.');
    }
    header('Location: ' . BASE_URL . 'pages/barang.php');
    exit;
}

// ── Data ────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$katFilter = (int)($_GET['kat'] ?? 0);
$where = '1=1';
if ($search)    $where .= " AND (b.nama LIKE '%".addslashes($search)."%' OR b.kode LIKE '%".addslashes($search)."%')";
if ($katFilter) $where .= " AND b.kategori_id=$katFilter";

$barangList = $db->query("
    SELECT b.*, k.nama AS kategori_nama
    FROM barang b LEFT JOIN kategori k ON k.id=b.kategori_id
    WHERE $where ORDER BY b.kode
");
$kategoriList = $db->query("SELECT * FROM kategori ORDER BY nama");

$pageTitle  = 'Data Barang';
$activePage = 'barang';
include __DIR__ . '/../includes/header.php';
?>

<!-- Toolbar -->
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-4">
  <form class="d-flex gap-2 flex-wrap" method="GET">
    <input type="text" name="q" class="form-control" style="width:220px"
           placeholder="Cari kode / nama…" value="<?= htmlspecialchars($search) ?>">
    <select name="kat" class="form-select" style="width:180px">
      <option value="">Semua Kategori</option>
      <?php $kategoriList->data_seek(0); while($k=$kategoriList->fetch_assoc()): ?>
      <option value="<?=$k['id']?>" <?= $katFilter==$k['id']?'selected':'' ?>><?= htmlspecialchars($k['nama']) ?></option>
      <?php endwhile; ?>
    </select>
    <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
    <?php if ($search || $katFilter): ?>
    <a href="barang.php" class="btn btn-outline-secondary">Reset</a>
    <?php endif; ?>
  </form>
  <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-plus-lg me-1"></i> Tambah Barang
  </button>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header"><i class="bi bi-table me-2"></i>Daftar Barang (<?= $barangList->num_rows ?> item)</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th>
              <th>Stok</th><th>Min Stok</th><th>Status</th><th class="text-center">Aksi</th></tr>
        </thead>
        <tbody>
        <?php if ($barangList->num_rows===0): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data ditemukan</td></tr>
        <?php else: while ($b=$barangList->fetch_assoc()):
          $low = $b['stok'] <= $b['stok_minimum'];
        ?>
          <tr>
            <td><code><?= htmlspecialchars($b['kode']) ?></code></td>
            <td class="fw-semibold"><?= htmlspecialchars($b['nama']) ?></td>
            <td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
              <?= htmlspecialchars($b['kategori_nama'] ?? '—') ?>
            </span></td>
            <td><?= htmlspecialchars($b['satuan']) ?></td>
            <td class="fw-bold <?= $low ? 'text-danger' : 'text-success' ?>"><?= number_format($b['stok'],0,',','.') ?></td>
            <td class="text-muted"><?= $b['stok_minimum'] ?></td>
            <td>
              <?php if ($low): ?>
                <span class="badge bg-danger bg-opacity-15 text-danger border border-danger"><i class="bi bi-exclamation-triangle me-1"></i>Menipis</span>
              <?php else: ?>
                <span class="badge bg-success bg-opacity-15 text-success border border-success"><i class="bi bi-check-circle me-1"></i>Normal</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <button class="btn btn-sm btn-outline-primary me-1"
                      onclick="editBarang(<?= htmlspecialchars(json_encode($b)) ?>)"
                      data-bs-toggle="modal" data-bs-target="#modalEdit">
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger"
                      onclick="hapusBarang(<?= $b['id'] ?>, '<?= addslashes($b['nama']) ?>')"
                      data-bs-toggle="modal" data-bs-target="#modalHapus">
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ══ MODAL TAMBAH ══ -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="tambah">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode Barang *</label>
              <input type="text" name="kode" class="form-control text-uppercase" placeholder="BRG-011" required>
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Barang *</label>
              <input type="text" name="nama" class="form-control" placeholder="Nama barang" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kategori</label>
              <select name="kategori_id" class="form-select">
                <option value="0" <?= ((int)($_POST['kategori_id'] ?? 0) === 0) ? 'selected' : '' ?>>— Pilih Kategori —</option>
                <?php $kategoriList->data_seek(0); while($k=$kategoriList->fetch_assoc()): 
                  $selected = ((int)($_POST['kategori_id'] ?? 0) === (int)$k['id']) ? 'selected' : '';
                ?>
                <option value="<?=$k['id']?>" <?=$selected?>><?= htmlspecialchars($k['nama']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Satuan *</label>
              <input type="text" name="satuan" class="form-control" placeholder="" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Stok Awal</label>
              <input type="number" name="stok" class="form-control" value="0" min="0">
            </div>
            <div class="col-md-4">
              <label class="form-label">Stok Minimum</label>
              <input type="number" name="stok_minimum" class="form-control" value="5" min="0">
            </div>
            <div class="col-md-8">
              <label class="form-label">Keterangan</label>
              <input type="text" name="keterangan" class="form-control" placeholder="Opsional">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Simpan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ══ MODAL EDIT ══ -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode Barang *</label>
              <input type="text" name="kode" id="edit-kode" class="form-control text-uppercase" required>
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Barang *</label>
              <input type="text" name="nama" id="edit-nama" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kategori</label>
              <select name="kategori_id" id="edit-kategori" class="form-select">
                <?php $postedKategoriId = (int)($_POST['kategori_id'] ?? 0); ?>
                <option value="0" <?= ($postedKategoriId === 0) ? 'selected' : '' ?>>— Pilih Kategori —</option>
                <?php $kategoriList->data_seek(0); while($k=$kategoriList->fetch_assoc()): 
                  $selected = ($postedKategoriId !== 0 && $postedKategoriId === (int)$k['id']) ? 'selected' : '';
                ?>
                <option value="<?=$k['id']?>" <?=$selected?>><?= htmlspecialchars($k['nama']) ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Satuan *</label>
              <input type="text" name="satuan" id="edit-satuan" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Stok Minimum</label>
              <input type="number" name="stok_minimum" id="edit-stokmin" class="form-control" min="0">
            </div>
            <div class="col-12">
              <label class="form-label">Keterangan</label>
              <input type="text" name="keterangan" id="edit-ket" class="form-control">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ══ MODAL HAPUS ══ -->
<div class="modal fade" id="modalHapus" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="hapus">
      <input type="hidden" name="id" id="hapus-id">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-trash me-2"></i>Hapus Barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <p>Yakin ingin menghapus barang <strong id="hapus-nama"></strong>?</p>
          <p class="text-muted small">Semua riwayat transaksi terkait juga akan terhapus.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Ya, Hapus</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php
$extraJs = "
function editBarang(b) {
  document.getElementById('edit-id').value      = b.id;
  document.getElementById('edit-kode').value    = b.kode;
  document.getElementById('edit-nama').value    = b.nama;
  document.getElementById('edit-satuan').value  = b.satuan;
  document.getElementById('edit-stokmin').value = b.stok_minimum;
  document.getElementById('edit-ket').value     = b.keterangan || '';
  document.getElementById('edit-kategori').value = b.kategori_id || 0;
}
function hapusBarang(id, nama) {
  document.getElementById('hapus-id').value   = id;
  document.getElementById('hapus-nama').textContent = nama;
}
// Auto uppercase kode
document.querySelectorAll('input[name=kode]').forEach(el => {
  el.addEventListener('input', e => e.target.value = e.target.value.toUpperCase());
});
";
include __DIR__ . '/../includes/footer.php';
?>
