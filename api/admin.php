<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/registrations.php';
require_once __DIR__ . '/../lib/events-store.php';
require_once __DIR__ . '/../lib/feedback.php';
require_once __DIR__ . '/../lib/certificates.php';
require_once __DIR__ . '/../lib/mailer.php';
require_once __DIR__ . '/../lib/attendance.php';
require_once __DIR__ . '/../lib/test-submissions.php';
require_once __DIR__ . '/../lib/files.php';
require_once __DIR__ . '/../lib/ratelimit.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method tidak diizinkan.'], 405);
}

$config = require __DIR__ . '/../config.php';

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$input = [];

if ($action === '') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    $input = is_array($decoded) ? $decoded : [];
    $action = isset($input['action']) && is_string($input['action']) ? $input['action'] : '';
}

if ($action === 'login') {
    rate_limit('admin-login', 10, 300);

    $username = isset($input['username']) && is_string($input['username']) ? $input['username'] : '';
    $password = isset($input['password']) && is_string($input['password']) ? $input['password'] : '';

    if (!hash_equals((string) $config['admin_user'], $username)
        || !hash_equals((string) $config['admin_pass'], $password)) {
        json_response(['ok' => false, 'error' => 'Username atau password salah.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    json_response(['ok' => true, 'csrf_token' => $_SESSION['csrf_token'], 'message' => 'Login berhasil.']);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    json_response(['ok' => true, 'message' => 'Logout berhasil.']);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(['ok' => false, 'error' => 'Unauthorized'], 401);
}

// Aksi yang mengubah data wajib menyertakan token CSRF dari sesi admin.
$csrfProtectedActions = [
    'status', 'delete', 'clear',
    'event_create', 'event_update', 'event_delete', 'flyer_upload',
    'certificate_upload', 'certificate_save', 'certificate_delete',
    'attendance_delete', 'attendance_clear',
    'feedback_delete', 'feedback_clear',
    'invoice_send', 'invoice_resend',
];
if (in_array($action, $csrfProtectedActions, true)) {
    $csrfToken = '';
    if (isset($input['csrf_token']) && is_string($input['csrf_token'])) {
        $csrfToken = $input['csrf_token'];
    } elseif (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
        $csrfToken = $_POST['csrf_token'];
    } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $csrfToken = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
    }
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
        json_response(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman admin.'], 403);
    }
}

/* ---------- Invoice peserta ---------- */

if ($action === 'invoice_send' || $action === 'invoice_resend') {
    $csrf = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $csrf)) {
        json_response(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman admin.'], 403);
    }

    $id = isset($_POST['id']) && is_string($_POST['id']) ? trim($_POST['id']) : '';
    $record = $id !== '' ? find_by_id($id) : null;
    if (!$record) {
        json_response(['ok' => false, 'error' => 'Data pendaftar tidak ditemukan.'], 404);
    }

    $email = trim((string) ($record['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'error' => 'Email peserta tidak valid, tidak bisa mengirim invoice.'], 400);
    }

    $types = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];
    $relative = '';
    $filePath = '';
    $fileName = '';
    $mimeType = '';
    $isNewUpload = $action === 'invoice_send';

    if ($action === 'invoice_resend') {
        $relative = (string) ($record['invoice_file'] ?? '');
        $candidate = invoice_file_path($relative);
        if (!$candidate) {
            json_response(['ok' => false, 'error' => 'File invoice tidak ditemukan di server.'], 404);
        }
        $mimeType = invoice_detect_mime($candidate);
        if (!isset($types[$mimeType])) {
            json_response(['ok' => false, 'error' => 'Format invoice tidak didukung (PDF/JPG/PNG/WebP).'], 400);
        }
        $filePath = $candidate;
        $fileName = (string) ($record['invoice_name'] ?? basename($candidate));
    } else {
        if (!isset($_FILES['invoice'])) {
            $tooLarge = isset($_SERVER['CONTENT_LENGTH'])
                && (int) $_SERVER['CONTENT_LENGTH'] > (int) ini_get('post_max_size') * 1024 * 1024;
            json_response([
                'ok' => false,
                'error' => $tooLarge
                    ? 'Ukuran unggahan melebihi batas post_max_size PHP. Hubungi admin server.'
                    : 'Pilih file invoice terlebih dahulu.',
            ], 400);
        }
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Ukuran invoice melebihi batas upload_max_filesize PHP.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran invoice terlalu besar.',
            UPLOAD_ERR_PARTIAL => 'Upload invoice tidak lengkap. Coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Pilih file invoice terlebih dahulu.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary PHP tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file invoice ke server.',
            UPLOAD_ERR_EXTENSION => 'Upload diblokir oleh ekstensi PHP.',
        ];
        if ($_FILES['invoice']['error'] !== UPLOAD_ERR_OK) {
            $code = (int) $_FILES['invoice']['error'];
            json_response([
                'ok' => false,
                'error' => $errors[$code] ?? 'Gagal mengupload invoice (kode error ' . $code . ').',
            ], 400);
        }
        $file = $_FILES['invoice'];
        if ($file['size'] > 10 * 1024 * 1024) {
            json_response(['ok' => false, 'error' => 'Ukuran invoice maksimal 10 MB.'], 400);
        }
        $mimeType = invoice_detect_mime((string) $file['tmp_name']);
        if (!isset($types[$mimeType])) {
            json_response(['ok' => false, 'error' => 'Format invoice harus PDF, JPG, PNG, atau WebP.'], 400);
        }

        $dir = __DIR__ . '/../assets/invoices';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $safeId = preg_replace('/[^a-zA-Z0-9-]/', '', $id) ?: 'invoice';
        $filename = $safeId . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $types[$mimeType];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $filename)) {
            json_response(['ok' => false, 'error' => 'Gagal menyimpan file invoice.'], 500);
        }

        $relative = 'assets/invoices/' . $filename;
        $filePath = $dir . '/' . $filename;
        $fileName = (string) ($file['name'] ?? $filename);

        $stmt = db()->prepare('UPDATE registrations SET invoice_file = ?, invoice_name = ?, invoice_sent_at = NULL WHERE id = ?');
        $stmt->execute([$relative, $fileName, $id]);
    }

    $subjectInput = isset($_POST['subject']) && is_string($_POST['subject']) ? trim($_POST['subject']) : '';
    $note = isset($_POST['note']) && is_string($_POST['note']) ? trim($_POST['note']) : '';
    $subjectInput = function_exists('mb_substr') ? mb_substr($subjectInput, 0, 150) : substr($subjectInput, 0, 150);
    $note = function_exists('mb_substr') ? mb_substr($note, 0, 500) : substr($note, 0, 500);
    $eventTitle = '';
    $slug = (string) ($record['source'] ?? '');
    if ($slug !== '') {
        $event = get_event($slug) ?? get_stored_event($slug);
        $eventTitle = (string) ($event['title'] ?? '');
    }
    $subject = $subjectInput !== ''
        ? $subjectInput
        : 'Invoice Pendaftaran' . ($eventTitle !== '' ? ' - ' . $eventTitle : '');
    $body = invoice_email_body((string) $record['name'], $eventTitle, $note, $fileName);

    $result = send_invoice_email($email, (string) $record['name'], $subject, $body, $filePath, $fileName, $mimeType);
    $sentAt = $result['ok'] ? date('Y-m-d H:i:s') : null;
    if ($result['ok']) {
        $update = db()->prepare('UPDATE registrations SET invoice_sent_at = ? WHERE id = ?');
        $update->execute([$sentAt, $id]);
    }

    json_response([
        'ok' => true,
        'mail_ok' => $result['ok'],
        'url' => 'api/invoice-file?id=' . rawurlencode($id),
        'email' => $email,
        'sent_at' => $sentAt,
        'replaced' => $isNewUpload,
        'message' => $result['ok']
            ? 'Invoice berhasil diserahkan ke server email untuk dikirim ke ' . $email . '.'
            : 'Invoice tersimpan, tetapi email gagal dikirim: ' . $result['error'],
    ]);
}

