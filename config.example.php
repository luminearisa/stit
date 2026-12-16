<?php
declare(strict_types=1);

/**
 *Konfigurasi aplikasi event.
 *Isi kredensial database sesuai server kamu, lalu upload file ini ke server.
 *Jangan commit file ini ke repository publik.
 */
return [
    'db' => [
        // 'mysql' untuk server produksi, 'sqlite' untuk uji lokal tanpa MySQL.
        'driver'      => 'mysql',
        'host'        => 'localhost',
        'name'        => 'nama_database',
        'user'        => 'username_database',
        'pass'        => 'password_database',
        'charset'     => 'utf8mb4',
        'sqlite_path' => __DIR__ . '/data.db',
    ],

    // Kredensial panel admin. WAJIB diganti sebelum dipakai di produksi.
    'admin_user' => 'admin',
    'admin_pass' => 'GANTI-DENGAN-PASSWORD-KUAT',

    // Path dasar aplikasi di server (subfolder tempat file ini di-upload).
    'base_path' => '',

    // Batas request endpoint publik per IP per menit (opsional).
    // Naikkan bila peserta mengakses serentak dari satu jaringan, mis. Wi-Fi kampus.
    'rate_limit' => [
        'register'      => 30,
        'attendance'    => 120,
        'test-submit'   => 120,
        'feedback'      => 30,
        'payment-proof' => 30,
    ],

    // Pengiriman email invoice dari panel admin.
    // 'mail' → pakai mail() PHP. 'smtp' → kirim lewat SMTP (isi kredensial di bawah).
    'mail' => [
        'driver'          => 'mail',
        'from'            => 'panitia@alwafi.ac.id',
        'from_name'       => 'Panitia STIT Al Wafi',
        'reply_to'        => '',
        'smtp_host'       => 'smtp.example.com',
        'smtp_port'       => 587,
        'smtp_user'       => 'panitia@alwafi.ac.id',
        'smtp_pass'       => 'ganti-password-email',
        'smtp_encryption' => 'tls', // tls (wajib STARTTLS) | ssl | none (plaintext)
        'smtp_timeout'    => 15,
    ],
];
