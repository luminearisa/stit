<?php
declare(strict_types=1);

/**
 * Path dasar aplikasi di server, mis. '/organizer' bila di-upload ke
 * https://domain.com/organizer/. Diatur lewat 'base_path' pada config.php.
 * Kosong bila aplikasi berada di root domain.
 */
function app_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $configFile = dirname(__DIR__) . '/config.php';
    $config = is_file($configFile) ? require $configFile : [];
    $path = is_array($config) && is_string($config['base_path'] ?? null)
        ? trim((string) $config['base_path'])
        : '';

    $path = '/' . trim($path, '/');
    $base = $path === '/' ? '' : $path;

    return $base;
}

/**
 * URL (absolute path) untuk halaman/aset di dalam aplikasi.
 * URL eksternal (http/https) dikembalikan apa adanya.
 */
function app_url(string $path = ''): string
{
    if (preg_match('#^(https?:)?//#i', $path)) {
        return $path;
    }

    $path = ltrim($path, '/');
    return app_base() . ($path === '' ? '/' : '/' . $path);
}
