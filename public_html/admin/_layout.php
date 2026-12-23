<?php
require_once __DIR__ . '/../inc/auth.php';
function admin_header(string $title, string $active=''): void { $u=admin_user(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title)?> — COUGAR Admin</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&family=Oswald:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><link rel="stylesheet" href="style.css"><link rel="icon" type="image/png" href="../assets/images/favicon.png"><link rel="apple-touch-icon" href="../assets/images/favicon.png"></head><body><div class="shell"><aside class="side"><a class="brand" href="index.php"><span class="brand-badge brand-logo-image"><img src="../assets/images/cougar-logo-source.png" alt="COUGAR logo"></span><span>COUGAR Admin</span></a><nav class="nav">
<?php if(is_full_admin()): ?>
<a class="<?=$active==='dashboard'?'active':''?>" href="index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
<a class="<?=$active==='orders'?'active':''?>" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Orders</a>
<?php endif; ?>
<a class="<?=$active==='products'?'active':''?>" href="products.php"><i class="fa-solid fa-laptop"></i> Products</a>
<?php if(is_full_admin()): ?>
<a class="<?=$active==='settings'?'active':''?>" href="settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
<?php endif; ?>
<a href="../index.html" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Store</a>
</nav><div class="side-bottom"><div style="padding:10px 12px;color:#94a3b8;font-size:12px">Signed in as<br><strong style="color:#fff"><?=h($u['email']??'')?></strong><br><span><?=h(($u['role']??'admin')==='product_editor'?'Product Editor':'Administrator')?></span></div><form method="post" action="logout.php" style="margin:0"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><button class="btn btn-light" style="width:100%;justify-content:center" type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></form></div></aside><main class="main"><div class="top"><div><h1><?=h($title)?></h1><div class="muted">COUGAR Electronics management</div></div><div class="actions"><a class="btn btn-light" href="../index.html" target="_blank"><i class="fa-solid fa-store"></i> Store</a></div></div>
<?php }
function admin_footer(): void { echo '</main></div></body></html>'; }