if ($action === 'list') {
    $rows = array_map('to_frontend_row', list_registrations());
    json_response(['ok' => true, 'records' => $rows]);
}

if ($action === 'status') {
    $id = isset($input['id']) && is_string($input['id']) ? $input['id'] : '';
    $status = isset($input['status']) && is_string($input['status']) ? $input['status'] : '';

    if (!in_array($status, ['pending', 'lunas', 'terkonfirmasi'], true)) {
        json_response(['ok' => false, 'error' => 'Status tidak valid.'], 400);
    }

    $updated = update_status($id, $status);
    if (!$updated) {
        json_response(['ok' => false, 'error' => 'Pendaftar tidak ditemukan.'], 404);
    }

    json_response(['ok' => true, 'record' => to_frontend_row($updated)]);
}

if ($action === 'delete') {
    $id = isset($input['id']) && is_string($input['id']) ? $input['id'] : '';
    $record = $id !== '' ? find_by_id($id) : null;
    if ($id === '' || !delete_registration($id)) {
        json_response(['ok' => false, 'error' => 'Pendaftar tidak ditemukan.'], 404);
    }
    if ($record) {
        if (!empty($record['payment_proof'])) {
            delete_uploaded_file((string) $record['payment_proof'], 'assets/payment-proofs');
        }
        if (!empty($record['invoice_file'])) {
            delete_uploaded_file((string) $record['invoice_file'], 'assets/invoices');
        }
    }
    json_response(['ok' => true, 'message' => 'Pendaftar dihapus.']);
}

