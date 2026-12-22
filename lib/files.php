<?php
declare(strict_types=1);

/**
 * Helper keamanan file upload: validasi path relatif dan deteksi MIME dari isi file.
 */

/** Path absolut file upload hanya bila benar-benar berada di subfolder yang diizinkan. */
function uploaded_file_path(string $relative, string $subdir): ?string
{
    $relative = ltrim(str_replace('\\', '/', trim($relative)), '/');
    $subdir = trim(str_replace('\\', '/', $subdir), '/');
    if ($relative === '' || $subdir === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
        return null;
    }
    if (!str_starts_with($relative, $subdir . '/')) {
        return null;
    }

    $base = realpath(__DIR__ . '/../' . $subdir);
    $path = realpath(__DIR__ . '/../' . $relative);
    if (!$base || !$path || !is_file($path) || dirname($path) !== $base) {
        return null;
    }
    return $path;
}

/** Hapus file upload dengan aman; mengembalikan true bila file terhapus. */
function delete_uploaded_file(string $relative, string $subdir): bool
{
    $path = uploaded_file_path($relative, $subdir);
    return $path !== null && @unlink($path);
}

/** Deteksi MIME dari isi file (bukan dari header klien). */
function uploaded_file_mime(string $tmpPath): string
{
    if (!is_file($tmpPath)) {
        return '';
    }

    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = @finfo_file($finfo, $tmpPath);
            @finfo_close($finfo);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
    }

    if (function_exists('mime_content_type')) {
        $mime = @mime_content_type($tmpPath);
        if (is_string($mime) && $mime !== '') {
            return $mime;
        }
    }

    // Fallback terakhir untuk gambar: baca header file, bukan header klien.
    if (function_exists('getimagesize')) {
        $info = @getimagesize($tmpPath);
        if (is_array($info) && isset($info['mime']) && is_string($info['mime'])) {
            return $info['mime'];
        }
    }

    return '';
}

/**
 * Validasi upload gambar (JPG/PNG/WebP) berdasarkan ekstensi nama file + MIME isi file.
 * Mengembalikan ekstensi aman (jpg/png/webp) atau null bila tidak valid.
 */
function image_upload_extension(string $tmpPath, string $originalName): ?string
{
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $compatible = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];
    if (!isset($compatible[$extension])) {
        return null;
    }

    $mime = uploaded_file_mime($tmpPath);
    if ($mime !== $compatible[$extension]) {
        return null;
    }

    return $mime === 'image/jpeg' ? 'jpg' : ($mime === 'image/png' ? 'png' : 'webp');
}
