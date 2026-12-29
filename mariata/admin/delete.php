<?php
/** CRUD – Delete. POST only, CSRF protected. Related rows are removed by ON DELETE CASCADE. */
require __DIR__ . '/../includes/bootstrap.php';
require_role('ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}
verify_csrf();
$id = (int) ($_POST['id'] ?? 0);

if (($_POST['kind'] ?? '') === 'account') {
    $s = db()->prepare("DELETE FROM USER_ACCOUNT WHERE AccountID = ? AND Role = 'CLIENT' AND ClientID IS NULL");
    $s->execute([$id]);
    flash($s->rowCount() ? 'success' : 'error', $s->rowCount() ? 'The account has been deleted.' : 'Account not found.');
    redirect('admin/index.php');
}

$s = db()->prepare('SELECT FullName, PhotoPath FROM CLIENT WHERE ClientID = ?');
$s->execute([$id]);
$client = $s->fetch();
if (!$client) {
    flash('error', 'Client not found.');
    redirect('admin/index.php');
}
db()->prepare('DELETE FROM CLIENT WHERE ClientID = ?')->execute([$id]);   // cascades to APPLICATION, CLIENT_ILLNESS, USER_ACCOUNT
if ($client['PhotoPath']) {
    @unlink($CONFIG['photo_dir'] . '/' . basename($client['PhotoPath']));
}
flash('success', 'Client #' . $id . ' (' . $client['FullName'] . ') has been deleted.');
redirect('admin/index.php');
