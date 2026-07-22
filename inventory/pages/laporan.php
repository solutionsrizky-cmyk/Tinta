<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB();

// ── Filter params ────────────────────────────────────────────
$type   = $_GET['type']   ?? '';          // masuk | keluar | ''
$from   = $_GET['from']   ?? date('Y-m-01');
$to     = $_GET['to']     ?? date('Y-m-d');
$barang = (int)($_GET['barang_id'] ?? 0);

// ── CSV Export ───────────────────────────────────────────────
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_inventori_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8 agar Excel baca benar

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tanggal','Tipe','Kode Barang','Nama Barang','Satuan','Jumlah','Ref/PO','Pihak','Keterangan','Operator']);

    $rows = buildQuery($db, $type, $from, $to, $barang, 9999);
    while ($r = $rows->fetch_assoc()) {
        fputcsv($out, [
            $r['tanggal'],
            strtoupper($r['tipe']),
            $r['kode'],
            $r['barang_nama'],
            $r['satuan'],
            $r['jumlah'],
            $r['no_ref'] ?? '',
            $r['pihak']  ?? '',
            $r['keterangan'] ?? '',
            $r['operator'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

// ── Query builder ────────────────────────────────────────────
function buildQuery($db, $type, $from, $to, $barangId, $limit = 500) {
    $where_m = "1=1";
    $where_k = "1=1";

    if ($from)     { $where_m .= " AND tm.tanggal >= '$from'"; $where_k .= " AND tk.tanggal >= '$from'"; }
    if ($to)       { $where_m .= " AND tm.tanggal <= '$to'";   $where_k .= " AND tk.tanggal <= '$to'"; }
    if ($barangId) { $where_m .= " AND tm.barang_id=$barangId"; $where_k .= " AND tk.barang_id=$barangId"; }

    $q_masuk = "SELECT 'masuk' tipe, tm.tanggal, b.kode, b.nama barang_nama, b.satuan,
                       tm.jumlah, tm.no_referensi no_ref, tm.supplier pihak,
                       tm.keterangan, u.nama operator
                FROM transaksi_masuk tm
                JOIN barang b ON b.id=tm.barang_id
                LEFT JOIN users u ON u.id=tm.user_id
                WHERE $where_m";

    $q_keluar = "SELECT 'keluar' tipe, tk.tanggal, b.kode, b.nama barang_nama, b.satuan,
                        tk.jumlah, tk.no_referensi no_ref, tk.penerima pihak,
                        tk.keterangan, u.nama operator
                 FROM transaksi_keluar tk
                 JOIN barang b ON b.id=tk.barang_id
                 LEFT JOIN users u ON u.id=tk.user_id
                 WHERE $where_k";

    if ($type === 'masuk')  $sql = $q_masuk;
    elseif ($type === 'keluar') $sql = $q_keluar;
    else $sql = "($q_masuk) UNION ALL ($q_keluar)";

    $sql .= " ORDER BY tanggal DESC, tipe LIMIT $limit";
    return $db->query($sql);
}

$rows   = buildQuery($db, $type, $from, $to, $barang);
$allData = [];
while ($r = $rows->fetch_assoc()) $allData[] = $r;

// ── Summary stats ────────────────────────────────────────────
$totalMasuk  = array_sum(array_column(array_filter($allData, fn($r) => $r['tipe']==='masuk'),  'jumlah'));
$totalKeluar = array_sum(array_column(array_filter($allData, fn($r) => $r['tipe']==='keluar'), 'jumlah'));
$txMasuk     = count(array_filter($allData, fn($r) => $r['tipe']==='masuk'));
$txKeluar    = count(array_filter($allData, fn($r) => $r['tipe']==='keluar'));

// ── Barang dropdown ──────────────────────────────────────────
$barangList = $db->query("SELECT id, kode, nama FROM barang ORDER BY nama");

$pageTitle  = 'Laporan & Ekspor';
$activePage = 'laporan';
include __DIR__ . '/../includes/header.php';
?>

<!-- ═══ FILTER ═══ -->
<div class="card mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-2">
        <label class="form-label">Dari Tanggal</label>
        <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Sampai Tanggal</label>
        <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Tipe Transaksi</label>
        <select name="type" class="form-select">
          <option value="">Semua</option>
          <option value="masuk"  <?= $type==='masuk'  ?'selected':'' ?>>Masuk</option>
          <option value="keluar" <?= $type==='keluar' ?'selected':'' ?>>Keluar</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Filter Barang</label>
        <select name="barang_id" class="form-select">
          <option value="">Semua Barang</option>
          <?php while ($b = $barangList->fetch_assoc()): ?>
          <option value="<?= $b['id'] ?>" <?= $barang==$b['id']?'selected':'' ?>>
            <?= htmlspecialchars($b['kode'].' — '.$b['nama']) ?>
          </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1">
          <i class="bi bi-funnel me-1"></i>Filter
        </button>
        <a href="laporan.php" class="btn btn-outline-secondary">Reset</a>
        <a href="?<?= http_build_query(['type'=>$type,'from'=>$from,'to'=>$to,'barang_id'=>$barang,'export'=>1]) ?>"
           class="btn btn-success">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i>CSV
        </a>
      </div>
    </form>
  </div>
</div>

<!-- ═══ SUMMARY STATS ═══ -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-arrow-down-circle-fill"></i></div>
        <div>
          <div class="stat-label">Total Masuk</div>
          <div class="stat-value text-success"><?= number_format($totalMasuk,0,',','.') ?></div>
          <div class="stat-label"><?= $txMasuk ?> transaksi</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-arrow-up-circle-fill"></i></div>
        <div>
          <div class="stat-label">Total Keluar</div>
          <div class="stat-value text-danger"><?= number_format($totalKeluar,0,',','.') ?></div>
          <div class="stat-label"><?= $txKeluar ?> transaksi</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-calculator-fill"></i></div>
        <div>
          <div class="stat-label">Selisih Bersih</div>
          <div class="stat-value text-info">
            <?= ($totalMasuk - $totalKeluar >= 0 ? '+' : '') . number_format($totalMasuk-$totalKeluar,0,',','.') ?>
          </div>
          <div class="stat-label">Masuk − Keluar</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-list-ol"></i></div>
        <div>
          <div class="stat-label">Total Record</div>
          <div class="stat-value text-warning"><?= count($allData) ?></div>
          <div class="stat-label"><?= htmlspecialchars("$from s/d $to") ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══ TABLE ═══ -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>
      <i class="bi bi-table me-2 text-primary"></i>Hasil Laporan
      <span class="badge bg-secondary ms-2"><?= count($allData) ?> baris</span>
    </span>
    <a href="?<?= http_build_query(['type'=>$type,'from'=>$from,'to'=>$to,'barang_id'=>$barang,'export'=>1]) ?>"
       class="btn btn-sm btn-success">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
    </a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0" id="lapTable">
        <thead class="table-light">
          <tr>
            <th>#</th><th>Tanggal</th><th>Tipe</th><th>Kode</th>
            <th>Nama Barang</th><th>Qty</th><th>Satuan</th>
            <th>Ref/PO</th><th>Pihak</th><th>Keterangan</th><th>Operator</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($allData)): ?>
            <tr><td colspan="11" class="text-center text-muted py-5">
              <i class="bi bi-inbox fs-2 d-block mb-2 opacity-25"></i>
              Tidak ada data pada periode yang dipilih
            </td></tr>
          <?php else: ?>
          <?php $no = 1; foreach ($allData as $r): ?>
          <tr>
            <td class="text-muted"><?= $no++ ?></td>
            <td style="white-space:nowrap"><?= $r['tanggal'] ?></td>
            <td>
              <span class="badge <?= $r['tipe']==='masuk' ? 'bg-success' : 'bg-danger' ?>
                    bg-opacity-15 text-<?= $r['tipe']==='masuk' ? 'success' : 'danger' ?>
                    border border-<?= $r['tipe']==='masuk' ? 'success' : 'danger' ?>">
                <i class="bi bi-arrow-<?= $r['tipe']==='masuk' ? 'down' : 'up' ?>-short"></i>
                <?= ucfirst($r['tipe']) ?>
              </span>
            </td>
            <td><code style="font-size:11.5px"><?= htmlspecialchars($r['kode']) ?></code></td>
            <td class="fw-semibold"><?= htmlspecialchars($r['barang_nama']) ?></td>
            <td class="fw-bold <?= $r['tipe']==='masuk' ? 'text-success' : 'text-danger' ?>">
              <?= $r['tipe']==='masuk' ? '+' : '−' ?><?= number_format($r['jumlah'],0,',','.') ?>
            </td>
            <td class="text-muted"><?= htmlspecialchars($r['satuan']) ?></td>
            <td><code style="font-size:11px"><?= htmlspecialchars($r['no_ref'] ?? '—') ?></code></td>
            <td style="font-size:12.5px"><?= htmlspecialchars($r['pihak'] ?? '—') ?></td>
            <td style="font-size:12px" class="text-muted"><?= htmlspecialchars($r['keterangan'] ?? '—') ?></td>
            <td style="font-size:12px" class="text-muted"><?= htmlspecialchars($r['operator'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if (count($allData) >= 500): ?>
  <div class="card-footer text-muted small">
    <i class="bi bi-info-circle me-1"></i>Ditampilkan maks. 500 baris. Gunakan Export CSV untuk data lengkap.
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
