<?php
/** Streams a client's photograph to an authorised user only (files are not publicly reachable). */
require __DIR__ . '/includes/bootstrap.php';
$user = current_user();
if (!$user) {
    http_response_code(403);
    exit;
}

$path = null;
if (isset($_GET['draft']) && !empty($_SESSION['draft']['photo_tmp'])) {
    $path = $CONFIG['tmp_dir'] . '/' . basename($_SESSION['draft']['photo_tmp']);
} elseif (isset($_GET['client'])) {
    $id = (int) $_GET['client'];
    if ($user['role'] === 'ADMIN' || $user['client_id'] === $id) {
        $s = db()->prepare('SELECT PhotoPath FROM CLIENT WHERE ClientID = ?');
        $s->execute([$id]);
        $file = $s->fetchColumn();
        if ($file) {
            $path = $CONFIG['photo_dir'] . '/' . basename($file);
        }
    }
}

if (!$path || !is_file($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($path);
