<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/registrations.php';
require_once __DIR__ . '/../lib/mailer.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    exit;
}

$id = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$record = $id !== '' ? find_by_id($id) : null;
$path = $record ? invoice_file_path((string) ($record['invoice_file'] ?? '')) : null;
if (!$path) {
    http_response_code(404);
    exit;
}

$name = (string) ($record['invoice_name'] ?? basename($path));
$safeName = str_replace(['"', "\r", "\n"], '', $name) ?: 'invoice.pdf';
$mime = invoice_detect_mime($path) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $safeName . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
exit;
