<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('cougar_admin');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => request_is_https(),
        'cookie_path' => '/admin',
    ]);
}

$now = time();
if (!empty($_SESSION['admin']) && !empty($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > 3600) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = $now;

function admin_user(): ?array { return $_SESSION['admin'] ?? null; }
function admin_role(): string { return (string)(admin_user()['role'] ?? 'admin'); }
function is_full_admin(): bool { return admin_role() === 'admin'; }
function can_manage_products(): bool { return in_array(admin_role(), ['admin','product_editor'], true); }
function require_admin(): void {
    if (!admin_user()) {
        header('Location: login.php');
        exit;
    }
}
function require_full_admin(): void {
    require_admin();
    if (!is_full_admin()) {
        http_response_code(403);
        exit('Access denied. This account can manage products only.');
    }
}
function require_product_manager(): void {
    require_admin();
    if (!can_manage_products()) {
        http_response_code(403);
        exit('Access denied.');
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$token || !hash_equals(csrf_token(), (string)$token)) {
        http_response_code(419); exit('Invalid CSRF token.');
    }
}
