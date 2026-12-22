<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/registrations.php';
require_once __DIR__ . '/../lib/ratelimit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method tidak diizinkan.'], 405);
}

rate_limit('register', 30, 60);

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    json_response(['ok' => false, 'error' => 'Data pendaftaran tidak valid.'], 400);
}

$validated = validate_registration($input);
if (!$validated['ok']) {
    json_response(['ok' => false, 'error' => $validated['error']], 400);
}

$eventSlug = isset($input['event_slug']) && is_string($input['event_slug']) ? trim($input['event_slug']) : '';
$event = $eventSlug !== '' ? get_event($eventSlug) : null;
if (!$event) {
    json_response(['ok' => false, 'error' => 'Event tidak ditemukan.'], 400);
}

try {
    $record = save_registration($validated['value'], (string) $event['slug']);
    json_response([
        'ok'      => true,
        'id'      => $record['id'],
        'message' => 'Pendaftaran berhasil disimpan.',
    ]);
} catch (Throwable $e) {
    error_log('Registration error: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Terjadi kesalahan saat memproses pendaftaran.'], 500);
}
