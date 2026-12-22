<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 *Koneksi PDO. Default MySQL/MariaDB; SQLite tersedia untuk uji lokal.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';
    $db = $config['db'];
    $driver = $db['driver'] ?? 'mysql';

    if ($driver === 'sqlite') {
        $pdo = new PDO('sqlite:' . $db['sqlite_path'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['name'],
        $db['charset']
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function db_driver(): string
{
    $config = require __DIR__ . '/config.php';
    return $config['db']['driver'] ?? 'mysql';
}

/**
 *Buat tabel bila belum ada. Otomatis dipanggil saat halaman/API diakses.
 */
function ensure_schema(): void
{
    $pdo = db();

    if (db_driver() === 'sqlite') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS registrations (
                id TEXT NOT NULL PRIMARY KEY,
                name TEXT NOT NULL,
                whatsapp TEXT NOT NULL,
                email TEXT NOT NULL,
                institution TEXT NOT NULL,
                city TEXT NOT NULL,
                info_source TEXT NOT NULL,
                position TEXT NOT NULL,
                field_of_study TEXT NOT NULL,
                other_training TEXT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                created_at TEXT NOT NULL,
                source TEXT NOT NULL DEFAULT 'event-page',
                payment_proof TEXT NULL
            )
        ");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_whatsapp ON registrations(whatsapp)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_status ON registrations(status)');
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS feedback (
                id TEXT NOT NULL PRIMARY KEY,
                name TEXT NULL,
                email TEXT NULL,
                message TEXT NULL,
                event_slug TEXT NULL,
                created_at TEXT NOT NULL
            )
        ");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_feedback_event ON feedback(event_slug)');
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS attendance (
                id TEXT NOT NULL PRIMARY KEY,
                event_slug TEXT NOT NULL DEFAULT '',
                name TEXT NOT NULL,
                institution TEXT NOT NULL,
                position TEXT NOT NULL,
                whatsapp TEXT NOT NULL,
                created_at TEXT NOT NULL
            )
        ");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_attendance_event ON attendance(event_slug)');
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS test_submissions (
                id TEXT NOT NULL PRIMARY KEY,
                event_slug TEXT NOT NULL DEFAULT '',
                test_key TEXT NOT NULL,
                name TEXT NOT NULL,
                whatsapp TEXT NOT NULL,
                answers TEXT NOT NULL,
                created_at TEXT NOT NULL
            )
        ");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_test_submissions_event ON test_submissions(event_slug, test_key)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_test_submissions_wa ON test_submissions(whatsapp)');
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                bucket TEXT NOT NULL PRIMARY KEY,
                hits INTEGER NOT NULL DEFAULT 0,
                window_start INTEGER NOT NULL
            )
        ");
        ensure_registration_proof_column();
        ensure_invoice_columns();
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS registrations (
            id VARCHAR(36) NOT NULL PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            whatsapp VARCHAR(30) NOT NULL,
            email VARCHAR(200) NOT NULL,
            institution VARCHAR(200) NOT NULL,
            city VARCHAR(120) NOT NULL,
            info_source VARCHAR(120) NOT NULL,
            position VARCHAR(120) NOT NULL,
            field_of_study VARCHAR(200) NOT NULL,
            other_training TEXT NULL,
            status ENUM('pending','lunas','terkonfirmasi') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL,
            source VARCHAR(80) NOT NULL DEFAULT 'event-page',
            payment_proof TEXT NULL,
            INDEX idx_whatsapp (whatsapp),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS feedback (
            id VARCHAR(36) NOT NULL PRIMARY KEY,
            name VARCHAR(200) NULL,
            email VARCHAR(200) NULL,
            message TEXT NULL,
            event_slug VARCHAR(80) NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_feedback_event (event_slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS attendance (
            id VARCHAR(36) NOT NULL PRIMARY KEY,
            event_slug VARCHAR(80) NOT NULL DEFAULT '',
            name VARCHAR(200) NOT NULL,
            institution VARCHAR(200) NOT NULL,
            position VARCHAR(120) NOT NULL,
            whatsapp VARCHAR(30) NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_attendance_event (event_slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS test_submissions (
            id VARCHAR(36) NOT NULL PRIMARY KEY,
            event_slug VARCHAR(80) NOT NULL DEFAULT '',
            test_key VARCHAR(40) NOT NULL,
            name VARCHAR(200) NOT NULL,
            whatsapp VARCHAR(30) NOT NULL,
            answers MEDIUMTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_test_submissions_event (event_slug, test_key),
            INDEX idx_test_submissions_wa (whatsapp)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rate_limits (
            bucket VARCHAR(190) NOT NULL PRIMARY KEY,
            hits INT NOT NULL DEFAULT 0,
            window_start BIGINT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    ensure_registration_proof_column();
    ensure_invoice_columns();
}

/** Tambahkan kolom bukti pembayaran bila database sudah ada dari versi lama. */
function ensure_registration_proof_column(): void
{
    $pdo = db();
    try {
        if (db_driver() === 'sqlite') {
            $columns = $pdo->query('PRAGMA table_info(registrations)')->fetchAll();
            $names = array_column($columns, 'name');
            if (!in_array('payment_proof', $names, true)) {
                $pdo->exec('ALTER TABLE registrations ADD COLUMN payment_proof TEXT NULL');
            }
            return;
        }

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations'
               AND COLUMN_NAME = 'payment_proof'"
        );
        $stmt->execute();
        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE registrations ADD COLUMN payment_proof TEXT NULL');
        }
    } catch (Throwable $e) {
        error_log('Migrasi kolom payment_proof gagal: ' . $e->getMessage());
    }
}

/**
 * Kolom untuk invoice yang diunggah admin dan dikirim ke email peserta.
 * Bersifat idempoten agar aman dijalankan setiap halaman/API diakses.
 */
function ensure_invoice_columns(): void
{
    $pdo = db();
    $columns = [
        'invoice_file'     => "TEXT NULL",
        'invoice_name'     => "TEXT NULL",
        'invoice_sent_at'  => "TEXT NULL",
    ];

    try {
        if (db_driver() === 'sqlite') {
            $names = array_column($pdo->query('PRAGMA table_info(registrations)')->fetchAll(), 'name');
            foreach ($columns as $column => $definition) {
                if (!in_array($column, $names, true)) {
                    $pdo->exec('ALTER TABLE registrations ADD COLUMN ' . $column . ' ' . $definition);
                }
            }
            return;
        }

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registrations'
               AND COLUMN_NAME = ?"
        );
        foreach ($columns as $column => $definition) {
            $stmt->execute([$column]);
            if ((int) $stmt->fetchColumn() === 0) {
                $pdo->exec('ALTER TABLE registrations ADD COLUMN ' . $column . ' ' . $definition);
            }
        }
    } catch (Throwable $e) {
        error_log('Migrasi kolom invoice gagal: ' . $e->getMessage());
    }
}
