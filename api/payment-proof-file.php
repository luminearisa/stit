<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/registrations.php';
require_once __DIR__ . '/../lib/files.php';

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

$path = uploaded_file_path($relative, 'assets/payment-proofs');
if ($path === null) {
    http_response_code(404);
    exit;
}

$mime = uploaded_file_mime($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
    $mime = 'application/octet-stream';
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
exit;