if ($action === 'clear') {
    $records = list_registrations();
    $deleted = clear_registrations();
    foreach ($records as $record) {
        if (!empty($record['payment_proof'])) {
            delete_uploaded_file((string) $record['payment_proof'], 'assets/payment-proofs');
        }
        if (!empty($record['invoice_file'])) {
            delete_uploaded_file((string) $record['invoice_file'], 'assets/invoices');
        }
    }
    json_response([
        'ok' => true,
        'deleted' => $deleted,
        'message' => $deleted . ' data pendaftar dihapus.',
    ]);
}

/* ---------- Event generator ---------- */

if ($action === 'flyer_upload') {
    if (!isset($_FILES['flyer']) || $_FILES['flyer']['error'] !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'error' => 'Gagal mengupload flyer.'], 400);
    }

    if ($_FILES['flyer']['size'] > 5 * 1024 * 1024) {
        json_response(['ok' => false, 'error' => 'Ukuran flyer maksimal 5 MB.'], 400);
    }
    $extension = image_upload_extension(
        (string) $_FILES['flyer']['tmp_name'],
        (string) $_FILES['flyer']['name']
    );
    if ($extension === null) {
        json_response(['ok' => false, 'error' => 'Format flyer harus JPG, PNG, atau WebP.'], 400);
    }

    $directory = __DIR__ . '/../assets/flyers';
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $filename = 'flyer-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $extension;
    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file((string) $_FILES['flyer']['tmp_name'], $destination)) {
        json_response(['ok' => false, 'error' => 'Gagal menyimpan file flyer.'], 500);
    }

    json_response(['ok' => true, 'url' => 'assets/flyers/' . $filename]);
}

if ($action === 'event_list') {
    json_response(['ok' => true, 'events' => get_stored_events()]);
}

if ($action === 'event_get') {
    $slug = isset($input['slug']) && is_string($input['slug']) ? $input['slug'] : '';
    $event = get_stored_event($slug);
    if (!$event) {
        json_response(['ok' => false, 'error' => 'Event tidak ditemukan.'], 404);
    }
    json_response(['ok' => true, 'event' => $event]);
}

