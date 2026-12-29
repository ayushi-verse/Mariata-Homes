<?php
require __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) {
    redirect(home_for($u));
}

$errors = [];
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($e = v_username($username)) $errors['username'] = $e;
    if ($e = v_password($password)) $errors['password'] = $e;
    if ($password !== $confirm)     $errors['confirm']  = 'The passwords do not match.';
    if (empty($_POST['consent']))   $errors['consent']  = 'Please confirm you have read the privacy notice.';

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM USER_ACCOUNT WHERE Username = ?');
        $check->execute([$username]);
        if ($check->fetchColumn()) {
            $errors['username'] = 'This username is already taken. Please choose another.';
        }
    }

    if (!$errors) {
        try {
            db()->prepare("INSERT INTO USER_ACCOUNT (Username, PasswordHash, Role) VALUES (?, ?, 'CLIENT')")
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Your account has been created. Please log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {   // UNIQUE constraint – race condition safety net
                $errors['username'] = 'This username is already taken. Please choose another.';
            } else {
                throw $ex;
            }
        }
    }
}

$pageTitle = 'Create your account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <section class="card auth-card">
        <h1>Create your account</h1>
        <p class="muted">You will add your personal details after signing up. Fields marked <span class="req">*</span> are required.</p>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field <?= isset($errors['username']) ? 'has-error' : '' ?>">
                <label for="username">Username <span class="req">*</span></label>
                <input id="username" name="username" value="<?= h($username) ?>" required minlength="4" maxlength="50"
                       pattern="[A-Za-z0-9._\-]{4,50}" autocomplete="username">
                <p class="hint">4–50 characters: letters, numbers, full stop, hyphen or underscore.</p>
                <?= field_error($errors, 'username') ?>
            </div>
            <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
                <label for="password">Password <span class="req">*</span></label>
                <div class="pw-wrap">
                    <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
                    <button type="button" class="pw-toggle" data-target="password">Show</button>
                </div>
                <p class="hint">At least 10 characters.</p>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="field <?= isset($errors['confirm']) ? 'has-error' : '' ?>">
                <label for="confirm">Confirm password <span class="req">*</span></label>
                <input id="confirm" name="confirm" type="password" required autocomplete="new-password">
                <?= field_error($errors, 'confirm') ?>
            </div>
            <div class="field check <?= isset($errors['consent']) ? 'has-error' : '' ?>">
                <label><input type="checkbox" name="consent" value="1" required>
                    <span>I have read the privacy notice and agree that Mariata Homes may store my information, including health information, to process my application. <span class="req">*</span></span></label>
                <?= field_error($errors, 'consent') ?>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= h(url('login.php')) ?>">Log in</a></p>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
