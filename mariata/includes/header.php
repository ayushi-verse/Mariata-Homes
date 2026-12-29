<?php
/** Shared page header. Expects $pageTitle (string) and optionally $active (string). */
$user = current_user();
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle ?? 'Mariata Homes') ?> · Mariata Homes</title>
    <link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
    <script src="<?= h(url('assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= $user ? 'role-' . strtolower($user['role']) : 'role-guest' ?>">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= h(url($user ? home_for($user) : 'index.php')) ?>">
            <svg class="brand-mark" viewBox="0 0 32 32" aria-hidden="true">
                <path d="M4 15 16 5l12 10v12a1 1 0 0 1-1 1h-7v-8h-8v8H5a1 1 0 0 1-1-1z" fill="currentColor"/>
            </svg>
            <span>Mariata <strong>Homes</strong></span>
            <?php if ($user && $user['role'] === 'ADMIN'): ?><span class="admin-pill">Admin</span><?php endif; ?>
        </a>
        <nav class="nav" aria-label="Main">
            <?php if (!$user): ?>
                <a class="<?= $active === 'login' ? 'is-active' : '' ?>" href="<?= h(url('login.php')) ?>">Log in</a>
                <a class="btn btn-small btn-accent" href="<?= h(url('register.php')) ?>">Sign up</a>
            <?php elseif ($user['role'] === 'ADMIN'): ?>
                <a class="<?= $active === 'clients' ? 'is-active' : '' ?>" href="<?= h(url('admin/index.php')) ?>">Clients</a>
                <a class="<?= $active === 'new' ? 'is-active' : '' ?>" href="<?= h(url('admin/edit.php')) ?>">New client</a>
                <a class="<?= $active === 'admins' ? 'is-active' : '' ?>" href="<?= h(url('admin/admins.php')) ?>">Administrators</a>
            <?php else: ?>
                <a class="<?= $active === 'application' ? 'is-active' : '' ?>" href="<?= h(url(home_for($user))) ?>">My application</a>
            <?php endif; ?>
            <?php if ($user): ?>
                <span class="nav-user"><?= h($user['username']) ?></span>
                <form method="post" action="<?= h(url('logout.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-small btn-ghost" type="submit">Log out</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="page">
<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= h($f['type']) ?>" role="status"><?= h($f['message']) ?></div>
<?php endforeach; ?>
