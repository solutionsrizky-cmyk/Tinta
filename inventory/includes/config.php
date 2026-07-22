<?php
// ─── Base URL (sesuaikan jika nama folder berbeda) ───────────
define('BASE_URL', '/inventory/');
define('APP_NAME', 'SYNTA');
define('APP_VERSION', '1.0.0');

// ─── Load config ─────────────────────────────────────────────
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
