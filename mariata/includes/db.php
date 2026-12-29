<?php
/**
 * Returns one shared PDO connection to MySQL/MariaDB.
 * XAMPP setups differ (Windows uses TCP on 127.0.0.1:3306, macOS XAMPP often only listens on a
 * socket file), so several connection routes are tried in turn before giving up.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    global $CONFIG;
    $c = $CONFIG['db'];
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on SQL errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
    ];
    $tail = ";dbname={$c['name']};charset=utf8mb4";
    $routes = ["mysql:host={$c['host']};port={$c['port']}$tail", "mysql:host=localhost$tail"];
    foreach (['/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock', '/opt/lampp/var/mysql/mysql.sock',
              '/tmp/mysql.sock', '/var/run/mysqld/mysqld.sock'] as $sock) {
        if (@file_exists($sock)) {
            $routes[] = "mysql:unix_socket=$sock$tail";
        }
    }
    $last = null;
    foreach (array_unique($routes) as $dsn) {
        try {
            return $pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
        } catch (PDOException $e) {
            $last = $e;
            // Wrong password or missing database will not be fixed by another route.
            if (preg_match('/\[(1044|1045|1049)\]/', $e->getMessage())) {
                break;
            }
        }
    }
    throw $last;
}
