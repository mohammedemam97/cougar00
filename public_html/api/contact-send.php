<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$data = read_json_body(16384);

if (!rate_limit('contact', client_ip(), 5, 600)) {
    json_response(['ok' => false, 'message' => 'Too many messages. Please wait a few minutes and try again.'], 429);
}

// Honeypot: bots often fill hidden fields.
if (trim((string)($data['website'] ?? '')) !== '') {
    json_response(['ok' => true]);
}

$name = trim((string)($data['name'] ?? ''));
$email = trim((string)($data['email'] ?? ''));
$topic = trim((string)($data['topic'] ?? 'General enquiry'));
$message = trim((string)($data['message'] ?? ''));

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'message' => 'Please provide a valid name, email and message.'], 422);
}

if (mb_strlen($name) > 120 || mb_strlen($email) > 190 || mb_strlen($topic) > 120 || mb_strlen($message) > 5000) {
    json_response(['ok' => false, 'message' => 'Your message is too long.'], 422);
}

$allowedTopics = ['Product enquiry', 'Order support', 'Warranty question', 'General enquiry'];
if (!in_array($topic, $allowedTopics, true)) {
    $topic = 'General enquiry';
}

$config = app_config();
$smtp = (array)($config['smtp'] ?? []);
$host = trim((string)($smtp['host'] ?? 'smtp.hostinger.com'));
$port = (int)($smtp['port'] ?? 587);
$username = trim((string)($smtp['username'] ?? ''));
$password = preg_replace('/\s+/', '', (string)($smtp['password'] ?? ''));
$fromEmail = trim((string)($smtp['from_email'] ?? $username));
$fromName = trim((string)($smtp['from_name'] ?? 'COUGAR Website'));
$to = trim((string)($smtp['to_email'] ?? 'contact@cougar.moustafasalama.com'));

if ($host === '' || $username === '' || $password === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    error_log('COUGAR contact: SMTP configuration is incomplete.');
    json_response(['ok' => false, 'message' => 'Email service is not configured yet.'], 500);
}

$cleanName = preg_replace('/[\r\n]+/', ' ', $name) ?: 'Website visitor';
$cleanEmail = preg_replace('/[\r\n]+/', '', $email) ?: $email;
$subject = 'COUGAR Website - ' . $topic . ' - ' . $cleanName;

$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeName = $esc($cleanName);
$safeEmail = $esc($cleanEmail);
$safeTopic = $esc($topic);
$safeMessage = nl2br($esc($message));
$sentAt = $esc(date('d M Y, h:i A T'));
$ip = $esc(client_ip());

$body = '<!doctype html><html><head><meta charset="UTF-8"></head>'
    . '<body style="margin:0;padding:0;background:#f2f2f2;font-family:Arial,Helvetica,sans-serif;color:#111;">'
    . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f2f2f2;padding:28px 12px;"><tr><td align="center">'
    . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:680px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e8e8e8;box-shadow:0 10px 30px rgba(0,0,0,.06);">'
    . '<tr><td style="background:#050505;padding:26px 30px;">'
    . '<div style="font-size:26px;font-weight:800;letter-spacing:1.5px;color:#ffffff;">COUGAR</div>'
    . '<div style="margin-top:4px;font-size:12px;letter-spacing:2px;color:#aaaaaa;text-transform:uppercase;">New website enquiry</div>'
    . '</td></tr>'
    . '<tr><td style="padding:30px;">'
    . '<div style="font-size:13px;color:#777;text-transform:uppercase;letter-spacing:1.4px;margin-bottom:8px;">' . $safeTopic . '</div>'
    . '<h1 style="margin:0 0 24px;font-size:26px;line-height:1.25;color:#111;">New message from ' . $safeName . '</h1>'
    . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:24px;">'
    . '<tr><td style="width:110px;padding:10px 0;color:#777;font-size:14px;border-bottom:1px solid #eee;">Name</td><td style="padding:10px 0;font-size:14px;font-weight:700;border-bottom:1px solid #eee;">' . $safeName . '</td></tr>'
    . '<tr><td style="width:110px;padding:10px 0;color:#777;font-size:14px;border-bottom:1px solid #eee;">Email</td><td style="padding:10px 0;font-size:14px;font-weight:700;border-bottom:1px solid #eee;"><a href="mailto:' . $safeEmail . '" style="color:#111;text-decoration:none;">' . $safeEmail . '</a></td></tr>'
    . '<tr><td style="width:110px;padding:10px 0;color:#777;font-size:14px;border-bottom:1px solid #eee;">Topic</td><td style="padding:10px 0;font-size:14px;font-weight:700;border-bottom:1px solid #eee;">' . $safeTopic . '</td></tr>'
    . '</table>'
    . '<div style="font-size:12px;text-transform:uppercase;letter-spacing:1.3px;color:#777;margin-bottom:10px;">Message</div>'
    . '<div style="background:#f7f7f7;border-radius:12px;padding:18px 20px;font-size:15px;line-height:1.7;color:#222;border:1px solid #ededed;">' . $safeMessage . '</div>'
    . '<div style="margin-top:24px;">'
    . '<a href="mailto:' . $safeEmail . '?subject=' . rawurlencode('Re: COUGAR Website - ' . $topic) . '" style="display:inline-block;background:#050505;color:#fff;text-decoration:none;font-size:14px;font-weight:700;padding:13px 20px;border-radius:999px;">Reply to customer</a>'
    . '</div>'
    . '</td></tr>'
    . '<tr><td style="padding:18px 30px;background:#fafafa;border-top:1px solid #eee;font-size:12px;line-height:1.6;color:#888;">'
    . 'Sent from cougar.moustafasalama.com &nbsp;&bull;&nbsp; ' . $sentAt . '<br>Visitor IP: ' . $ip
    . '</td></tr>'
    . '</table>'
    . '</td></tr></table>'
    . '</body></html>';

