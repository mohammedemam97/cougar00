<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/seo.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$product = null;
if ($id) {
    try {
        $stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND active = 1 LIMIT 1');
        $stmt->execute([$id]);
        $product = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        safe_log($e, 'product-seo');
    }
}
$template = @file_get_contents(__DIR__ . '/product.html');
if ($template === false) {
    http_response_code(500);
    exit('Product page unavailable.');
}

if ($product) {
    $meta = seo_product_meta($product);
    // Remove the template title, description and old social-preview tags; keep every visible element untouched.
    $template = preg_replace('~<title>.*?</title>~is', '', $template, 1) ?? $template;
    $template = preg_replace('~<meta[^>]+name=["\']description["\'][^>]*>~i', '', $template, 1) ?? $template;
    $template = preg_replace('~<!-- WhatsApp / Social link preview -->.*?(?=<link href="css/final-overrides\.css)~is', '', $template, 1) ?? $template;
    $template = preg_replace('~(<meta[^>]+name=["\']viewport["\'][^>]*>)~i', '$1' . "\n" . $meta, $template, 1) ?? $template;
    header('Cache-Control: private, no-cache, must-revalidate');
} else {
    http_response_code(404);
    $fallback = '<meta name="robots" content="noindex,follow"/><link rel="canonical" href="https://cougar.moustafasalama.com/products.html"/>';
    $template = preg_replace('~(<meta[^>]+name=["\']viewport["\'][^>]*>)~i', '$1' . "\n" . $fallback, $template, 1) ?? $template;
}
echo $template;
