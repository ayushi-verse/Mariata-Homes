<?php
/** Registration of administrators (Part 2a). Only an existing admin can create another admin. */
require __DIR__ . '/../includes/bootstrap.php';
require_role('ADMIN');
$errors = [];
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($e = v_username($username)) $errors['username'] = $e;
    if ($e = v_password($password)) $errors['password'] = $e;
    if ($password !== ($_POST['confirm'] ?? '')) $errors['confirm'] = 'The passwords do not match.';
    if (!$errors) {
        try {
            db()->prepare("INSERT INTO USER_ACCOUNT (Username, PasswordHash, Role) VALUES (?, ?, 'ADMIN')")
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', "Administrator '$username' has been created.");
            redirect('admin/admins.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors['username'] = 'This username is already taken.';
        }
    }
}
$admins = db()->query("SELECT AccountID, Username, IsActive, CreatedAt FROM USER_ACCOUNT WHERE Role = 'ADMIN' ORDER BY AccountID")->fetchAll();
$pageTitle = 'Administrators';
$active = 'admins';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Administrators</h1><p class="muted">Staff accounts with full access to client records.</p></div>
<div class="two-col">
    <section class="card">
        <h2>Current administrators</h2>
        <table class="table">
            <thead><tr><th>Username</th><th>Created</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($admins as $a): ?>
                <tr><td><?= h($a['Username']) ?></td><td><?= h(date('d/m/Y', strtotime($a['CreatedAt']))) ?></td>
                    <td><?= $a['IsActive'] ? '<span class="badge badge-approved">Active</span>' : '<span class="badge badge-closed">Inactive</span>' ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </section>
    <section class="card">
        <h2>Add an administrator</h2>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field <?= isset($errors['username']) ? 'has-error' : '' ?>"><label for="username">Username <span class="req">*</span></label>
                <input id="username" name="username" value="<?= h($username) ?>" required><?= field_error($errors, 'username') ?></div>
            <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>"><label for="password">Temporary password <span class="req">*</span></label>
                <input id="password" name="password" type="password" required minlength="10"><?= field_error($errors, 'password') ?></div>
            <div class="field <?= isset($errors['confirm']) ? 'has-error' : '' ?>"><label for="confirm">Confirm password <span class="req">*</span></label>
                <input id="confirm" name="confirm" type="password" required><?= field_error($errors, 'confirm') ?></div>
            <button class="btn btn-primary" type="submit">Create administrator</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
