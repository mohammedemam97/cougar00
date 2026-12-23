<?php
require_once __DIR__ . '/../inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'name' => (string)setting('store_name', 'COUGAR Electronics'),
    'email' => trim((string)setting('store_email', '')),
    'phone' => trim((string)setting('store_phone', '')),
    'whatsapp' => trim((string)setting('whatsapp', '')),
    'address' => trim((string)setting('store_address', '')),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
