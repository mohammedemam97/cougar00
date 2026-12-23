<?php
require_once __DIR__ . '/../inc/bootstrap.php';
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');


// COUGAR accessory imagery supplied for the storefront. Product data stays in the database;
// only the public-facing image path is normalized here so local and hosted views match.
function storefront_image_override(int $id, string $default): string {
    static $images = [
        39 => 'assets/images/accessories/cougar-earphones-lightning.jpg',
        40 => 'assets/images/accessories/cougar-earphones-35mm.jpg',
        41 => 'assets/images/accessories/cougar-powerbank-01.jpg',
        42 => 'assets/images/accessories/cougar-powerbank-ports-01.jpg',
        43 => 'assets/images/accessories/cougar-powerbank-packaging-01.jpg',
        44 => 'assets/images/accessories/cougar-powerbank-03.jpg',
        55 => 'assets/images/accessories/accessory-detail-07.jpg',
        56 => 'assets/images/accessories/cougar-powerbank-02.jpg',
        57 => 'assets/images/accessories/accessory-detail-06.jpg',
        58 => 'assets/images/accessories/accessory-detail-03.jpg',
        59 => 'assets/images/accessories/accessory-detail-04.jpg',
        60 => 'assets/images/accessories/accessory-detail-09.jpg',
        61 => 'assets/images/accessories/accessory-detail-05.jpg',
        62 => 'assets/images/accessories/accessory-detail-10.jpg',
        63 => 'assets/images/accessories/accessory-detail-11.jpg',
        64 => 'assets/images/accessories/accessory-detail-13.jpg',
    ];
    return $images[$id] ?? $default;
}

function product_to_frontend(array $p): array {
    $specs = json_decode($p['specs_json'] ?? '{}', true);
    if (!is_array($specs)) $specs = [];
    return [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'brand' => $p['brand'],
        'category' => $p['category'],
        'price' => (float)$p['price'],
        'originalPrice' => $p['original_price'] !== null ? (float)$p['original_price'] : null,
        'rating' => (float)$p['rating'],
        'reviews' => (int)$p['reviews'],
        'image' => storefront_image_override((int)$p['id'], $p['image'] ?: 'assets/images/cougar-logo-source.png'),
        'badge' => $p['badge'] ?: '',
        'featured' => (bool)$p['featured'],
        'inStock' => ((int)$p['stock_qty']) > 0,
        'stockQty' => (int)$p['stock_qty'],
        'sku' => $p['sku'] ?: '',
        'description' => $p['description'] ?: '',
        'specs' => $specs,
    ];
}

try {
    $rows = db()->query('SELECT * FROM products WHERE active = 1 ORDER BY id ASC')->fetchAll();
    $products = array_map('product_to_frontend', $rows);
    $categories = array_values(array_unique(array_filter(array_column($products, 'category'))));
    $brands = array_values(array_unique(array_filter(array_column($products, 'brand'))));
    sort($categories); sort($brands);
    $settings = [
        'currency' => setting('currency', 'AED'),
        'taxRate' => 0.0,
        'shippingFee' => (float)setting('shipping_fee', '29'),
        'freeShippingMin' => (float)setting('free_shipping_min', '500'),
        'storeName' => setting('store_name', 'COUGAR Electronics'),
    ];
    echo 'window.PRODUCTS = ' . json_encode($products, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . ";\n";
    echo 'window.CATEGORIES = ' . json_encode(array_merge(['All'], $categories), JSON_UNESCAPED_UNICODE) . ";\n";
    echo 'window.BRANDS = ' . json_encode(array_merge(['All'], $brands), JSON_UNESCAPED_UNICODE) . ";\n";
    echo 'window.STORE_SETTINGS = ' . json_encode($settings, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . ";\n";
} catch (Throwable $e) {
    // Database is the single source of truth. Never inject a stale static catalog.
    error_log('COUGAR catalog database error: ' . $e->getMessage());
    http_response_code(503);
    echo "window.PRODUCTS=[];\n";
    echo "window.CATEGORIES=['All'];\n";
    echo "window.BRANDS=['All'];\n";
    echo "window.STORE_SETTINGS={currency:'AED',taxRate:0,shippingFee:29,freeShippingMin:500,storeName:'COUGAR Electronics'};\n";
    echo "window.CATALOG_DB_ERROR=true;\n";
    echo "console.error('COUGAR catalog is temporarily unavailable.');\n";
}
