<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin(); // User & Admin boleh akses

$db = getDB();

// ── Handle POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $barang_id  = (int)$_POST['barang_id'];
    $jumlah     = (int)$_POST['jumlah'];
    $tanggal    = $_POST['tanggal'];
    $penerima   = trim($_POST['penerima'] ?? '');
    $no_wa      = preg_replace('/[^0-9]/', '', $_POST['no_whatsapp'] ?? '');
    $no_ref     = trim($_POST['no_referensi'] ?? '');
    $ket        = trim($_POST['keterangan'] ?? '');
    $send_wa    = isset($_POST['send_wa']);
    $user_id    = authUser();

    if (!$barang_id || $jumlah < 1 || !$tanggal) {
        flashError('Barang, jumlah, dan tanggal wajib diisi.');
    } else {
        $b = $db->query("SELECT nama, kode, satuan, stok FROM barang WHERE id=$barang_id")->fetch_assoc();
        if (!$b) {
            flashError('Barang tidak ditemukan.');
        } elseif ($b['stok'] < $jumlah) {
            flashError("Stok tidak cukup! Tersedia: <b>{$b['stok']} {$b['satuan']}</b>, diminta: <b>$jumlah</b>.");
        } else {
            $stmt = $db->prepare("INSERT INTO transaksi_keluar (barang_id,jumlah,tanggal,penerima,no_whatsapp,no_referensi,keterangan,user_id) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param('iisssssi', $barang_id,$jumlah,$tanggal,$penerima,$no_wa,$no_ref,$ket,$user_id);
            $stmt->execute();
            $db->query("UPDATE barang SET stok = stok - $jumlah WHERE id=$barang_id");

            $sisaStok = $b['stok'] - $jumlah;

            // WhatsApp redirect jika diminta
            if ($send_wa && $no_wa) {
                $nomor = preg_replace('/^0/', '62', $no_wa);
                $pesan  = "📦 *NOTIFIKASI PENGIRIMAN BARANG*\n\n";
                $pesan .= "Kepada Yth. *" . ($penerima ?: 'Penerima') . "*,\n\n";
                $pesan .= "Berikut informasi pengeluaran barang:\n";
                $pesan .= "━━━━━━━━━━━━━━━━\n";
                $pesan .= "🏷️ Barang  : {$b['nama']}\n";
                $pesan .= "📋 Kode   : {$b['kode']}\n";
                $pesan .= "📦 Jumlah : $jumlah {$b['satuan']}\n";
                $pesan .= "📅 Tanggal: $tanggal\n";
                if ($no_ref) $pesan .= "🔖 Ref    : $no_ref\n";
                if ($ket)    $pesan .= "📝 Ket.   : $ket\n";
                $pesan .= "━━━━━━━━━━━━━━━━\n";
                $pesan .= "✅ Stok sisa: $sisaStok {$b['satuan']}\n\n";
                $pesan .= "Salam,\n*".APP_NAME."*\nSystem Inventori Tinta";

                $_SESSION['wa_redirect'] = 'https://wa.me/' . $nomor . '?text=' . urlencode($pesan);
            }

            flashSuccess("✅ <b>$jumlah {$b['satuan']} {$b['nama']}</b> berhasil dicatat keluar. Sisa stok: <b>$sisaStok</b>." . ($send_wa && $no_wa ? ' WhatsApp akan dibuka.' : ''));
        }
    }
    header('Location: ' . BASE_URL . 'pages/keluar.php');
    exit;
}

// WA redirect
$waRedirect = $_SESSION['wa_redirect'] ?? null;
unset($_SESSION['wa_redirect']);

