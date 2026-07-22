<?php
// includes/header.php
// Requires: $pageTitle (string)
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?></title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --sidebar-w: 240px;
      --sidebar-bg: #0f172a;
      --sidebar-active: #1d4ed8;
      --topbar-h: 60px;
    }
    * { font-family: 'Inter', sans-serif; }
    body { background: #f1f5f9; }

    /* ── SIDEBAR ── */
    #sidebar {
      position: fixed; top: 0; left: 0; height: 100vh;
      width: var(--sidebar-w); background: var(--sidebar-bg);
      display: flex; flex-direction: column; z-index: 1040;
      transition: transform .25s;
    }
    .sidebar-brand {
      padding: 22px 20px 18px;
      border-bottom: 1px solid rgba(255,255,255,.07);
    }
    .sidebar-brand h5 { color: #fff; font-weight: 700; font-size: 17px; margin: 0; }
    .sidebar-brand small { color: #64748b; font-size: 11px; }

    .sidebar-nav { flex: 1; padding: 14px 10px; overflow-y: auto; }
    .nav-section { color: #475569; font-size: 10px; font-weight: 600;
      letter-spacing: .8px; text-transform: uppercase;
      padding: 10px 10px 4px; margin-top: 6px; }

    .sidebar-link {
      display: flex; align-items: center; gap: 10px;
      padding: 9px 12px; border-radius: 8px; margin-bottom: 2px;
      color: #94a3b8; font-size: 13.5px; text-decoration: none;
      transition: .15s;
    }
    .sidebar-link:hover  { background: rgba(255,255,255,.06); color: #e2e8f0; }
    .sidebar-link.active { background: var(--sidebar-active); color: #fff; }
    .sidebar-link i { font-size: 16px; flex-shrink: 0; }
    .sidebar-link .badge-count {
      margin-left: auto; background: #ef4444; color: #0e0101;
      font-size: 10px; padding: 2px 6px; border-radius: 10px;
    }

    .sidebar-footer {
      padding: 14px 12px; border-top: 1px solid rgba(255,255,255,.07);
    }
    .user-card {
      display: flex; align-items: center; gap: 10px;
      padding: 8px 10px; border-radius: 8px; margin-bottom: 8px;
    }
    .user-avatar {
      width: 32px; height: 32px; border-radius: 50%;
      background: #1d4ed8; display: flex; align-items: center;
      justify-content: center; font-size: 13px; font-weight: 700; color: #fff; flex-shrink: 0;
    }
    .user-name  { color: #e2e8f0; font-size: 13px; font-weight: 600; line-height: 1.2; }
    .user-role  { color: #64748b; font-size: 11px; }

    /* ── TOPBAR ── */
    #topbar {
      position: fixed; top: 0; left: var(--sidebar-w); right: 0;
      height: var(--topbar-h); background: #fff;
      border-bottom: 1px solid #e2e8f0;
      display: flex; align-items: center; padding: 0 28px;
      justify-content: space-between; z-index: 1030;
    }
    #topbar .page-title { font-size: 16px; font-weight: 600; color: #0f172a; }
    #topbar .breadcrumb { font-size: 12px; margin: 0; }
    .topbar-right { display: flex; align-items: center; gap: 12px; }

    /* ── CONTENT ── */
    #main-content {
      margin-left: var(--sidebar-w);
      margin-top: var(--topbar-h);
      padding: 28px;
      min-height: calc(100vh - var(--topbar-h));
    }

    /* ── CARDS ── */
    .stat-card { border: none; border-radius: 12px; }
    .stat-card .card-body { padding: 20px; }
    .stat-icon {
      width: 44px; height: 44px; border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 20px;
    }
    .stat-value { font-size: 28px; font-weight: 700; line-height: 1; }
    .stat-label { font-size: 12.5px; color: #64748b; font-weight: 500; }

    /* ── TABLE ── */
    .table th { font-size: 12px; font-weight: 600; color: #64748b;
      text-transform: uppercase; letter-spacing: .5px; border-top: none; }
    .table td { font-size: 13.5px; vertical-align: middle; }
    .table-hover tbody tr:hover { background: #f8fafc; }

    /* ── MISC ── */
    .card { border: 1px solid #e2e8f0; border-radius: 12px; }
    .card-header { background: transparent; border-bottom: 1px solid #e2e8f0;
      padding: 16px 20px; font-weight: 600; font-size: 14.5px; }
    .btn { font-size: 13.5px; font-weight: 500; }
    .form-label { font-size: 12.5px; font-weight: 500; color: #374151; }
    .form-control, .form-select { font-size: 13.5px; }
    .badge { font-size: 11.5px; font-weight: 500; }
    code { font-size: 12px; }

    /* ── RESPONSIVE ── */
    @media (max-width: 768px) {
      #sidebar { transform: translateX(-100%); }
      #sidebar.show { transform: translateX(0); }
      #topbar, #main-content { left: 0 !important; margin-left: 0 !important; }
      #main-content { padding: 16px; }
    }

    /* ── STOCK PROGRESS ── */
    .stok-bar { height: 5px; border-radius: 3px; background: #e2e8f0; overflow: hidden; }
    .stok-fill { height: 100%; border-radius: 3px; }

    /* ── WHATSAPP BUTTON ── */
    .btn-wa { background: #25d366; color: #fff; border: none; }
    .btn-wa:hover { background: #1ebe5d; color: #fff; }
  </style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<div id="sidebar">
  <div class="sidebar-brand">
    <h5>💧 <?= APP_NAME ?></h5>
    <small>Inventory Tinta </small>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">Utama</div>
    <a href="<?= BASE_URL ?>index.php"
       class="sidebar-link <?= ($activePage??'')==='dashboard' ? 'active' : '' ?>">
      <i class="bi bi-grid-1x2-fill"></i> Dashboard
    </a>

    <?php if (isAdmin()): ?>
    <div class="nav-section">Manajemen</div>
    <a href="<?= BASE_URL ?>pages/barang.php"
       class="sidebar-link <?= ($activePage??'')==='barang' ? 'active' : '' ?>">
      <i class="bi bi-box-seam"></i> Data Barang
    </a>
    <a href="<?= BASE_URL ?>pages/masuk.php"
       class="sidebar-link <?= ($activePage??'')==='masuk' ? 'active' : '' ?>">
      <i class="bi bi-box-arrow-in-down"></i> Barang Masuk
    </a>
    <?php endif; ?>

    <a href="<?= BASE_URL ?>pages/keluar.php"
       class="sidebar-link <?= ($activePage??'')==='keluar' ? 'active' : '' ?>">
      <i class="bi bi-box-arrow-up"></i> Barang Keluar
    </a>

    <?php if (isAdmin()): ?>
    <div class="nav-section">Laporan</div>
    <a href="<?= BASE_URL ?>pages/laporan.php"
       class="sidebar-link <?= ($activePage??'')==='laporan' ? 'active' : '' ?>">
      <i class="bi bi-bar-chart-line-fill"></i> Laporan &amp; Ekspor
    </a>
    <a href="<?= BASE_URL ?>pages/users.php"
       class="sidebar-link <?= ($activePage??'')==='users' ? 'active' : '' ?>">
      <i class="bi bi-people-fill"></i> Manajemen User
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= strtoupper(substr(authName(), 0, 1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars(authName()) ?></div>
        <div class="user-role"><?= isAdmin() ? '👑 Administrator' : '👤 Operator' ?></div>
      </div>
    </div>
    <a href="<?= BASE_URL ?>logout.php" class="btn btn-sm btn-outline-secondary w-100">
      <i class="bi bi-box-arrow-left me-1"></i> Keluar
    </a>
  </div>
</div>

<!-- ═══════════════ TOPBAR ═══════════════ -->
<div id="topbar">
  <div class="d-flex align-items-center gap-3">
    <button class="btn btn-sm btn-light d-md-none" id="sidebarToggle">
      <i class="bi bi-list fs-5"></i>
    </button>
    <div>
      <div class="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
    </div>
  </div>
  <div class="topbar-right">
    <span class="text-muted" style="font-size:12px" id="topbar-clock"></span>
    <div class="dropdown">
      <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
        <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars(authName()) ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><span class="dropdown-item-text text-muted small">
          <?= isAdmin() ? '👑 Administrator' : '👤 Operator Gudang' ?>
        </span></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php">
          <i class="bi bi-box-arrow-left me-2"></i>Logout
        </a></li>
      </ul>
    </div>
  </div>
</div>

<!-- ═══════════════ CONTENT WRAPPER ═══════════════ -->
<div id="main-content">
  <!-- Flash Messages -->
  <?= renderFlash() ?>
