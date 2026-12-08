<?php
declare(strict_types=1);

/**
 * Pengirim email invoice untuk panel admin.
 *
 * Mendukung dua mode (dikonfigurasi lewat key 'mail' di config.php):
 *  - 'mail'  : memakai fungsi mail() bawaan PHP (default, cocok di shared hosting)
 *  - 'smtp'  : koneksi SMTP langsung, opsional STARTTLS/SSL dan AUTH
 *
 * Tidak bergantung pada Composer/PHPMailer agar tetap bisa dipakai di hosting
 * yang hanya menyediakan PHP + cPanel.
 */

function mailer_config(): array
{
    $config = require __DIR__ . '/../config.php';
    $mail = isset($config['mail']) && is_array($config['mail']) ? $config['mail'] : [];

    return array_merge([
        'driver'          => 'mail',
        'from'            => 'no-reply@localhost',
        'from_name'       => 'Panitia STIT Al Wafi',
        'reply_to'        => '',
        'smtp_host'       => '',
        'smtp_port'       => 587,
        'smtp_user'       => '',
        'smtp_pass'       => '',
        'smtp_encryption' => 'tls', // none | tls | ssl
        'smtp_timeout'    => 15,
    ], $mail);
}

/** Buang CRLF agar tidak bisa disisipkan header tambahan (header injection). */
function mailer_clean_header(string $value): string
{
    return trim((string) preg_replace('/[\r\n]+/', ' ', $value));
}

function mailer_address(string $email, string $name = ''): string
{
    $email = mailer_clean_header($email);
    $name = mailer_clean_header($name);
    if ($name === '') {
        return $email;
    }
    return '=?UTF-8?B?' . base64_encode($name) . '?= <' . $email . '>';
}

function mailer_encoded_subject(string $subject): string
{
    return '=?UTF-8?B?' . base64_encode(mailer_clean_header($subject)) . '?=';
}

/**
 * Susun pesan multipart/mixed: teks + lampiran invoice (base64).
 *
 * @return array{headers: array<int,string>, body: string, subject: string}
 */
function mailer_build_message(
    array $cfg,
    string $to,
    string $toName,
    string $subject,
    string $body,
    string $attachmentPath,
    string $attachmentName,
    string $attachmentMime
): array {
    $boundary = '----=_Invoice_' . bin2hex(random_bytes(12));
    $safeName = str_replace(['"', '\\'], '', mailer_clean_header($attachmentName)) ?: 'invoice.pdf';
    $raw = @file_get_contents($attachmentPath);
    if ($raw === false) {
        return ['error' => 'File invoice tidak bisa dibaca.'];
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        'From: ' . mailer_address((string) $cfg['from'], (string) $cfg['from_name']),
        'To: ' . mailer_address($to, $toName),
    ];
    if (!empty($cfg['reply_to'])) {
        $headers[] = 'Reply-To: ' . mailer_clean_header((string) $cfg['reply_to']);
    }

    $message = '--' . $boundary . "\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($body), 76, "\r\n") . "\r\n"
        . '--' . $boundary . "\r\n"
        . 'Content-Type: ' . $attachmentMime . '; name="' . $safeName . '"' . "\r\n"
        . "Content-Transfer-Encoding: base64\r\n"
        . 'Content-Disposition: attachment; filename="' . $safeName . '"'
        . "; filename*=UTF-8''" . rawurlencode($safeName) . "\r\n\r\n"
        . chunk_split(base64_encode($raw), 76, "\r\n") . "\r\n"
        . '--' . $boundary . "--\r\n";

    return [
        'headers' => $headers,
        'body' => $message,
        'subject' => mailer_encoded_subject($subject),
    ];
}