if ($action === 'event_update') {
    $slug = isset($input['slug']) && is_string($input['slug']) ? $input['slug'] : '';
    $before = get_stored_event($slug);
    try {
        $updated = update_stored_event($slug, $input);
    } catch (Throwable $e) {
        error_log('Event update error: ' . $e->getMessage());
        json_response(['ok' => false, 'error' => 'Gagal menyimpan perubahan event.'], 500);
    }
    if (!$updated) {
        json_response(['ok' => false, 'error' => 'Event tidak ditemukan.'], 404);
    }

    // Hapus flyer lama bila diganti dengan file baru hasil upload.
    $oldFlyer = (string) ($before['flyer'] ?? '');
    $newFlyer = (string) ($updated['flyer'] ?? '');
    if ($oldFlyer !== '' && $oldFlyer !== $newFlyer) {
        delete_uploaded_file($oldFlyer, 'assets/flyers');
    }
    json_response([
        'ok' => true,
        'event' => $updated,
        'message' => 'Event berhasil diperbarui.',
    ]);
}

if ($action === 'event_create') {
    try {
        $event = create_stored_event($input);
    } catch (Throwable $e) {
        error_log('Event create error: ' . $e->getMessage());
        json_response(['ok' => false, 'error' => 'Gagal menyimpan event.'], 500);
    }
    json_response([
        'ok' => true,
        'event' => $event,
        'message' => 'Event berhasil dibuat dan akan tampil di halaman utama.',
    ]);
}

if ($action === 'event_delete') {
    $slug = isset($input['slug']) && is_string($input['slug']) ? $input['slug'] : '';
    $eventToDelete = get_stored_event($slug);
    if ($slug === '' || !$eventToDelete) {
        json_response(['ok' => false, 'error' => 'Event tidak ditemukan.'], 404);
    }
    try {
        $deleted = delete_stored_event($slug);
    } catch (Throwable $e) {
        error_log('Event delete error: ' . $e->getMessage());
        json_response(['ok' => false, 'error' => 'Gagal menghapus event.'], 500);
    }
    if (!$deleted) {
        json_response(['ok' => false, 'error' => 'Event tidak ditemukan.'], 404);
    }

    // Bersihkan flyer hasil upload milik event ini.
    delete_uploaded_file((string) ($eventToDelete['flyer'] ?? ''), 'assets/flyers');

    // Bersihkan template sertifikat event ini.
    $template = get_certificate_config($slug);
    if ($template) {
        delete_uploaded_file((string) ($template['image'] ?? ''), 'assets/certificates');
        delete_certificate_config($slug);
    }

    // Bersihkan pendaftar, saran, presensi & jawaban test event ini beserta filenya.
    try {
        ensure_schema();
        $stmt = db()->prepare('SELECT payment_proof, invoice_file FROM registrations WHERE source = ?');
        $stmt->execute([$slug]);
        foreach ($stmt->fetchAll() as $registration) {
            if (!empty($registration['payment_proof'])) {
                delete_uploaded_file((string) $registration['payment_proof'], 'assets/payment-proofs');
            }
            if (!empty($registration['invoice_file'])) {
                delete_uploaded_file((string) $registration['invoice_file'], 'assets/invoices');
            }
        }
        $stmt = db()->prepare('DELETE FROM registrations WHERE source = ?');
        $stmt->execute([$slug]);
        $stmt = db()->prepare('DELETE FROM feedback WHERE event_slug = ?');
        $stmt->execute([$slug]);
        $stmt = db()->prepare('DELETE FROM attendance WHERE event_slug = ?');
        $stmt->execute([$slug]);
        $stmt = db()->prepare('DELETE FROM test_submissions WHERE event_slug = ?');
        $stmt->execute([$slug]);
    } catch (Throwable $e) {
        error_log('Gagal menghapus data event: ' . $e->getMessage());
    }

    json_response(['ok' => true, 'message' => 'Event beserta asetnya dihapus.']);
}

