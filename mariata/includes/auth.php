<?php
/** Authentication and role-based access control. */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $account): void
{
    session_regenerate_id(true);                  // prevent session fixation
    $_SESSION['user'] = [
        'id'        => (int) $account['AccountID'],
        'username'  => $account['Username'],
        'role'      => $account['Role'],
        'client_id' => $account['ClientID'] !== null ? (int) $account['ClientID'] : null,
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Stops the request unless a user with the given role is logged in. */
function require_role(string $role): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    if ($user['role'] !== $role) {
        http_response_code(403);
        flash('error', 'You do not have permission to open that page.');
        redirect($user['role'] === 'ADMIN' ? 'admin/index.php' : 'client/status.php');
    }
    return $user;
}

function home_for(array $user): string
{
    if ($user['role'] === 'ADMIN') {
        return 'admin/index.php';
    }
    return $user['client_id'] === null ? 'client/details.php' : 'client/status.php';
}
