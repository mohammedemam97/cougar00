<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function network_base_url(): string {
    return strtolower((string)app_config('network.environment')) === 'production'
        ? 'https://api-gateway.ngenius-payments.com'
        : 'https://api-gateway.sandbox.ngenius-payments.com';
}

function network_configured(): bool {
    $key = trim((string)app_config('network.api_key'));
    $outlet = trim((string)app_config('network.outlet_reference'));
    return $key !== '' && $outlet !== '' && !str_starts_with($key, 'CHANGE_ME') && !str_starts_with($outlet, 'CHANGE_ME');
}

function http_json(string $method, string $url, array $headers = [], ?array $body = null): array {
    $ch = curl_init($url);
    $headerLines = [];
    foreach ($headers as $k => $v) $headerLines[] = $k . ': ' . $v;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headerLines,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES));
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Payment connection failed: ' . $err);
    }
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode($raw ?: '{}', true);
    if (!is_array($data)) $data = [];
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException((string)($data['message'] ?? $data['error'] ?? "Network request failed ($status)."));
    }
    return $data;
}

function network_access_token(): string {
    $apiKey = trim((string)app_config('network.api_key'));
    if (!network_configured()) throw new RuntimeException('Network International is not configured in config.php.');
    $data = http_json('POST', network_base_url() . '/identity/auth/access-token', [
        'Authorization' => 'Basic ' . $apiKey,
        'Content-Type' => 'application/vnd.ni-identity.v1+json',
        'Accept' => 'application/vnd.ni-identity.v1+json',
    ], []);
    if (empty($data['access_token'])) throw new RuntimeException('Network International did not return an access token.');
    return (string)$data['access_token'];
}

function network_request(string $method, string $path, ?array $body = null): array {
    $token = network_access_token();
    $headers = [
        'Authorization' => 'Bearer ' . $token,
        'Accept' => 'application/vnd.ni-payment.v2+json',
    ];
    if ($body !== null) $headers['Content-Type'] = 'application/vnd.ni-payment.v2+json';
    return http_json($method, network_base_url() . $path, $headers, $body);
}

function network_payment_state(array $order): string {
    $payments = $order['_embedded']['payment'] ?? [];
    if (!is_array($payments) || !$payments) return '';
    $last = end($payments);
    return is_array($last) ? (string)($last['state'] ?? '') : '';
}