/** Deteksi MIME invoice dari magic bytes, bukan dari nama/extensi file. */
function invoice_detect_mime(string $path): string
{
    $handle = @fopen($path, 'rb');
    if (!$handle) {
        return '';
    }
    $head = (string) fread($handle, 12);
    fclose($handle);

    if (str_starts_with($head, '%PDF-')) return 'application/pdf';
    if (substr($head, 0, 3) === "\xFF\xD8\xFF") return 'image/jpeg';
    if (substr($head, 0, 4) === "\x89PNG") return 'image/png';
    if (substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') return 'image/webp';
    return '';
}

/**
 * Pastikan path relatif invoice benar-benar berada di folder assets/invoices.
 * Mengembalikan path absolut, atau null bila tidak valid.
 */
function invoice_file_path(string $relative): ?string
{
    if ($relative === '' || strpos($relative, 'assets/invoices/') !== 0 || str_contains($relative, '..')) {
        return null;
    }
    $dir = realpath(__DIR__ . '/../assets/invoices');
    $path = realpath(__DIR__ . '/../' . $relative);
    if (!$dir || !$path || dirname($path) !== $dir || !is_file($path)) {
        return null;
    }
    return $path;
}

/** Kirim invoice. Mengembalikan ['ok' => bool, 'error' => string]. */
function send_invoice_email(
    string $to,
    string $toName,
    string $subject,
    string $body,
    string $attachmentPath,
    string $attachmentName,
    string $attachmentMime
): array {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Alamat email peserta tidak valid.'];
    }
    if (!is_file($attachmentPath)) {
        return ['ok' => false, 'error' => 'File invoice tidak ditemukan.'];
    }

    $cfg = mailer_config();
    $mail = mailer_build_message(
        $cfg, $to, $toName, $subject, $body,
        $attachmentPath, $attachmentName, $attachmentMime
    );
    if (isset($mail['error'])) {
        return ['ok' => false, 'error' => $mail['error']];
    }

    $from = trim((string) $cfg['from']);
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)
        || str_ends_with(strtolower($from), '@localhost')
        || preg_match('/@example\.(com|org|net)$/i', $from)) {
        return ['ok' => false, 'error' => 'Konfigurasi mail.from belum valid. Isi email panitia yang sebenarnya di config.php.'];
    }

    $driver = strtolower((string) $cfg['driver']);
    if ($driver === 'smtp') {
        $host = trim((string) $cfg['smtp_host']);
        if ($host === '' || preg_match('/example\.(com|org|net)$/i', $host)) {
            return ['ok' => false, 'error' => 'SMTP host belum dikonfigurasi. Isi smtp_host di config.php.'];
        }
        return mailer_send_smtp($cfg, $to, $mail);
    }

    if (!function_exists('mail')) {
        return ['ok' => false, 'error' => 'Fungsi mail() tidak tersedia. Gunakan mode SMTP.'];
    }

    // mail() mengisi header Subject dan To sendiri; jangan duplikat.
    $headers = array_values(array_filter(
        $mail['headers'],
        static fn(string $h): bool => stripos($h, 'To:') !== 0
    ));
    $params = filter_var($cfg['from'], FILTER_VALIDATE_EMAIL)
        ? '-f' . $cfg['from']
        : '';

    $sent = @mail($to, $mail['subject'], $mail['body'], implode("\r\n", $headers), $params);
    return $sent
        ? ['ok' => true]
        : ['ok' => false, 'error' => 'mail() gagal mengirim. Periksa konfigurasi email server atau beralih ke SMTP.'];
}

/* ------------------------------------------------------------------ */
/* SMTP client sederhana                                               */
/* ------------------------------------------------------------------ */

function mailer_smtp_read($socket): string
{
    $buffer = '';
    while (($line = fgets($socket, 8192)) !== false) {
        $buffer .= $line;
        // Baris terakhir respons ditandai spasi (bukan '-') setelah kode.
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }
    return $buffer;
}

function mailer_smtp_code(string $response): int
{
    return (int) substr(ltrim($response), 0, 3);
}

/**
 * @param int|array<int,int> $expected
 */
function mailer_smtp_expect($socket, string $command, $expected): array
{
    if ($command !== '') {
        fwrite($socket, $command . "\r\n");
    }
    $response = mailer_smtp_read($socket);
    $expected = is_array($expected) ? $expected : [$expected];
    if (!in_array(mailer_smtp_code($response), $expected, true)) {
        return ['ok' => false, 'error' => 'SMTP menolak perintah ' . ($command !== '' ? explode(' ', $command)[0] : 'koneksi') . ': ' . trim($response)];
    }
    return ['ok' => true, 'response' => $response];
}

