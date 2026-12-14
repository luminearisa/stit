<?php
declare(strict_types=1);

require_once __DIR__ . '/registrations.php';

/**
 * Field form absen: satu sumber untuk markup form, validasi, dan tabel admin.
 */
function attendance_fields(): array
{
    return [
        ['key' => 'name',        'label' => 'Nama',           'placeholder' => 'Nama lengkap',                     'type' => 'text', 'max' => 200],
        ['key' => 'institution', 'label' => 'Asal Institusi', 'placeholder' => 'Nama instansi / perguruan tinggi', 'type' => 'text', 'max' => 200],
        ['key' => 'position',    'label' => 'Jabatan',        'placeholder' => 'Mis. Dosen, Kepala Unit SPMI',      'type' => 'text', 'max' => 120],
        ['key' => 'whatsapp',    'label' => 'No WA',          'placeholder' => '08xxxxxxxxxx',                     'type' => 'tel',  'max' => 30],
    ];
}

function validate_attendance(array $input): array
{
    $values = [];
    foreach (attendance_fields() as $field) {
        $raw = isset($input[$field['key']]) && is_string($input[$field['key']]) ? $input[$field['key']] : '';
        $value = trim($raw);
        if ($value === '') {
            return ['ok' => false, 'error' => $field['label'] . ' wajib diisi.'];
        }
        $values[$field['key']] = mb_substr($value, 0, $field['max']);
    }

    if (mb_strlen($values['name']) < 2) {
        return ['ok' => false, 'error' => 'Nama terlalu pendek.'];
    }

    $whatsapp = normalize_whatsapp($values['whatsapp']);
    if (strlen($whatsapp) < 8) {
        return ['ok' => false, 'error' => 'Nomor WhatsApp tidak valid.'];
    }
    $values['whatsapp'] = $whatsapp;

    return ['ok' => true, 'value' => $values];
}

function save_attendance(array $values, string $eventSlug): array
{
    ensure_schema();

    // Satu peserta (event + No WA) cukup punya satu baris; kirim ulang = perbarui.
    $existing = find_attendance_by_whatsapp($eventSlug, $values['whatsapp']);
    if ($existing) {
        $stmt = db()->prepare(
            'UPDATE attendance SET name = ?, institution = ?, position = ? WHERE id = ?'
        );
        $stmt->execute([
            $values['name'],
            $values['institution'],
            $values['position'],
            $existing['id'],
        ]);
        return find_attendance((string) $existing['id']) ?? [];
    }

    $id = uuid_v4();
    $stmt = db()->prepare(
        'INSERT INTO attendance (id, event_slug, name, institution, position, whatsapp, created_at)
         VALUES (:id, :event_slug, :name, :institution, :position, :whatsapp, :created_at)'
    );
    $stmt->execute([
        'id'          => $id,
        'event_slug'  => $eventSlug,
        'name'        => $values['name'],
        'institution' => $values['institution'],
        'position'    => $values['position'],
        'whatsapp'    => $values['whatsapp'],
        'created_at'  => date('Y-m-d H:i:s'),
    ]);

    return find_attendance($id) ?? [];
}

function find_attendance(string $id): ?array
{
    ensure_schema();
    $stmt = db()->prepare('SELECT * FROM attendance WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function list_attendance(): array
{
    ensure_schema();
    return db()->query('SELECT * FROM attendance ORDER BY created_at DESC, id DESC')->fetchAll();
}

/** Cari data absen berdasarkan event dan nomor WhatsApp. */
function find_attendance_by_whatsapp(string $eventSlug, string $whatsapp): ?array
{
    ensure_schema();
    $wa = normalize_whatsapp($whatsapp);
    if ($wa === '' || $eventSlug === '') {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT * FROM attendance WHERE event_slug = ? AND whatsapp = ? ORDER BY created_at DESC LIMIT 1'
    );
    $stmt->execute([$eventSlug, $wa]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function delete_attendance(string $id): bool
{
    ensure_schema();
    $stmt = db()->prepare('DELETE FROM attendance WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function clear_attendance(): int
{
    ensure_schema();
    return (int) db()->exec('DELETE FROM attendance');
}
