<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/network.php';

if (!rate_limit('checkout_verify', client_ip(), 30, 600)) {
    json_response(['error'=>'Too many verification attempts. Please wait and try again.'],429);
}

try {
    $ref = trim((string)($_GET['ref'] ?? ''));
    $token = trim((string)($_GET['token'] ?? ''));
    if (!$ref || !$token) throw new InvalidArgumentException('Payment verification data is missing.');
    if (strlen($ref) > 160 || strlen($token) !== 64 || !ctype_xdigit($token)) throw new InvalidArgumentException('Invalid payment verification data.');

    $pdo = db();
    $local = $pdo->prepare('SELECT id,order_number FROM orders WHERE network_reference=? LIMIT 1');
    $local->execute([$ref]);
    $localOrder = $local->fetch();
    if (!$localOrder) throw new InvalidArgumentException('Payment order was not found.');
    $expected = order_public_token($ref, (string)$localOrder['order_number']);
    if (!hash_equals($expected, strtolower($token))) throw new InvalidArgumentException('Invalid payment verification token.');

    $outlet = rawurlencode((string)app_config('network.outlet_reference'));
    $order = network_request('GET', "/transactions/outlets/$outlet/orders/" . rawurlencode($ref));
    $state = network_payment_state($order);
    $paid = in_array($state,['PURCHASED','CAPTURED'],true);
    $merchantRef = (string)($order['merchantOrderReference'] ?? $order['merchantDefinedData']['orderId'] ?? '');
    if ($merchantRef === '' || !hash_equals((string)$localOrder['order_number'], $merchantRef)) {
        throw new RuntimeException('Payment reference mismatch.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE orders SET network_state=?, payment_status=? WHERE id=?');
    $stmt->execute([$state,$paid?'paid':(strtolower($state ?: 'pending')),(int)$localOrder['id']]);
    if ($paid) {
        $flagKey='stock_reduced_order_' . (int)$localOrder['id'];
        $claim = $pdo->prepare('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)');
        $claim->execute([$flagKey,'1']);
        if ($claim->rowCount() === 1) {
            $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
            $items->execute([(int)$localOrder['id']]);
            foreach($items->fetchAll() as $it) {
                if($it['product_id']) {
                    $upd = $pdo->prepare('UPDATE products SET stock_qty=GREATEST(stock_qty-?,0) WHERE id=?');
                    $upd->execute([(int)$it['quantity'],(int)$it['product_id']]);
                }
            }
        }
    }
    $pdo->commit();

    json_response([
        'reference'=>$order['reference']??$ref,
        'merchantOrderReference'=>$merchantRef,
        'state'=>$state,
        'paid'=>$paid,
        'amount'=>$order['amount']??null
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['error'=>$e->getMessage()],422);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    safe_log($e, 'network-order verify');
    json_response(['error'=>'Payment could not be verified right now. Please try again.'],500);
}
