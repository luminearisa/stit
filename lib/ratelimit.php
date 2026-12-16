<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Batasi jumlah request per IP per aksi (window sederhana di database).
 * Mengirim respons 429 dan berhenti bila batas terlampaui.
 */
function rate_limit(string $action, int $max = 12, int $windowSeconds = 60): void
{
    ensure_schema();

    // Batas bisa diatur per aksi lewat config.php (berguna saat peserta
    // mengakses serentak dari satu jaringan/IP yang sama).
    $configFile = __DIR__ . '/../config.php';
    if (is_file($configFile)) {
        $config = require $configFile;
        $override = is_array($config['rate_limit'] ?? null) ? ($config['rate_limit'][$action] ?? null) : null;
        if (is_numeric($override)) {
            $max = max(1, (int) $override);
        }
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $bucket = substr($action . '|' . $ip, 0, 180);
    $now = time();
    $pdo = db();

    $stmt = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = ?');
    $stmt->execute([$bucket]);
    $row = $stmt->fetch();

    if ($row && ($now - (int) $row['window_start']) < $windowSeconds) {
        if ((int) $row['hits'] >= $max) {
            http_response_code(429);
            header('Content-Type: application/json; charset=utf-8');
            header('Retry-After: ' . max(1, $windowSeconds - ($now - (int) $row['window_start'])));
            echo json_encode(['ok' => false, 'error' => 'Terlalu banyak percobaan. Coba lagi sebentar lagi.']);
            exit;
        }
        $update = $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?');
        $update->execute([$bucket]);
        return;
    }

    // Window baru / belum ada: reset hitungan.
    $update = $pdo->prepare('UPDATE rate_limits SET hits = 1, window_start = ? WHERE bucket = ?');
    $update->execute([$now, $bucket]);
    if ($update->rowCount() === 0) {
        try {
            $insert = $pdo->prepare('INSERT INTO rate_limits (bucket, hits, window_start) VALUES (?, 1, ?)');
            $insert->execute([$bucket, $now]);
        } catch (Throwable $e) {
            // Balapan dengan request lain: biarkan request ini lolos.
        }
    }

    // Bersihkan bucket lama sesekali agar tabel tidak membengkak.
    if (random_int(1, 50) === 1) {
        $cleanup = $pdo->prepare('DELETE FROM rate_limits WHERE window_start < ?');
        $cleanup->execute([$now - 3600]);
    }
}
