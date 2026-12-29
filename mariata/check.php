<?php
/**
 * Set-up check: confirms PHP, the database connection, the tables and the upload folders.
 * Open http://localhost/mariata/check.php. (Delete this file before any real deployment.)
 */
require __DIR__ . '/includes/bootstrap.php';
restore_exception_handler();

$rows = [];
$ok = function (bool $pass, string $item, string $detail) use (&$rows): void {
    $rows[] = [$pass, $item, $detail];
};

$ok(PHP_VERSION_ID >= 80100, 'PHP version', PHP_VERSION . (PHP_VERSION_ID >= 80100 ? '' : ' – PHP 8.1 or newer is needed'));
$ok(extension_loaded('pdo_mysql'), 'PDO MySQL extension', extension_loaded('pdo_mysql') ? 'loaded' : 'missing – enable extension=pdo_mysql in php.ini');
$ok(extension_loaded('fileinfo'), 'fileinfo extension', extension_loaded('fileinfo') ? 'loaded' : 'missing – enable extension=fileinfo in php.ini (needed for photos)');

$c = $CONFIG['db'];
$ok(true, 'Settings in config.php', "host {$c['host']}, port {$c['port']}, database {$c['name']}, user {$c['user']}, password " . ($c['pass'] === '' ? '(empty)' : '(set)'));
$tables = [];
try {
    $pdo = db();
    $ok(true, 'Database connection', 'connected to ' . $pdo->query('SELECT VERSION()')->fetchColumn());
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $need = ['APPLICATION', 'CLIENT', 'CLIENT_ILLNESS', 'ILLNESS', 'REFERRAL_SOURCE', 'REFERRAL_TYPE', 'USER_ACCOUNT'];
    $missing = array_diff($need, array_map('strtoupper', $tables));
    $ok(!$missing, 'Tables', $missing ? 'missing: ' . implode(', ', $missing) . ' – import database/schema.sql' : count($tables) . ' tables found');
    if (!$missing) {
        $admins = (int) $pdo->query("SELECT COUNT(*) FROM USER_ACCOUNT WHERE Role = 'ADMIN'")->fetchColumn();
        $ok($admins > 0, 'Administrator account', $admins ? "$admins admin account(s)" : 'none – import database/seed.sql');
        $ok(true, 'Data so far', $pdo->query('SELECT COUNT(*) FROM USER_ACCOUNT')->fetchColumn() . ' accounts, '
            . $pdo->query('SELECT COUNT(*) FROM CLIENT')->fetchColumn() . ' clients, '
            . $pdo->query('SELECT COUNT(*) FROM APPLICATION')->fetchColumn() . ' applications');
    }
} catch (PDOException $e) {
    $ok(false, 'Database connection', $e->getMessage());
}
foreach (['photo_dir' => 'Photo folder', 'tmp_dir' => 'Temporary upload folder'] as $k => $label) {
    $w = is_dir($CONFIG[$k]) && is_writable($CONFIG[$k]);
    $ok($w, $label, $w ? 'writable' : 'not writable – on a Mac run: chmod -R 777 ' . dirname($CONFIG[$k]));
}
$allOk = !in_array(false, array_column($rows, 0), true);

$pageTitle = 'Set-up check';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><h1>Set-up check</h1>
    <p class="muted">This page tests whether the website can reach the MySQL database you see in phpMyAdmin.</p></div>
<div class="alert <?= $allOk ? 'alert-success' : 'alert-error' ?>">
    <?= $allOk ? 'Everything is connected. Data you enter on the website will appear in phpMyAdmin (database “mariata”).'
               : 'Something needs fixing – see the red rows below.' ?>
</div>
<section class="card">
    <table class="table">
        <thead><tr><th>Check</th><th>Result</th><th>Details</th></tr></thead>
        <tbody>
        <?php foreach ($rows as [$pass, $item, $detail]): ?>
            <tr><td><?= h($item) ?></td>
                <td><?= $pass ? '<span class="badge badge-approved">OK</span>' : '<span class="badge badge-rejected">Problem</span>' ?></td>
                <td><?= h($detail) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<p><a class="btn btn-primary" href="<?= h(url('index.php')) ?>">Go to the website</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