// ── Data ─────────────────────────────────────────────────────
$barangList = $db->query("SELECT id, kode, nama, satuan, stok FROM barang ORDER BY nama");
$riwayat    = $db->query("
  SELECT tk.*, b.nama AS barang_nama, b.kode AS barang_kode, b.satuan, u.nama AS operator
  FROM transaksi_keluar tk
  JOIN barang b ON b.id=tk.barang_id
  LEFT JOIN users u ON u.id=tk.user_id
  ORDER BY tk.created_at DESC LIMIT 50
");

$pageTitle  = 'Barang Keluar';
$activePage = 'keluar';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($waRedirect): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="bi bi-whatsapp me-2 text-success fs-5"></i>
  <strong>Transaksi tersimpan!</strong> Klik tombol berikut untuk kirim notifikasi WhatsApp:
  <a href="<?= htmlspecialchars($waRedirect) ?>" target="_blank" rel="noopener"
     class="btn btn-wa btn-sm ms-3">
    <i class="bi bi-whatsapp me-1"></i> Buka WhatsApp
  </a>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
  <!-- ═══ FORM ═══ -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">
        <i class="bi bi-box-arrow-up me-2 text-danger"></i>Form Pengeluaran Barang
      </div>
      <div class="card-body">
        <form method="POST" id="formKeluar">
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
                      data-satuan="<?= htmlspecialchars($b['satuan']) ?>"
                      <?= $b['stok'] == 0 ? 'disabled' : '' ?>>
                <?= htmlspecialchars($b['kode']) ?> — <?= htmlspecialchars($b['nama']) ?>
                (<?= $b['stok'] ?> <?= $b['satuan'] ?>)
                <?= $b['stok'] == 0 ? '[HABIS]' : '' ?>
              </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Info stok -->
          <div id="stok-info" class="alert py-2 mb-3" style="display:none;font-size:13px">
            <i class="bi bi-info-circle me-1"></i>
            Stok tersedia: <strong id="stok-val">0</strong> <span id="stok-sat"></span>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label">Jumlah *</label>
              <input type="number" name="jumlah" id="inp-jumlah" class="form-control" min="1" placeholder="0" required>
              <div class="invalid-feedback">Jumlah melebihi stok!</div>
            </div>
            <div class="col-6">
              <label class="form-label">Alamat Penerima</label>
              <input type="text" name="no_referensi" class="form-control" placeholder=>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Penerima</label>
            <input type="text" name="penerima" class="form-control" placeholder="Nama / divisi penerima">
          </div>

          <!-- WhatsApp -->
          <div class="mb-3">
            <label class="form-label">
              <i class="bi bi-whatsapp text-success me-1"></i>No. WhatsApp Pengirim
              <span class="text-muted" style="font-size:11px"></span>
            </label>
            <div class="input-group">
              <span class="input-group-text bg-success text-white"><i class="bi bi-whatsapp"></i></span>
              <input type="text" name="no_whatsapp" id="inp-wa" class="form-control"
                     placeholder="08123456789" pattern="[0-9]*" maxlength="15">
            </div>
            <div class="form-text">Format: 08xx atau +62xx</div>
          </div>

          <div class="mb-4">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan tambahan…"></textarea>
          </div>

          <!-- Action buttons -->
          <div class="d-grid gap-2">
            
            <button type="submit" name="send_wa" value="1" class="btn btn-wa"
                    id="btn-wa-submit">
              <i class="bi bi-whatsapp me-1"></i> Simpan + Kirim WhatsApp
            </button>
            <button type="reset" class="btn btn-outline-secondary btn-sm" onclick="resetForm()">
              <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Form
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
        <span><i class="bi bi-clock-history me-2"></i>Riwayat Keluar Terbaru</span>
        <?php if (isAdmin()): ?>
        <a href="<?= BASE_URL ?>pages/laporan.php?type=keluar" class="btn btn-sm btn-outline-danger">
          <i class="bi bi-download me-1"></i>Export
        </a>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr><th>Tanggal</th><th>Barang</th><th>Qty</th><th>Penerima</th><th>WA</th><th>Operator</th></tr>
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
                <td><span class="badge bg-danger fs-6 fw-bold">−<?= number_format($r['jumlah'],0,',','.') ?></span>
                    <small class="text-muted d-block"><?= htmlspecialchars($r['satuan']) ?></small></td>
                <td style="font-size:12.5px"><?= htmlspecialchars($r['penerima'] ?? '—') ?></td>
                <td>
                  <?php if ($r['no_whatsapp']): ?>
                    <a href="https://wa.me/<?= preg_replace('/^0/','62',$r['no_whatsapp']) ?>"
                       target="_blank" class="btn btn-wa btn-sm py-0 px-2" title="Buka WhatsApp">
                      <i class="bi bi-whatsapp"></i>
                    </a>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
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
  const sel  = document.getElementById('sel-barang');
  const opt  = sel.options[sel.selectedIndex];
  const info = document.getElementById('stok-info');
  const stok = parseInt(opt.dataset.stok || 0);

  if (opt.value) {
    document.getElementById('stok-val').textContent = stok;
    document.getElementById('stok-sat').textContent = opt.dataset.satuan || '';
    info.className = 'alert py-2 mb-3 ' + (stok > 0 ? 'alert-info' : 'alert-danger');
    info.style.display = 'block';

    // Update max jumlah
    document.getElementById('inp-jumlah').max = stok;
  } else {
    info.style.display = 'none';
  }
}

// Validasi jumlah tidak melebihi stok
document.getElementById('inp-jumlah').addEventListener('input', function() {
  const sel  = document.getElementById('sel-barang');
  const opt  = sel.options[sel.selectedIndex];
  const max  = parseInt(opt.dataset.stok || 0);
  const val  = parseInt(this.value || 0);
  if (val > max && max > 0) {
    this.classList.add('is-invalid');
  } else {
    this.classList.remove('is-invalid');
  }
});

// Tampilkan/sembunyikan tombol WA
function toggleWaBtn() {
  const wa  = document.getElementById('inp-wa').value.trim();
  const btn = document.getElementById('btn-wa-submit');
  btn.style.opacity = wa ? '1' : '0.5';
}
document.getElementById('inp-wa').addEventListener('input', toggleWaBtn);
toggleWaBtn();

function resetForm() {
  document.getElementById('stok-info').style.display = 'none';
  toggleWaBtn();
}
";
include __DIR__ . '/../includes/footer.php';
?>
