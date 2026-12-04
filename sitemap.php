<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/data.php';
require_once __DIR__ . '/lib/seo.php';

header('Content-Type: application/xml; charset=UTF-8');

$xmlEscape = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

$entries = [
    ['path' => '', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['path' => 'sertifikat', 'priority' => '0.6', 'changefreq' => 'monthly'],
];
foreach ($events as $event) {
    $entries[] = [
        'path' => 'event?slug=' . rawurlencode((string) ($event['slug'] ?? '')),
        'priority' => '0.8',
        'changefreq' => 'weekly',
        'lastmod' => (string) ($event['created_at'] ?? ''),
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($entries as $entry) {
    echo "  <url>\n";
    echo '    <loc>' . $xmlEscape(seo_url($entry['path'])) . "</loc>\n";
    if (!empty($entry['lastmod'])) {
        $timestamp = strtotime($entry['lastmod']);
        if ($timestamp !== false) {
            echo '    <lastmod>' . date('Y-m-d\TH:i:sP', $timestamp) . "</lastmod>\n";
        }
    }
    echo '    <changefreq>' . $entry['changefreq'] . "</changefreq>\n";
    echo '    <priority>' . $entry['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";
