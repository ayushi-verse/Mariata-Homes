<?php
require __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) {
    redirect(home_for($u));
}

$error = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT AccountID, ClientID, Username, PasswordHash, Role, IsActive
                           FROM USER_ACCOUNT WHERE Username = ?');
    $stmt->execute([$username]);
    $account = $stmt->fetch();

    if ($account && $account['IsActive'] && password_verify($password, $account['PasswordHash'])) {
        if (password_needs_rehash($account['PasswordHash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE USER_ACCOUNT SET PasswordHash = ? WHERE AccountID = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $account['AccountID']]);
        }
        login_user($account);
        redirect(home_for(current_user()));
    }
    // Same message whether the username or the password was wrong (OWASP).
    $error = 'Username or password is incorrect.';
}

$pageTitle = 'Log in';
$active = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <section class="card auth-card">
        <h1>Log in</h1>
        <p class="muted">Clients and administrators use the same login page.</p>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username <span class="req">*</span></label>
                <input id="username" name="username" value="<?= h($username) ?>" required autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password <span class="req">*</span></label>
                <div class="pw-wrap">
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                    <button type="button" class="pw-toggle" data-target="password">Show</button>
                </div>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
        </form>
        <p class="auth-switch">New client? <a href="<?= h(url('register.php')) ?>">Create an account</a></p>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
