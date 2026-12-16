<?php
declare(strict_types=1);

require_once __DIR__ . '/registrations.php';

/** Simpan jawaban test peserta. */
function save_test_submission(
    string $eventSlug,
    string $testKey,
    string $name,
    string $whatsapp,
    array $answers
): array {
    ensure_schema();

    $id = uuid_v4();
    $stmt = db()->prepare(
        'INSERT INTO test_submissions (id, event_slug, test_key, name, whatsapp, answers, created_at)
         VALUES (:id, :event_slug, :test_key, :name, :whatsapp, :answers, :created_at)'
    );
    $stmt->execute([
        'id'         => $id,
        'event_slug' => $eventSlug,
        'test_key'   => $testKey,
        'name'       => $name,
        'whatsapp'   => $whatsapp,
        'answers'    => json_encode($answers, JSON_UNESCAPED_UNICODE),
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    return find_test_submission($id) ?? [];
}

function find_test_submission(string $id): ?array
{
    ensure_schema();
    $stmt = db()->prepare('SELECT * FROM test_submissions WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['answers_decoded'] = json_decode((string) $row['answers'], true) ?: [];
    return $row;
}

function clear_test_submissions(): int
{
    ensure_schema();
    return (int) db()->exec('DELETE FROM test_submissions');
}

/** Semua kiriman untuk satu peserta (event + No WA) pada satu jenis test. */
function list_test_submissions_for(string $eventSlug, string $whatsapp, string $testKey): array
{
    ensure_schema();
    $stmt = db()->prepare(
        'SELECT * FROM test_submissions
         WHERE event_slug = ? AND whatsapp = ? AND test_key = ?
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute([$eventSlug, $whatsapp, $testKey]);
    return $stmt->fetchAll();
}

function list_test_submissions(?string $eventSlug = null, ?string $testKey = null): array
{
    ensure_schema();

    $where = [];
    $params = [];
    if ($eventSlug !== null && $eventSlug !== '') {
        $where[] = 'event_slug = ?';
        $params[] = $eventSlug;
    }
    if ($testKey !== null && $testKey !== '') {
        $where[] = 'test_key = ?';
        $params[] = $testKey;
    }

    $sql = 'SELECT * FROM test_submissions'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY created_at DESC, id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
