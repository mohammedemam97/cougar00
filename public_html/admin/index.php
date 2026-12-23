<?php
require_once __DIR__ . '/_layout.php'; require_admin(); if(!is_full_admin()){ header('Location: products.php'); exit; }
$pdo=db();
$stats=[
 'revenue'=>(float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
 'orders'=>(int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
 'products'=>(int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=1")->fetchColumn(),
 'low'=>(int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=1 AND stock_qty<=3")->fetchColumn(),
];
$recent=$pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 8")->fetchAll();
admin_header('Dashboard','dashboard');
?>
<div class="grid stats">
  <div class="card stat"><div class="stat-label">TOTAL REVENUE</div><div class="stat-value"><?=h(money($stats['revenue']))?></div></div>
  <div class="card stat"><div class="stat-label">TOTAL ORDERS</div><div class="stat-value"><?=number_format($stats['orders'])?></div></div>
  <div class="card stat"><div class="stat-label">ACTIVE PRODUCTS</div><div class="stat-value"><?=number_format($stats['products'])?></div></div>
  <div class="card stat"><div class="stat-label">LOW STOCK</div><div class="stat-value"><?=$stats['low']?></div></div>
</div>
<div class="card panel" style="margin-top:18px"><div class="panel-head"><h2>Recent Orders</h2><a class="btn btn-light" href="orders.php">View all</a></div><div class="table-wrap"><table><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th>Fulfillment</th></tr></thead><tbody><?php if(!$recent):?><tr><td colspan="5" class="muted">No orders yet.</td></tr><?php endif;?><?php foreach($recent as $o):?><tr><td><a href="order.php?id=<?=$o['id']?>"><strong><?=h($o['order_number'])?></strong></a></td><td><?=h(date('d M Y H:i',strtotime($o['created_at'])))?></td><td><?=h(money((float)$o['total']))?></td><td><span class="pill <?=$o['payment_status']==='paid'?'green':($o['payment_status']==='error'?'red':'amber')?>"><?=h(ucfirst($o['payment_status']))?></span></td><td><span class="pill"><?=h(ucfirst($o['fulfillment_status']))?></span></td></tr><?php endforeach;?></tbody></table></div></div>
<?php admin_footer(); ?>
