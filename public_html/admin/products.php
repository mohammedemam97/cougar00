<?php
require_once __DIR__ . '/_layout.php'; require_product_manager();
$q=trim((string)($_GET['q']??''));
$sql='SELECT * FROM products'; $args=[];
if($q!==''){ $sql.=' WHERE name LIKE ? OR brand LIKE ? OR sku LIKE ?'; $like="%$q%"; $args=[$like,$like,$like]; }
$sql.=' ORDER BY id DESC'; $stmt=db()->prepare($sql); $stmt->execute($args); $rows=$stmt->fetchAll();
admin_header('Products','products');
?>
<div class="card panel"><div class="panel-head"><form method="get" class="actions"><input name="q" value="<?=h($q)?>" placeholder="Search products..." style="padding:10px 12px;border:1px solid var(--line);border-radius:11px"><button class="btn btn-light">Search</button></form><a class="btn btn-green" href="product-edit.php"><i class="fa-solid fa-plus"></i> Add Product</a></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($rows as $p):?><tr><td><div style="display:flex;align-items:center;gap:10px"><img class="thumb" src="<?=h((str_starts_with((string)$p['image'],'http') || str_starts_with((string)$p['image'],'../')) ? $p['image'] : ('../'.ltrim((string)$p['image'],'/')))?>" onerror="this.src='../assets/images/cougar-logo-source.png'"><div><strong><?=h($p['name'])?></strong><div class="muted" style="font-size:12px"><?=h($p['brand'].' • '.$p['category'])?></div></div></div></td><td><?=h($p['sku'])?></td><td><?=h(money((float)$p['price']))?></td><td><span class="pill <?=(int)$p['stock_qty']<=3?'red':'green'?>"><?=(int)$p['stock_qty']?></span></td><td><span class="pill <?=$p['active']?'green':'red'?>"><?=$p['active']?'Active':'Hidden'?></span></td><td><a class="btn btn-light" href="product-edit.php?id=<?=$p['id']?>">Edit</a></td></tr><?php endforeach;?></tbody></table></div></div>
<?php admin_footer(); ?>
