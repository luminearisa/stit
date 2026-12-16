<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/registrations.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Bukti pembayaran hanya boleh dibuka admin yang sudah login.
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    exit;
}

$id = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$record = $id !== '' ? find_by_id($id) : null;
$relative = $record ? (string) ($record['payment_proof'] ?? '') : '';

if ($relative === '' || strpos($relative, 'assets/payment-proofs/') !== 0 || str_contains($relative, '..')) {
    http_response_code(404);
    exit;
}

$path = realpath(__DIR__ . '/../' . $relative);
$dir = realpath(__DIR__ . '/../assets/payment-proofs');
if (!$path || !$dir || strpos($path, $dir) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit;
}

$mime = function_exists('mime_content_type') ? (string) mime_content_type($path) : '';
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
    $mime = 'application/octet-stream';
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
exit;
