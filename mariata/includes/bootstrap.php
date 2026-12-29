<?php
declare(strict_types=1);

$CONFIG = require __DIR__ . '/../config.php';

// Hardened session cookie (OWASP Session Management Cheat Sheet).
session_name('MARIATASESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';

define('BASE_URL', base_url());

// If the database cannot be reached, show a clear explanation instead of a blank PHP error page.
set_exception_handler(function (Throwable $e) {
    if (!$e instanceof PDOException) {
        throw $e;
    }
    http_response_code(500);
    // MySQL's own error number appears in the message, e.g. "SQLSTATE[HY000] [1049] Unknown database".
    $code = preg_match('/\[(\d{4})\]/', $e->getMessage(), $m) ? (int) $m[1] : (int) $e->getCode();
    $hint = match ($code) {
        1045    => 'MySQL rejected the username or password. Open config.php and set \'user\' and \'pass\' to your MySQL login (XAMPP default: root with an empty password).',
        1044, 1049 => 'The database "mariata" does not exist (or this MySQL user cannot open it). In phpMyAdmin, import database/schema.sql and then database/seed.sql.',
        1146    => 'A table is missing. Re-import database/schema.sql and then database/seed.sql in phpMyAdmin.',
        2002    => 'MySQL is not running or cannot be reached. Start MySQL in the XAMPP control panel.',
        default => 'Open check.php in this folder to see what is wrong.',
    };
    echo '<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><title>Database problem</title>'
       . '<link rel="stylesheet" href="' . h(url('assets/css/style.css')) . '"></head><body><main class="page">'
       . '<div class="card"><h1>Cannot connect to the database</h1><p class="alert alert-error">' . h($hint) . '</p>'
       . '<p class="muted">Technical detail: ' . h($e->getMessage()) . '</p>'
       . '<p><a class="btn btn-primary" href="' . h(url('check.php')) . '">Run the set-up check</a></p></div></main></body></html>';
});
