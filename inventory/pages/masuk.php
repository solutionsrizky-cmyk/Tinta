<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB();

// ── Handle POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $barang_id = (int)$_POST['barang_id'];
    $jumlah    = (int)$_POST['jumlah'];
    $tanggal   = $_POST['tanggal'];
    $supplier  = trim($_POST['supplier'] ?? '');
    $no_ref    = trim($_POST['no_referensi'] ?? '');
    $ket       = trim($_POST['keterangan'] ?? '');
    $user_id   = authUser();

    if (!$barang_id || $jumlah < 1 || !$tanggal) {
        flashError('Barang, jumlah, dan tanggal wajib diisi.');
    } else {
        $b = $db->query("SELECT nama, kode, satuan, stok FROM barang WHERE id=$barang_id")->fetch_assoc();
        if (!$b) {
            flashError('Barang tidak ditemukan.');
        } else {
            $stmt = $db->prepare("INSERT INTO transaksi_masuk (barang_id,jumlah,tanggal,supplier,no_referensi,keterangan,user_id) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('iisssi' . 'i', $barang_id,$jumlah,$tanggal,$supplier,$no_ref,$ket,$user_id);
            // correct binding
            $stmt = $db->prepare("INSERT INTO transaksi_masuk (barang_id,jumlah,tanggal,supplier,no_referensi,keterangan,user_id) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('iissssi', $barang_id,$jumlah,$tanggal,$supplier,$no_ref,$ket,$user_id);
            $stmt->execute();
            // Update stok
            $db->query("UPDATE barang SET stok = stok + $jumlah WHERE id=$barang_id");
            $newStok = $b['stok'] + $jumlah;
            flashSuccess("✅ {$jumlah} {$b['satuan']} <b>{$b['nama']}</b> berhasil dicatat masuk. Stok sekarang: <b>$newStok</b>.");
        }
    }
    header('Location: ' . BASE_URL . 'pages/masuk.php');
    exit;
}

// ── Data ─────────────────────────────────────────────────────
$barangList = $db->query("SELECT id, kode, nama, satuan, stok FROM barang ORDER BY nama");
$riwayat    = $db->query("
  SELECT tm.*, b.nama AS barang_nama, b.kode AS barang_kode, b.satuan, u.nama AS operator
  FROM transaksi_masuk tm
  JOIN barang b ON b.id=tm.barang_id
  LEFT JOIN users u ON u.id=tm.user_id
  ORDER BY tm.created_at DESC LIMIT 50
");

$pageTitle  = 'Barang Masuk';
$activePage = 'masuk';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <!-- ═══ FORM ═══ -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <i class="bi bi-box-arrow-in-down me-2 text-success"></i>Form Penerimaan Barang
      </div>
      <div class="card-body">
        <form method="POST" id="formMasuk">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <div class="mb-3">
            <label class="form-label">Tanggal *</label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Barang *</label>
            <select name="barang_id" id="sel-barang" class="form-select" required onchange="updateStokInfo()">
              <option value="">— Pilih Barang —</option>
              <?php while ($b = $barangList->fetch_assoc()): ?>
              <option value="<?= $b['id'] ?>"
                      data-stok="<?= $b['stok'] ?>"
                      data-satuan="<?= htmlspecialchars($b['satuan']) ?>">
                <?= htmlspecialchars($b['kode']) ?> — <?= htmlspecialchars($b['nama']) ?>
                (<?= $b['stok'] ?> <?= $b['satuan'] ?>)
              </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Info stok -->
          <div id="stok-info" class="alert alert-info py-2 mb-3" style="display:none;font-size:13px">
            <i class="bi bi-info-circle me-1"></i>
            Stok saat ini: <strong id="stok-val">0</strong> <span id="stok-sat"></span>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label">Jumlah *</label>
              <input type="number" name="jumlah" class="form-control" min="1" placeholder="0" required>
            </div>
            <div class="col-6">
              <label class="form-label">No. Referensi / PO</label>
              <input type="text" name="no_referensi" class="form-control" placeholder="PO-2024-001">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Supplier</label>
            <input type="text" name="supplier" class="form-control" placeholder="Nama supplier/vendor">
          </div>

          <div class="mb-4">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan tambahan…"></textarea>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success flex-grow-1">
              <i class="bi bi-save me-1"></i> Simpan Masuk
            </button>
            <button type="reset" class="btn btn-outline-secondary" onclick="resetForm()">
              <i class="bi bi-arrow-counterclockwise"></i>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ═══ RIWAYAT ═══ -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>Riwayat Masuk Terbaru</span>
        <a href="<?= BASE_URL ?>pages/laporan.php?type=masuk" class="btn btn-sm btn-outline-success">
          <i class="bi bi-download me-1"></i>Export
        </a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr><th>Tanggal</th><th>Barang</th><th>Qty</th><th>Supplier</th><th>Ref</th><th>Operator</th></tr>
            </thead>
            <tbody>
              <?php if ($riwayat->num_rows === 0): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data</td></tr>
              <?php else: while ($r = $riwayat->fetch_assoc()): ?>
              <tr>
                <td class="text-muted" style="font-size:12px"><?= $r['tanggal'] ?></td>
                <td>
                  <span class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($r['barang_nama']) ?></span>
                  <br><code><?= htmlspecialchars($r['barang_kode']) ?></code>
                </td>
                <td><span class="badge bg-success fs-6 fw-bold">+<?= number_format($r['jumlah'],0,',','.') ?></span>
                    <small class="text-muted d-block"><?= htmlspecialchars($r['satuan']) ?></small></td>
                <td style="font-size:12.5px"><?= htmlspecialchars($r['supplier'] ?? '—') ?></td>
                <td><code style="font-size:11px"><?= htmlspecialchars($r['no_referensi'] ?? '—') ?></code></td>
                <td style="font-size:12px" class="text-muted"><?= htmlspecialchars($r['operator'] ?? '—') ?></td>
              </tr>
              <?php endwhile; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$extraJs = "
function updateStokInfo() {
  const sel = document.getElementById('sel-barang');
  const opt = sel.options[sel.selectedIndex];
  const info = document.getElementById('stok-info');
  if (opt.value) {
    document.getElementById('stok-val').textContent = opt.dataset.stok;
    document.getElementById('stok-sat').textContent = opt.dataset.satuan;
    info.style.display = 'block';
  } else {
    info.style.display = 'none';
  }
}
function resetForm() {
  document.getElementById('stok-info').style.display = 'none';
}
";
include __DIR__ . '/../includes/footer.php';
?>