/* ---------- Template sertifikat per event ---------- */

if ($action === 'certificate_upload') {
    $slug = isset($_POST['slug']) && is_string($_POST['slug']) ? trim($_POST['slug']) : '';
    if ($slug === '') {
        json_response(['ok' => false, 'error' => 'Pilih event terlebih dahulu.'], 400);
    }
    if (!isset($_FILES['certificate']) || $_FILES['certificate']['error'] !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'error' => 'Gagal mengupload template sertifikat.'], 400);
    }

    if ($_FILES['certificate']['size'] > 5 * 1024 * 1024) {
        json_response(['ok' => false, 'error' => 'Ukuran maksimal 5 MB.'], 400);
    }
    $extension = image_upload_extension(
        (string) $_FILES['certificate']['tmp_name'],
        (string) $_FILES['certificate']['name']
    );
    if ($extension === null) {
        json_response(['ok' => false, 'error' => 'Format harus JPG, PNG, atau WebP.'], 400);
    }

    $directory = __DIR__ . '/../assets/certificates';
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
    $filename = preg_replace('/[^a-z0-9-]+/', '-', $slug) . '-' . bin2hex(random_bytes(3)) . '.' . $extension;
    if (!move_uploaded_file((string) $_FILES['certificate']['tmp_name'], $directory . '/' . $filename)) {
        json_response(['ok' => false, 'error' => 'Gagal menyimpan file.'], 500);
    }

    $previous = get_certificate_config($slug);
    try {
        $config = save_certificate_config($slug, [
            'image' => 'assets/certificates/' . $filename,
            'name_box' => default_name_box(),
        ]);
    } catch (Throwable $e) {
        @unlink($directory . '/' . $filename);
        error_log('Certificate save error: ' . $e->getMessage());
        json_response(['ok' => false, 'error' => 'Gagal menyimpan template sertifikat.'], 500);
    }

    if ($previous && !empty($previous['image'])) {
        delete_uploaded_file((string) $previous['image'], 'assets/certificates');
    }

    json_response(['ok' => true, 'config' => $config, 'message' => 'Template sertifikat berhasil di-upload.']);
}

if ($action === 'certificate_save') {
    $slug = isset($input['slug']) && is_string($input['slug']) ? trim($input['slug']) : '';
    $config = get_certificate_config($slug);
    if (!$config) {
        json_response(['ok' => false, 'error' => 'Template belum di-upload.'], 404);
    }
    $nameBox = default_name_box();
    if (isset($input['name_box']) && is_array($input['name_box'])) {
        $box = $input['name_box'];
        $nameBox['x'] = max(0, min(100, (float) ($box['x'] ?? $nameBox['x'])));
        $nameBox['y'] = max(0, min(100, (float) ($box['y'] ?? $nameBox['y'])));
        $nameBox['size'] = max(12, min(120, (float) ($box['size'] ?? $nameBox['size'])));
        $nameBox['maxWidth'] = max(20, min(100, (float) ($box['maxWidth'] ?? $nameBox['maxWidth'])));
        $color = (string) ($box['color'] ?? $nameBox['color']);
        $nameBox['color'] = preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : $nameBox['color'];
        $align = (string) ($box['align'] ?? $nameBox['align']);
        $nameBox['align'] = in_array($align, ['left', 'center', 'right'], true) ? $align : 'center';
    }
    try {
        $updated = save_certificate_config($slug, array_merge($config, ['name_box' => $nameBox]));
    } catch (Throwable $e) {
        error_log('Certificate save error: ' . $e->getMessage());
        json_response(['ok' => false, 'error' => 'Gagal menyimpan posisi nama.'], 500);
    }
    json_response(['ok' => true, 'config' => $updated, 'message' => 'Posisi nama berhasil disimpan.']);
}

if ($action === 'certificate_list') {
    json_response(['ok' => true, 'configs' => all_certificate_configs()]);
}

