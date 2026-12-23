<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
$base = 'https://cougar.moustafasalama.com';
$static = [
    ['/', date('Y-m-d'), 'daily', '1.0'],
    ['/products.html', date('Y-m-d'), 'daily', '0.9'],
    ['/about.html', date('Y-m-d'), 'monthly', '0.6'],
    ['/contact.html', date('Y-m-d'), 'monthly', '0.6'],
    ['/privacy.html', date('Y-m-d'), 'yearly', '0.3'],
];
$esc = fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($static as [$path,$lastmod,$freq,$priority]) {
    echo "  <url><loc>{$esc($base.$path)}</loc><lastmod>{$lastmod}</lastmod><changefreq>{$freq}</changefreq><priority>{$priority}</priority></url>\n";
}
try {
    $rows = db()->query('SELECT id, updated_at FROM products WHERE active = 1 ORDER BY id ASC')->fetchAll();
    foreach ($rows as $row) {
        $loc = $base . '/product.html?id=' . (int)$row['id'];
        $lastmod = !empty($row['updated_at']) ? date('Y-m-d', strtotime((string)$row['updated_at'])) : date('Y-m-d');
        echo "  <url><loc>{$esc($loc)}</loc><lastmod>{$lastmod}</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>\n";
    }
} catch (Throwable $e) {
    safe_log($e, 'sitemap');
}
echo '</urlset>';
