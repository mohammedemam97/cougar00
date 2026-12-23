<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/network.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['error'=>'Method not allowed'],405);
if (!rate_limit('checkout_create', client_ip(), 8, 600)) {
    json_response(['error'=>'Too many checkout attempts. Please wait a few minutes and try again.'],429);
}

try {
    if (!network_configured()) throw new RuntimeException('Payment service is not configured.');
    $payload = read_json_body(32768);
    $rawItems = $payload['items'] ?? [];
    if (!is_array($rawItems) || !$rawItems) throw new InvalidArgumentException('Your cart is empty.');
    if (count($rawItems) > 50) throw new InvalidArgumentException('Too many cart items.');

    $pdo = db();
    $items = [];
    $seen = [];
    foreach ($rawItems as $raw) {
        if (!is_array($raw)) continue;
        $id = (int)($raw['id'] ?? 0);
        $qty = max(1, min(10, (int)($raw['quantity'] ?? 1)));
        if ($id <= 0) continue;
        if (isset($seen[$id])) { $seen[$id] = min(10, $seen[$id] + $qty); continue; }
        $seen[$id] = $qty;
    }
    if (!$seen) throw new InvalidArgumentException('Your cart is empty.');

    foreach ($seen as $id => $qty) {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id=? AND active=1 LIMIT 1');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if (!$p || (int)$p['stock_qty'] < $qty) throw new InvalidArgumentException('A product in your cart is unavailable or out of stock.');
        $items[] = ['product'=>$p,'quantity'=>$qty];
    }

    $subtotal = 0.0;
    foreach ($items as $entry) $subtotal += (float)$entry['product']['price'] * $entry['quantity'];
    $freeMin = (float)setting('free_shipping_min','500');
    $shippingFee = (float)setting('shipping_fee','29');
    $shipping = ($subtotal > 0 && $subtotal < $freeMin) ? $shippingFee : 0.0;
    $tax = 0.0;
    $total = round($subtotal + $shipping, 2);
    if ($total <= 0 || $total > 1000000) throw new InvalidArgumentException('Invalid order total.');
    $merchantRef = 'COUGAR-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO orders (order_number,subtotal,shipping,tax,total,currency,payment_status,fulfillment_status) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([$merchantRef,$subtotal,$shipping,$tax,$total,'AED','pending','pending']);
    $orderId = (int)$pdo->lastInsertId();
    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?)');
    foreach ($items as $entry) {
        $p = $entry['product']; $qty = $entry['quantity'];
        $itemStmt->execute([$orderId,(int)$p['id'],$p['name'],(float)$p['price'],$qty,(float)$p['price']*$qty]);
    }
    $pdo->commit();

    $siteUrl = rtrim((string)app_config('site_url'), '/');
    if (!$siteUrl || !filter_var($siteUrl, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($siteUrl), 'https://')) {
        throw new RuntimeException('Secure site URL is not configured.');
    }

    $value = (int)round($total * 100);
    $body = [
        'action'=>'PURCHASE',
        'amount'=>['currencyCode'=>'AED','value'=>$value],
        'language'=>'en',
        'merchantOrderReference'=>$merchantRef,
        'paymentAttempts'=>3,
        'merchantAttributes'=>[
            'redirectUrl'=>$siteUrl . '/checkout.html?payment=return',
            'cancelUrl'=>$siteUrl . '/cart.html?payment=cancelled',
            'cancelText'=>'Return to Cart',
            'skipConfirmationPage'=>true,
        ],
        'merchantDefinedData'=>['store'=>'COUGAR','orderId'=>$merchantRef,'itemCount'=>(string)array_sum(array_column($items,'quantity'))],
        'categorizedOrderSummary'=>true,
        'orderSummary'=>[
            'total'=>['currencyCode'=>'AED','value'=>$value],
            'items'=>array_map(function($entry){
                $p=$entry['product']; $q=$entry['quantity'];
                return ['category'=>$p['category'] ?: 'Products','description'=>mb_substr((string)$p['name'],0,120),'quantity'=>$q,'totalPrice'=>['currencyCode'=>'AED','value'=>(int)round((float)$p['price']*$q*100)]];
            },$items)
        ]
    ];
    $email = trim((string)setting('network_order_email',''));
    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) $body['emailAddress'] = $email;

    try {
        $outlet = rawurlencode((string)app_config('network.outlet_reference'));
        $order = network_request('POST', "/transactions/outlets/$outlet/orders", $body);
        $url = $order['_links']['payment']['href'] ?? null;
        $reference = trim((string)($order['reference'] ?? ''));
        if (!$url || !$reference || !filter_var($url, FILTER_VALIDATE_URL)) throw new RuntimeException('Invalid payment gateway response.');
        $stmt = $pdo->prepare('UPDATE orders SET network_reference=?, network_state=? WHERE id=?');
        $stmt->execute([$reference,'ORDER_CREATED',$orderId]);
        $publicToken = order_public_token($reference, $merchantRef);
        json_response(['url'=>$url,'orderReference'=>$reference,'merchantOrderReference'=>$merchantRef,'publicToken'=>$publicToken]);
    } catch (Throwable $e) {
        safe_log($e, 'create-network-order gateway');
        $pdo->prepare("UPDATE orders SET payment_status='error', network_state='ERROR' WHERE id=?")->execute([$orderId]);
        json_response(['error'=>'Unable to start payment right now. Please try again.'],502);
    }
} catch (InvalidArgumentException $e) {
    json_response(['error'=>$e->getMessage()],422);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    safe_log($e, 'create-network-order');
    json_response(['error'=>'Unable to start payment right now. Please try again.'],500);
}