if ($action === 'certificate_get') {
    $slug = isset($input['slug']) && is_string($input['slug']) ? $input['slug'] : '';
    json_response(['ok' => true, 'config' => get_certificate_config($slug)]);
}

if ($action === 'certificate_delete') {
    $slug = isset($input['slug']) && is_string($input['slug']) ? $input['slug'] : '';
    $config = get_certificate_config($slug);
    if (!$config) {
        json_response(['ok' => false, 'error' => 'Template tidak ditemukan.'], 404);
    }
    delete_uploaded_file((string) ($config['image'] ?? ''), 'assets/certificates');
    if (!delete_certificate_config($slug)) {
        json_response(['ok' => false, 'error' => 'Gagal menghapus template sertifikat.'], 500);
    }
    json_response(['ok' => true, 'message' => 'Template sertifikat dihapus.']);
}

/* ---------- Presensi ---------- */

if ($action === 'attendance_list') {
    $items = list_attendance();

    // Lampirkan jawaban test per peserta (dicocokkan lewat event + No WA).
    // URL utama = kiriman terbaru; bila lebih dari satu, admin bisa membuka riwayatnya.
    $links = [];
    foreach (list_test_submissions() as $submission) {
        $person = $submission['event_slug'] . '|' . $submission['whatsapp'];
        $testKey = (string) $submission['test_key'];
        if (!isset($links[$person][$testKey])) {
            $links[$person][$testKey] = [
                'id'         => $submission['id'],
                'url'        => 'test-result?id=' . rawurlencode((string) $submission['id']),
                'created_at' => $submission['created_at'],
                'count'      => 0,
            ];
        }
        $links[$person][$testKey]['count']++;
    }
    foreach ($links as $person => &$tests) {
        [$personEvent, $personWa] = explode('|', $person, 2);
        foreach ($tests as $testKey => &$item) {
            if ($item['count'] > 1) {
                $item['history_url'] = 'test-history?event_slug=' . rawurlencode($personEvent)
                    . '&whatsapp=' . rawurlencode($personWa)
                    . '&test=' . rawurlencode((string) $testKey);
            }
        }
        unset($item);
    }
    unset($tests);
    foreach ($items as &$item) {
        $item['tests'] = $links[$item['event_slug'] . '|' . $item['whatsapp']] ?? [];
    }
    unset($item);

    json_response(['ok' => true, 'items' => $items]);
}

if ($action === 'attendance_delete') {
    $id = isset($input['id']) && is_string($input['id']) ? $input['id'] : '';
    if ($id === '' || !delete_attendance($id)) {
        json_response(['ok' => false, 'error' => 'Data presensi tidak ditemukan.'], 404);
    }
    json_response(['ok' => true, 'message' => 'Data presensi dihapus.']);
}

if ($action === 'attendance_clear') {
    $deleted = clear_attendance();
    $deletedTests = clear_test_submissions();
    json_response([
        'ok'      => true,
        'deleted' => $deleted,
        'message' => $deleted . ' data presensi dan ' . $deletedTests . ' jawaban test dihapus.',
    ]);
}

/* ---------- Saran & masukan ---------- */

if ($action === 'feedback_list') {
    json_response(['ok' => true, 'items' => list_feedback()]);
}

if ($action === 'feedback_delete') {
    $id = isset($input['id']) && is_string($input['id']) ? $input['id'] : '';
    if ($id === '' || !delete_feedback($id)) {
        json_response(['ok' => false, 'error' => 'Saran tidak ditemukan.'], 404);
    }
    json_response(['ok' => true, 'message' => 'Saran dihapus.']);
}

if ($action === 'feedback_clear') {
    $deleted = clear_feedback();
    json_response(['ok' => true, 'deleted' => $deleted, 'message' => $deleted . ' saran dihapus.']);
}

json_response(['ok' => false, 'error' => 'Aksi tidak dikenali.'], 400);
