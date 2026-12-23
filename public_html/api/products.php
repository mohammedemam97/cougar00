<?php
require_once __DIR__ . '/../inc/bootstrap.php';
try {
    $rows = db()->query('SELECT id,name,brand,category,sku,price,original_price,stock_qty,rating,reviews,image,badge,featured,description,specs_json FROM products WHERE active=1 ORDER BY id')->fetchAll();
    $products = [];
    foreach ($rows as $p) {
        $products[] = [
            'id'=>(int)$p['id'],'name'=>$p['name'],'brand'=>$p['brand'],'category'=>$p['category'],'sku'=>$p['sku'],
            'price'=>(float)$p['price'],'originalPrice'=>$p['original_price']!==null?(float)$p['original_price']:null,
            'stockQty'=>(int)$p['stock_qty'],'inStock'=>(int)$p['stock_qty']>0,'rating'=>(float)$p['rating'],'reviews'=>(int)$p['reviews'],
            'image'=>$p['image'],'badge'=>$p['badge'],'featured'=>(bool)$p['featured'],'description'=>$p['description'],
            'specs'=>json_decode($p['specs_json']??'{}',true) ?: []
        ];
    }
    json_response(['ok'=>true,'products'=>$products]);
} catch (Throwable $e) { json_response(['ok'=>false,'error'=>$e->getMessage()],500); }
