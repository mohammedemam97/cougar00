<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Dubai');

function app_config(?string $key = null) {
    global $config;
    if ($key === null) return $config;
    $parts = explode('.', $key);
    $value = $config;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) return null;
        $value = $value[$part];
    }
    return $value;
}



function request_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function client_ip(): string {
    $candidates = [$_SERVER['HTTP_CF_CONNECTING_IP'] ?? '', $_SERVER['REMOTE_ADDR'] ?? ''];
    foreach ($candidates as $ip) {
        $ip = trim((string)$ip);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return 'unknown';
}

function security_secret(): string {
    $configured = trim((string)(app_config('security_secret') ?? ''));
    if ($configured !== '' && !str_starts_with($configured, 'CHANGE_ME')) return $configured;
    $net = (string)(app_config('network.api_key') ?? '');
    $dbp = (string)(app_config('db.pass') ?? '');
    return hash('sha256', 'COUGAR|' . $net . '|' . $dbp);
}

function order_public_token(string $networkReference, string $merchantReference): string {
    return hash_hmac('sha256', $networkReference . '|' . $merchantReference, security_secret());
}

function ensure_rate_limit_table(): void {
    static $ready = false;
    if ($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        rate_key VARCHAR(190) PRIMARY KEY,
        attempts INT UNSIGNED NOT NULL DEFAULT 0,
        window_start DATETIME NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ready = true;
}

function rate_limit(string $scope, string $identity, int $limit, int $windowSeconds): bool {
    ensure_rate_limit_table();
    $key = hash('sha256', $scope . '|' . $identity);
    $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
    $pdo = db();
    $stmt = $pdo->prepare("INSERT INTO rate_limits (rate_key, attempts, window_start)
        VALUES (?, 1, NOW())
        ON DUPLICATE KEY UPDATE
          attempts = IF(window_start < ?, 1, attempts + 1),
          window_start = IF(window_start < ?, NOW(), window_start)");
    $stmt->execute([$key, $cutoff, $cutoff]);
    $check = $pdo->prepare('SELECT attempts FROM rate_limits WHERE rate_key=? LIMIT 1');
    $check->execute([$key]);
    return (int)($check->fetchColumn() ?: 0) <= $limit;
}

function clear_rate_limit(string $scope, string $identity): void {
    try {
        ensure_rate_limit_table();
        $key = hash('sha256', $scope . '|' . $identity);
        $stmt = db()->prepare('DELETE FROM rate_limits WHERE rate_key=?');
        $stmt->execute([$key]);
    } catch (Throwable $e) {
        error_log('COUGAR rate-limit cleanup failed: ' . $e->getMessage());
    }
}

function safe_log(Throwable $e, string $context = ''): void {
    error_log('COUGAR' . ($context ? ' [' . $context . ']' : '') . ': ' . $e->getMessage());
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $cfg = app_config('db');
    if (!$cfg || str_starts_with((string)$cfg['name'], 'CHANGE_ME')) {
        throw new RuntimeException('Database is not configured. Edit config.php first.');
    }
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $cfg['host'], $cfg['name'], $cfg['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function setting(string $key, $default = null) {
    static $cache = [];
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $cache[$key] = ($row ? $row['setting_value'] : $default);
    } catch (Throwable $e) {
        return $default;
    }
}

function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(int $maxBytes = 65536): array {
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > $maxBytes) throw new RuntimeException('Request body too large.');
    $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($raw !== false && strlen($raw) > $maxBytes) throw new RuntimeException('Request body too large.');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}

function money(float $value): string {
    return 'AED ' . number_format($value, 2);
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
