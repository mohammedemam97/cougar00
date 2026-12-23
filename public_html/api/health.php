<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/network.php';
$ok = false;
try { db()->query('SELECT 1'); $ok = network_configured(); } catch (Throwable $e) { safe_log($e, 'health'); }
json_response(['ok'=>$ok], $ok ? 200 : 503);
