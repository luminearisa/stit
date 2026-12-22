<?php
declare(strict_types=1);

require_once __DIR__ . '/ui.php';

/** Domain kanonik situs. Bisa dioverride lewat config.php sebelum file ini dimuat. */
if (!defined('SEO_BASE_URL')) {
    define('SEO_BASE_URL', 'https://alwafi.ac.id');
}

/**
 * Subfolder tempat aplikasi dipasang (config.php `base_path`), mis. `/event`.
 * Dipakai agar canonical, Open Graph, dan sitemap menunjuk URL yang benar.
 */
if (!defined('SEO_BASE_PATH')) {
    $seoBasePath = '';
    $seoConfigFile = __DIR__ . '/../config.php';
    if (is_file($seoConfigFile)) {
        $seoConfig = require $seoConfigFile;
        if (is_array($seoConfig) && isset($seoConfig['base_path']) && is_string($seoConfig['base_path'])) {
            $seoBasePath = $seoConfig['base_path'];
        }
    }
    define('SEO_BASE_PATH', trim(str_replace('\\', '/', $seoBasePath), '/'));
}

/** Ubah path menjadi URL absolut di domain kanonik. */
function seo_url(string $path = ''): string
{
    $path = trim($path, '/');
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $base = rtrim(SEO_BASE_URL, '/');
    if (SEO_BASE_PATH !== '') {
        $base .= '/' . SEO_BASE_PATH;
    }
    return $base . '/' . $path;
}

/** Cetak tag SEO standar: canonical, robots, Open Graph, Twitter Card. */
function seo_meta(array $args = []): void
{
    $title = (string) ($args['title'] ?? 'STIT Al Wafi Bogor');
    $description = (string) ($args['description'] ?? '');
    $url = seo_url((string) ($args['path'] ?? ''));
    $image = (string) ($args['image'] ?? 'assets/stit-icon.png');
    $image = seo_url($image);
    $type = (string) ($args['type'] ?? 'website');
    $robots = (string) ($args['robots'] ?? 'index, follow');
    $siteName = (string) ($args['site_name'] ?? 'STIT Al Wafi Bogor');

    echo '  <link rel="canonical" href="' . e($url) . '">' . "\n";
    echo '  <meta name="robots" content="' . e($robots) . '">' . "\n";
    echo '  <meta property="og:site_name" content="' . e($siteName) . '">' . "\n";
    echo '  <meta property="og:locale" content="id_ID">' . "\n";
    echo '  <meta property="og:type" content="' . e($type) . '">' . "\n";
    echo '  <meta property="og:title" content="' . e($title) . '">' . "\n";
    echo '  <meta property="og:description" content="' . e($description) . '">' . "\n";
    echo '  <meta property="og:url" content="' . e($url) . '">' . "\n";
    echo '  <meta property="og:image" content="' . e($image) . '">' . "\n";
    echo '  <meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '  <meta name="twitter:title" content="' . e($title) . '">' . "\n";
    echo '  <meta name="twitter:description" content="' . e($description) . '">' . "\n";
    echo '  <meta name="twitter:image" content="' . e($image) . '">' . "\n";
}

/** Cetak data terstruktur JSON-LD. */
function seo_json_ld(array $data): void
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    echo '  <script type="application/ld+json">' . $json . '</script>' . "\n";
}

/** Skema WebSite + Organization untuk semua halaman publik. */
function seo_site_schema(): array
{
    return [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => seo_url('#website'),
                'url' => seo_url(),
                'name' => 'STIT Al Wafi Bogor — Event & Pelatihan',
                'inLanguage' => 'id',
            ],
            [
                '@type' => 'Organization',
                '@id' => seo_url('#organization'),
                'name' => 'STIT Al Wafi Bogor',
                'url' => seo_url(),
            ],
        ],
    ];
}

/** Skema Event untuk halaman detail event. */
function seo_event_schema(array $event): array
{
    $online = stripos((string) ($event['platform'] ?? ''), 'online') !== false;
    $location = $online
        ? ['@type' => 'VirtualLocation', 'url' => (string) ($event['location'] ?? '')]
        : [
            '@type' => 'Place',
            'name' => (string) ($event['location'] ?? ''),
            'address' => [
                '@type' => 'PostalAddress',
                'name' => (string) ($event['location'] ?? ''),
                'addressCountry' => 'ID',
            ],
        ];

    $offers = [];
    foreach (($event['price_tiers'] ?? []) as $tier) {
        $price = $tier['price'] ?? null;
        if ($price === null || $price === '') {
            continue;
        }
        $offers[] = [
            '@type' => 'Offer',
            'name' => (string) ($tier['label'] ?? 'Tiket'),
            'price' => (int) $price,
            'priceCurrency' => 'IDR',
            'availability' => 'https://schema.org/InStock',
            'url' => seo_url('event?slug=' . rawurlencode((string) ($event['slug'] ?? ''))),
        ];
    }

    $performers = [];
    foreach (($event['speakers'] ?? []) as $speaker) {
        if (!empty($speaker['name'])) {
            $performers[] = ['@type' => 'Person', 'name' => (string) $speaker['name']];
        }
    }

    return [
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => (string) ($event['full_title'] ?? $event['title'] ?? ''),
        'description' => (string) ($event['description'] ?? ''),
        'startDate' => (string) ($event['start_at'] ?? ''),
        'endDate' => (string) ($event['end_at'] ?? ''),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => $online
            ? 'https://schema.org/OnlineEventAttendanceMode'
            : 'https://schema.org/OfflineEventAttendanceMode',
        'image' => seo_url((string) ($event['flyer_image'] ?? 'assets/flyer.jpeg')),
        'url' => seo_url('event?slug=' . rawurlencode((string) ($event['slug'] ?? ''))),
        'location' => $location,
        'organizer' => ['@type' => 'Organization', 'name' => (string) ($event['organizer'] ?? 'STIT Al Wafi Bogor')],
        'offers' => $offers ?: null,
        'performer' => $performers ?: null,
    ];
}

/** Skema daftar event di halaman index. */
function seo_event_list_schema(array $events): array
{
    $items = [];
    foreach ($events as $index => $event) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'url' => seo_url('event?slug=' . rawurlencode((string) ($event['slug'] ?? ''))),
            'name' => (string) ($event['title'] ?? ''),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'itemListElement' => $items,
    ];
}
