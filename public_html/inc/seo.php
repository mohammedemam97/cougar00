<?php
declare(strict_types=1);

function seo_text(string $value, int $max = 160): string {
    $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
    if ($value === '') return '';
    if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') > $max) {
        return rtrim(mb_substr($value, 0, $max - 1, 'UTF-8')) . '…';
    }
    if (!function_exists('mb_strlen') && strlen($value) > $max) {
        return rtrim(substr($value, 0, $max - 3)) . '...';
    }
    return $value;
}

function seo_abs_url(?string $path): string {
    $base = 'https://cougar.moustafasalama.com/';
    $path = trim((string)$path);
    if ($path === '') return $base . 'assets/images/cougar-social-hero-v33.png';
    if (preg_match('~^https?://~i', $path)) return $path;
    return $base . ltrim($path, '/');
}

function seo_product_meta(array $p): string {
    $id = (int)($p['id'] ?? 0);
    $name = seo_text((string)($p['name'] ?? 'Product'), 90);
    $brand = seo_text((string)($p['brand'] ?? ''), 50);
    $description = seo_text((string)($p['description'] ?? ''), 155);
    if ($description === '') {
        $description = seo_text('Shop ' . $name . ($brand !== '' ? ' by ' . $brand : '') . ' from COUGAR Electronics UAE. View price, specifications, availability and product details.', 155);
    }
    $canonical = 'https://cougar.moustafasalama.com/product.html?id=' . $id;
    $image = seo_abs_url((string)($p['image'] ?? ''));
    $price = number_format((float)($p['price'] ?? 0), 2, '.', '');
    $stock = (int)($p['stock_qty'] ?? 0);
    $sku = trim((string)($p['sku'] ?? ''));
    $title = seo_text($name . ' | COUGAR Electronics UAE', 62);
    $availability = $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        '@id' => $canonical . '#product',
        'name' => $name,
        'image' => [$image],
        'description' => $description,
        'url' => $canonical,
        'brand' => ['@type' => 'Brand', 'name' => $brand !== '' ? $brand : 'COUGAR'],
        'offers' => [
            '@type' => 'Offer',
            'url' => $canonical,
            'priceCurrency' => 'AED',
            'price' => $price,
            'availability' => $availability,
            'itemCondition' => 'https://schema.org/NewCondition'
        ]
    ];
    if ($sku !== '') $schema['sku'] = $sku;
    $e = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return "<title>".$e($title)."</title>\n"
        . '<meta name="description" content="'.$e($description).'"/>' . "\n"
        . '<link rel="canonical" href="'.$e($canonical).'"/>' . "\n"
        . '<meta property="og:type" content="product"/>' . "\n"
        . '<meta property="og:site_name" content="COUGAR Electronics"/>' . "\n"
        . '<meta property="og:url" content="'.$e($canonical).'"/>' . "\n"
        . '<meta property="og:title" content="'.$e($title).'"/>' . "\n"
        . '<meta property="og:description" content="'.$e($description).'"/>' . "\n"
        . '<meta property="og:image" content="'.$e($image).'"/>' . "\n"
        . '<meta property="og:image:secure_url" content="'.$e($image).'"/>' . "\n"
        . '<meta property="og:image:alt" content="'.$e($name).'"/>' . "\n"
        . '<meta name="twitter:card" content="summary_large_image"/>' . "\n"
        . '<meta name="twitter:title" content="'.$e($title).'"/>' . "\n"
        . '<meta name="twitter:description" content="'.$e($description).'"/>' . "\n"
        . '<meta name="twitter:image" content="'.$e($image).'"/>' . "\n"
        . '<script type="application/ld+json">'
        . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . '</script>';
}
