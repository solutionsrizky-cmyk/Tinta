<?php
/**
 * Auth Middleware & Session Helper
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Cek apakah sudah login ─────────────────────────────────
function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

// ─── Cek role admin ─────────────────────────────────────────
function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        $_SESSION['flash_error'] = 'Akses ditolak. Halaman ini hanya untuk Admin.';
        header('Location: ' . BASE_URL . 'pages/keluar.php');
        exit;
    }
}

// ─── Shortcut ambil data session ────────────────────────────
function authUser()  { return $_SESSION['user_id']  ?? null; }
function authName()  { return $_SESSION['nama']      ?? 'Guest'; }
function authRole()  { return $_SESSION['role']      ?? 'user'; }
function isAdmin()   { return authRole() === 'admin'; }
function isLoggedIn(){ return !empty($_SESSION['user_id']); }

// ─── Flash messages ─────────────────────────────────────────
function flashSuccess($msg) { $_SESSION['flash_success'] = $msg; }
function flashError($msg)   { $_SESSION['flash_error']   = $msg; }
function flashInfo($msg)    { $_SESSION['flash_info']    = $msg; }

function renderFlash() {
    $out = '';
    foreach (['success','error','info','warning'] as $type) {
        $key = 'flash_' . $type;
        if (!empty($_SESSION[$key])) {
            $cls = ['success'=>'success','error'=>'danger','info'=>'info','warning'=>'warning'][$type];
            $out .= '<div class="alert alert-'.$cls.' alert-dismissible fade show mx-0 mb-3" role="alert">'
                  . '<i class="bi bi-'.($type==='success'?'check-circle':'exclamation-triangle').'-fill me-2"></i>'
                  . htmlspecialchars($_SESSION[$key])
                  . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION[$key]);
        }
    }
    return $out;
}

// ─── CSRF ─────────────────────────────────────────────────
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        flashError('Token keamanan tidak valid. Silakan coba lagi.');
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? BASE_URL));
        exit;
    }
}