function mailer_send_smtp(array $cfg, string $to, array $mail): array
{
    $host = trim((string) $cfg['smtp_host']);
    if ($host === '') {
        return ['ok' => false, 'error' => 'SMTP host belum dikonfigurasi di config.php.'];
    }

    $port = (int) $cfg['smtp_port'];
    $encryption = strtolower((string) $cfg['smtp_encryption']);
    if (!in_array($encryption, ['none', 'tls', 'ssl'], true)) {
        return ['ok' => false, 'error' => 'smtp_encryption tidak valid. Gunakan none, tls, atau ssl.'];
    }
    $timeout = max(5, (int) $cfg['smtp_timeout']);
    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;

    $context = stream_context_create([
        'ssl' => [
            'verify_peer'      => true,
            'verify_peer_name' => true,
            'SNI_enabled'      => true,
            'peer_name'        => $host,
        ],
    ]);
    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        return ['ok' => false, 'error' => 'Gagal terhubung ke SMTP: ' . $errstr];
    }
    stream_set_timeout($socket, $timeout);

    $helloHost = isset($_SERVER['HTTP_HOST'])
        ? (preg_replace('/[^a-zA-Z0-9.-]/', '', (string) $_SERVER['HTTP_HOST']) ?: 'localhost')
        : 'localhost';

    $step = mailer_smtp_expect($socket, '', 220);
    if (!$step['ok']) { fclose($socket); return $step; }

    $step = mailer_smtp_expect($socket, 'EHLO ' . $helloHost, 250);
    if (!$step['ok']) { fclose($socket); return $step; }
    $capabilities = strtoupper($step['response']);

    if ($encryption === 'tls') {
        // Fail-closed: jangan pernah kirim kredensial bila STARTTLS tidak tersedia.
        if (!str_contains($capabilities, 'STARTTLS')) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Server SMTP tidak mendukung STARTTLS; kredensial tidak dikirim.'];
        }
        $step = mailer_smtp_expect($socket, 'STARTTLS', 220);
        if (!$step['ok']) { fclose($socket); return $step; }
        $method = defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')
            ? STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
            : STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $method |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }
        if (!@stream_socket_enable_crypto($socket, true, $method)) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Gagal mengaktifkan STARTTLS (sertifikat tidak valid atau TLS gagal).'];
        }
        $step = mailer_smtp_expect($socket, 'EHLO ' . $helloHost, 250);
        if (!$step['ok']) { fclose($socket); return $step; }
        $capabilities = strtoupper($step['response']);
    }

    $user = trim((string) $cfg['smtp_user']);
    $pass = (string) $cfg['smtp_pass'];
    if ($user !== '' && $pass !== '') {
        // Beberapa server mengiklankan "AUTH PLAIN LOGIN", yang lain "AUTH=LOGIN".
        preg_match('/AUTH(?:=|\s+)([^\r\n]*)/', $capabilities, $match);
        $auth = strtoupper($match[1] ?? '');
        if (str_contains($auth, 'PLAIN')) {
            $step = mailer_smtp_expect(
                $socket,
                'AUTH PLAIN ' . base64_encode("\0" . $user . "\0" . $pass),
                235
            );
        } elseif (str_contains($auth, 'LOGIN')) {
            $step = mailer_smtp_expect($socket, 'AUTH LOGIN', 334);
            if ($step['ok']) $step = mailer_smtp_expect($socket, base64_encode($user), 334);
            if ($step['ok']) $step = mailer_smtp_expect($socket, base64_encode($pass), 235);
        } else {
            fclose($socket);
            return ['ok' => false, 'error' => 'Server SMTP tidak mendukung AUTH LOGIN/PLAIN.'];
        }
        if (!$step['ok']) { fclose($socket); return $step; }
    }

    $from = filter_var($cfg['from'], FILTER_VALIDATE_EMAIL) ?: $user;
    if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        fclose($socket);
        return ['ok' => false, 'error' => 'Alamat email pengirim (mail.from) tidak valid.'];
    }

    $commands = [
        ['MAIL FROM:<' . $from . '>', [250]],
        // 251 berarti penerima diterima dengan forwarding.
        ['RCPT TO:<' . $to . '>', [250, 251]],
        ['DATA', [354]],
    ];
    foreach ($commands as [$command, $expected]) {
        $step = mailer_smtp_expect($socket, $command, $expected);
        if (!$step['ok']) { fclose($socket); return $step; }
    }

    $payload = implode("\r\n", $mail['headers']) . "\r\nSubject: " . $mail['subject'] . "\r\n\r\n"
        . $mail['body'];
    // Dot-stuffing sesuai RFC 5321.
    $payload = (string) preg_replace('/^\./m', '..', $payload);
    fwrite($socket, $payload . "\r\n.\r\n");

    $step = mailer_smtp_expect($socket, '', 250);
    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    return $step['ok'] ? ['ok' => true] : $step;
}

/** Isi email invoice yang dikirim ke peserta. */
function invoice_email_body(string $name, string $eventTitle, string $note, string $fileName): string
{
    $lines = [
        'Yth. ' . ($name !== '' ? $name : 'Peserta'),
        '',
        'Semoga dalam keadaan baik.',
        '',
        'Bersama email ini kami sampaikan invoice/pembayaran'
        . ($eventTitle !== '' ? ' untuk kegiatan ' . $eventTitle : '') . '.',
        'Invoice terlampir pada email ini dengan nama file: ' . $fileName . '.',
        '',
    ];
    if ($note !== '') {
        $lines[] = 'Catatan dari panitia:';
        $lines[] = $note;
        $lines[] = '';
    }
    $lines[] = 'Silakan periksa lampiran invoice. Jika ada pertanyaan, hubungi panitia.';
    $lines[] = '';
    $lines[] = 'Terima kasih atas partisipasinya.';
    $lines[] = '';
    $lines[] = 'Hormat kami,';
    $lines[] = 'Panitia STIT Al Wafi';

    return implode("\r\n", $lines);
}
