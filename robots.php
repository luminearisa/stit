<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/seo.php';

header('Content-Type: text/plain; charset=UTF-8');

// robots.txt selalu dibaca dari root domain, jadi path Disallow harus
// menyertakan subfolder aplikasi bila ada (mis. /event).
$base = SEO_BASE_PATH !== '' ? '/' . SEO_BASE_PATH : '';
$lines = [
    'User-agent: *',
    'Allow: /',
];
foreach ([
    '/admin',
    '/api/',
    '/config.php',
    '/db.php',
    '/lib/',
    '/data/',
    '/data.db',
    '/assets/payment-proofs/',
    '/assets/invoices/',
] as $path) {
    $lines[] = 'Disallow: ' . $base . $path;
}
$lines[] = '';
$lines[] = 'Sitemap: ' . seo_url('sitemap.xml');

echo implode("\n", $lines) . "\n";
