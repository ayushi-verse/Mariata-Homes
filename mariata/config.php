<?php
/**
 * Mariata Homes – configuration.
 * Defaults suit a standard XAMPP install (MariaDB user "root" with no password).
 * Environment variables override them if set.
 */
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'mariata',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    ],
    'photo_dir'       => __DIR__ . '/storage/photos',   // protected by .htaccess, served via photo.php
    'tmp_dir'         => __DIR__ . '/storage/tmp',
    'max_photo_bytes' => 2 * 1024 * 1024,                // 2 MB
];
