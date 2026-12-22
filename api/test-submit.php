<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/test-submissions.php';
require_once __DIR__ . '/../lib/test-forms.php';
require_once __DIR__ . '/../lib/attendance.php';
require_once __DIR__ . '/../lib/ratelimit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method tidak diizinkan.'], 405);
}

rate_limit('test-submit', 120, 60);

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$eventSlug = isset($input['event_slug']) && is_string($input['event_slug']) ? trim($input['event_slug']) : '';
$testKey = isset($input['test_key']) && is_string($input['test_key']) ? trim($input['test_key']) : '';

$event = $eventSlug !== '' ? get_event($eventSlug) : null;
if (!$event) {
    json_response(['ok' => false, 'error' => 'Event tidak ditemukan.'], 400);
}

$override = is_array($event['tests'][$testKey] ?? null) ? $event['tests'][$testKey] : [];
$config = test_form_config($testKey, $override);
if (!$config) {
    json_response(['ok' => false, 'error' => 'Form test tidak tersedia.'], 404);
}

$presensiConfig = presensi_config(is_array($event['presensi'] ?? null) ? $event['presensi'] : []);
$menuItem = $presensiConfig['items'][$testKey] ?? null;
if (!$menuItem || empty($menuItem['enabled'])) {
    json_response(['ok' => false, 'error' => 'Form test ini tidak aktif untuk event.'], 403);
}

$name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
$whatsapp = isset($input['whatsapp']) && is_string($input['whatsapp']) ? trim($input['whatsapp']) : '';
if (mb_strlen($name) < 2) {
    json_response(['ok' => false, 'error' => 'Nama wajib diisi.'], 400);
}
if (mb_strlen($name) > 200) {
    json_response(['ok' => false, 'error' => 'Nama terlalu panjang.'], 400);
}
$wa = normalize_whatsapp($whatsapp);
if (strlen($wa) < 8) {
    json_response(['ok' => false, 'error' => 'Nomor WhatsApp tidak valid.'], 400);
}
if (strlen($wa) > 30) {
    json_response(['ok' => false, 'error' => 'Nomor WhatsApp terlalu panjang.'], 400);
}

// Test terhubung ke data Absen agar jawaban bisa dicocokkan admin.
$eventSlug = (string) $event['slug'];
$attendance = find_attendance_by_whatsapp($eventSlug, $wa);
if (!$attendance) {
    json_response([
        'ok' => false,
        'error' => 'No WA belum terdaftar pada Absen event ini. Silakan isi menu Absen terlebih dahulu.',
    ], 400);
}

$answersInput = is_array($input['answers'] ?? null) ? $input['answers'] : [];
$answers = [];
foreach ($config['questions'] as $question) {
    $questionId = (string) ($question['id'] ?? '');
    if ($questionId === '') {
        continue;
    }

    $type = (string) ($question['type'] ?? 'radio');
    $required = $question['required'] ?? true;
    $raw = $answersInput[$questionId] ?? null;

    if ($type === 'checkbox') {
        $selected = is_array($raw)
            ? array_values(array_intersect(array_keys($question['options'] ?? []), $raw))
            : [];
        if ($required && !$selected) {
            json_response(['ok' => false, 'error' => 'Pilih minimal satu opsi pada pertanyaan pilihan ganda.'], 400);
        }
        $answers[$questionId] = $selected;
        continue;
    }

    if ($type === 'textarea' || $type === 'text') {
        $value = is_string($raw) ? trim($raw) : '';
        if ($required && $value === '') {
            json_response(['ok' => false, 'error' => 'Isian wajib diisi: ' . mb_substr((string) $question['text'], 0, 80)], 400);
        }
        if ($value !== '') {
            $answers[$questionId] = mb_substr($value, 0, (int) ($question['max'] ?? 2000));
        }
        continue;
    }

    $answer = is_string($raw) ? $raw : '';
    if ($answer === '') {
        if ($required) {
            json_response(['ok' => false, 'error' => 'Semua pertanyaan wajib dijawab.'], 400);
        }
        continue;
    }
    if (!isset($question['options'][$answer])) {
        json_response(['ok' => false, 'error' => 'Jawaban tidak valid.'], 400);
    }
    $answers[$questionId] = $answer;
}

try {
    $record = save_test_submission($eventSlug, $testKey, $name, $wa, $answers);
    json_response([
        'ok'      => true,
        'id'      => $record['id'] ?? '',
        'message' => 'Jawaban berhasil dikirim. Terima kasih!',
    ]);
} catch (Throwable $e) {
    error_log('Test submission error: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Terjadi kesalahan saat menyimpan jawaban.'], 500);
}