function smtp_read($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }
    if ($response === '') {
        $meta = stream_get_meta_data($socket);
        if (!empty($meta['timed_out'])) {
            throw new RuntimeException('SMTP_TIMEOUT');
        }
        throw new RuntimeException('SMTP_NO_RESPONSE');
    }
    return $response;
}

function smtp_expect($socket, array $codes, string $stage): string {
    $response = smtp_read($socket);
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException($stage . ':' . $code . ':' . trim($response));
    }
    return $response;
}

function smtp_cmd($socket, string $command, array $codes, string $stage): string {
    if (fwrite($socket, $command . "\r\n") === false) {
        throw new RuntimeException($stage . ':WRITE_FAILED');
    }
    return smtp_expect($socket, $codes, $stage);
}

function smtp_dot_stuff(string $data): string {
    $data = str_replace(["\r\n", "\r"], "\n", $data);
    $lines = explode("\n", $data);
    foreach ($lines as &$line) {
        if ($line !== '' && $line[0] === '.') {
            $line = '.' . $line;
        }
    }
    unset($line);
    return implode("\r\n", $lines);
}

function smtp_send_message(string $host, int $port, string $mode, string $username, string $password, string $fromEmail, string $fromName, string $to, string $replyName, string $replyEmail, string $subject, string $body): void {
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'SNI_enabled' => true,
            'peer_name' => $host,
        ],
    ]);

    $target = $mode === 'ssl' ? 'ssl://' . $host . ':' . $port : 'tcp://' . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($target, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        throw new RuntimeException('CONNECT:' . $errno . ':' . $errstr);
    }

    try {
        stream_set_timeout($socket, 20);
        smtp_expect($socket, [220], 'GREETING');
        smtp_cmd($socket, 'EHLO cougar.moustafasalama.com', [250], 'EHLO');

        if ($mode === 'tls') {
            smtp_cmd($socket, 'STARTTLS', [220], 'STARTTLS');
            $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                throw new RuntimeException('TLS_NEGOTIATION_FAILED');
            }
            smtp_cmd($socket, 'EHLO cougar.moustafasalama.com', [250], 'EHLO_TLS');
        }

        smtp_cmd($socket, 'AUTH LOGIN', [334], 'AUTH');
        smtp_cmd($socket, base64_encode($username), [334], 'AUTH_USER');
        smtp_cmd($socket, base64_encode($password), [235], 'AUTH_PASS');
        smtp_cmd($socket, 'MAIL FROM:<' . $fromEmail . '>', [250], 'MAIL_FROM');
        smtp_cmd($socket, 'RCPT TO:<' . $to . '>', [250, 251], 'RCPT_TO');
        smtp_cmd($socket, 'DATA', [354], 'DATA');

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $safeFromName = str_replace(["\r", "\n"], '', $fromName);
        $safeReplyName = str_replace(["\r", "\n"], '', $replyName);
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $safeFromName . ' <' . $fromEmail . '>',
            'To: <' . $to . '>',
            'Reply-To: ' . $safeReplyName . ' <' . $replyEmail . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@cougar.moustafasalama.com>',
        ];

        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        if (fwrite($socket, smtp_dot_stuff($payload) . "\r\n.\r\n") === false) {
            throw new RuntimeException('MESSAGE_WRITE_FAILED');
        }
        smtp_expect($socket, [250], 'MESSAGE_ACCEPT');
        @fwrite($socket, "QUIT\r\n");
    } finally {
        @fclose($socket);
    }
}

try {
    // Primary route: Gmail SMTP submission over STARTTLS on port 587.
    try {
        smtp_send_message($host, $port ?: 587, 'tls', $username, $password, $fromEmail, $fromName, $to, $cleanName, $cleanEmail, $subject, $body);
    } catch (Throwable $primaryError) {
        // Fallback for hosting providers that handle implicit TLS more reliably.
        error_log('COUGAR contact primary SMTP failed: ' . $primaryError->getMessage());
        smtp_send_message($host, 465, 'ssl', $username, $password, $fromEmail, $fromName, $to, $cleanName, $cleanEmail, $subject, $body);
    }

    json_response(['ok' => true, 'message' => 'Message sent successfully.']);
} catch (Throwable $e) {
    error_log('COUGAR contact SMTP failure: ' . $e->getMessage());
    $publicCode = 'SMTP_FAILED';
    $raw = $e->getMessage();
    if (str_starts_with($raw, 'CONNECT:')) $publicCode = 'SMTP_CONNECT';
    elseif (str_starts_with($raw, 'AUTH_PASS:535')) $publicCode = 'SMTP_AUTH';
    elseif (str_starts_with($raw, 'STARTTLS:') || str_contains($raw, 'TLS_NEGOTIATION')) $publicCode = 'SMTP_TLS';
    elseif (str_starts_with($raw, 'RCPT_TO:')) $publicCode = 'SMTP_RECIPIENT';

    json_response([
        'ok' => false,
        'message' => 'Email could not be sent (' . $publicCode . '). Please try again.'
    ], 500);
}
