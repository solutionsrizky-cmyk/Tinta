<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();

$db = getDB();


// ── Stats ────────────────────────────────────────────────────
$totalBarang  = $db->query("SELECT COUNT(*) FROM barang")->fetch_row()[0];
$totalStok    = $db->query("SELECT COALESCE(SUM(stok),0) FROM barang")->fetch_row()[0];
$stokRendah   = $db->query("SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum")->fetch_row()[0];

$today = date('Y-m-d');
$txHariIni = $db->query("
  SELECT
    (SELECT COUNT(*) FROM transaksi_masuk  WHERE tanggal='$today') +
    (SELECT COUNT(*) FROM transaksi_keluar WHERE tanggal='$today') AS total
")->fetch_row()[0];

// ── Chart data: 30 hari terakhir ─────────────────────────────
$chartLabels = [];
$chartMasuk  = [];
$chartKeluar = [];

$dataMasuk = [];
$dataKeluar = [];

/* Query barang masuk */
$qMasuk = $db->query("
    SELECT DATE(tanggal) tgl,
           SUM(jumlah) total
    FROM transaksi_masuk
    WHERE tanggal >= CURDATE() - INTERVAL 29 DAY
    GROUP BY DATE(tanggal)
");

while ($r = $qMasuk->fetch_assoc()) {
    $dataMasuk[$r['tgl']] = (int)$r['total'];
}

/* Query barang keluar */
$qKeluar = $db->query("
    SELECT DATE(tanggal) tgl,
           SUM(jumlah) total
    FROM transaksi_keluar
    WHERE tanggal >= CURDATE() - INTERVAL 29 DAY
    GROUP BY DATE(tanggal)
");

while ($r = $qKeluar->fetch_assoc()) {
    $dataKeluar[$r['tgl']] = (int)$r['total'];
}

/* ===== DI SINI POSISI for ===== */

for ($i = 29; $i >= 0; $i--) {

    $tgl = date('Y-m-d', strtotime("-$i days"));

    $chartLabels[] = date('d/m', strtotime($tgl));

    $chartMasuk[] = $dataMasuk[$tgl] ?? 0;

    $chartKeluar[] = $dataKeluar[$tgl] ?? 0;
}

// ── Stok rendah ──────────────────────────────────────────────
$lowStock = $db->query("
    SELECT
        b.*,  
        k.nama AS kategori_nama,
        ROUND(
        (b.stok / GREATEST(b.stok_minimum,1)) * 100,
        0
    ) AS persen_stok

FROM barang b

LEFT JOIN kategori k
    ON b.kategori_id = k.id

WHERE b.stok <= b.stok_minimum

ORDER BY
    b.stok ASC,
    b.nama ASC

LIMIT 8;
");
// ── Transaksi terbaru ─────────────────────────────────────────
$recentTx = $db->query("
  SELECT 'masuk' AS tipe, tm.tanggal, b.nama AS barang_nama, b.kode,
         tm.jumlah, tm.supplier AS pihak, u.nama AS operator
  FROM transaksi_masuk tm
  JOIN barang b ON b.id=tm.barang_id
  LEFT JOIN users u ON u.id=tm.user_id
  UNION ALL
  SELECT 'keluar', tk.tanggal, b.nama, b.kode,
         tk.jumlah, tk.penerima, u.nama
  FROM transaksi_keluar tk
  JOIN barang b ON b.id=tk.barang_id
  LEFT JOIN users u ON u.id=tk.user_id
  ORDER BY tanggal DESC, tipe
  LIMIT 10
");

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
include __DIR__ . '/includes/header.php';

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

?>




<!-- Table -->
<div class="card">
  <div class="card-header"><i class="bi bi-table me-2"></i>STOCK (<?= $barangList->num_rows ?> item)</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th>
              <th>Stok</th><th>Status</th>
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
             </td>
            <td>
              <?php if ($low): ?>
                <span class="badge bg-danger bg-opacity-15 text-danger border border-danger"><i class="bi bi-exclamation-triangle me-1"></i>Menipis</span>
              <?php else: ?>
                <span class="badge bg-success bg-opacity-15 text-success border border-success"><i class="bi bi-check-circle me-1"></i>Normal</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
           
            </td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

   
  
      


<?php
$extraJs = "
const ctx = document.getElementById('txChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: " . json_encode($chartLabels) . ",
    datasets: [
      { label: 'Masuk',  data: " . json_encode($chartMasuk)  . ",
        backgroundColor: 'rgba(16,185,129,.7)',  borderRadius: 5 },
      { label: 'Keluar', data: " . json_encode($chartKeluar) . ",
        backgroundColor: 'rgba(239,68,68,.7)',   borderRadius: 5 },
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { font: { size: 12 } } } },
    scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
  }
});
";
include __DIR__ . '/includes/footer.php';
?>
<table class="table align-middle">
    <thead>
        <tr>
            <th>Nama Barang</th>
            <th>Stok</th>
            <th>Minimum</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>

    
