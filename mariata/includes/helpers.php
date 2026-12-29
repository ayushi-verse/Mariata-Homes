<?php
/** Small helpers: escaping, URLs, flash messages, CSRF and validation. */

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Web path of the application folder, e.g. "/mariata" in XAMPP or "" at a server root. */
function base_url(): string
{
    $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
    return rtrim($base, '/');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF protection ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back and try again.');
    }
}

/* ---------- Domain helpers ---------- */
function age_from_dob(?string $dob): ?int
{
    if (!$dob) {
        return null;
    }
    return (new DateTime($dob))->diff(new DateTime('today'))->y;
}

function uk_date(?string $iso): string
{
    return $iso ? date('d/m/Y', strtotime($iso)) : '–';
}

function status_badge(?string $status): string
{
    if (!$status) {
        return '<span class="badge badge-none">No application</span>';
    }
    $label = ucwords(strtolower(str_replace('_', ' ', $status)));
    return '<span class="badge badge-' . strtolower($status) . '">' . h($label) . '</span>';
}

const APPLICATION_STATUSES = ['PENDING', 'UNDER_REVIEW', 'APPROVED', 'REJECTED', 'CLOSED'];

/* ---------- Validation (server side is authoritative) ---------- */
function v_username(string $u): ?string
{
    return preg_match('/^[A-Za-z0-9._-]{4,50}$/', $u) ? null
        : 'Username must be 4–50 characters: letters, numbers, full stop, hyphen or underscore.';
}

function v_password(string $p): ?string
{
    return mb_strlen($p) >= 10 ? null : 'Password must be at least 10 characters.';
}

function v_name(string $n, string $label = 'Full name'): ?string
{
    return preg_match("/^[\p{L}][\p{L}\p{M}\s'.-]{1,99}$/u", $n) ? null
        : "$label must be 2–100 letters (spaces, hyphens and apostrophes allowed).";
}

function v_dob(string $d): ?string
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    if (!$dt || $dt->format('Y-m-d') !== $d) {
        return 'Enter a valid date of birth.';
    }
    if ($dt > new DateTime('today')) {
        return 'Date of birth cannot be in the future.';
    }
    if (age_from_dob($d) > 120) {
        return 'Please check the date of birth.';
    }
    return null;
}

function v_email(string $e): ?string
{
    return ($e === '' || (filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 254)) ? null
        : 'Enter a valid e-mail address or leave it blank.';
}

function v_phone(string $p, string $label = 'Telephone'): ?string
{
    return ($p === '' || preg_match('/^\+?[0-9 ()-]{7,25}$/', $p)) ? null
        : "$label must contain 7–25 digits (spaces, +, brackets and hyphens allowed).";
}

function v_text(string $t, int $max, string $label, bool $required = false): ?string
{
    if ($required && trim($t) === '') {
        return "$label is required.";
    }
    return mb_strlen($t) <= $max ? null : "$label must be $max characters or fewer.";
}

/**
 * Validates an uploaded photo and stores it under a random name.
 * Returns [storedFileName, null] or [null, errorMessage].
 */
function store_photo(array $file, string $dir): array
{
    global $CONFIG;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return [null, 'The photograph must be 2 MB or smaller.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The photograph could not be uploaded. Please try again.'];
    }
    if ($file['size'] > $CONFIG['max_photo_bytes']) {
        return [null, 'The photograph must be 2 MB or smaller.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);   // check real content, not the name
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        return [null, 'The photograph must be a JPG or PNG image.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;                      // random, unguessable name
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'The photograph could not be saved.'];
    }
    return [$name, null];
}

/** Finds a referral source or creates it, so the same organisation is stored once. */
function find_or_create_source(PDO $pdo, int $typeId, string $name, ?string $address): int
{
    $s = $pdo->prepare('SELECT ReferralSourceID FROM REFERRAL_SOURCE
                        WHERE ReferralTypeID = ? AND SourceName = ? AND SourceAddress <=> ? LIMIT 1');
    $s->execute([$typeId, $name, $address]);
    $id = $s->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $pdo->prepare('INSERT INTO REFERRAL_SOURCE (ReferralTypeID, SourceName, SourceAddress) VALUES (?, ?, ?)')
        ->execute([$typeId, $name, $address]);
    return (int) $pdo->lastInsertId();
}

function lookup(string $table): array
{
    return match ($table) {
        'illness' => db()->query('SELECT IllnessID, IllnessName FROM ILLNESS ORDER BY IllnessID')->fetchAll(),
        'type'    => db()->query('SELECT ReferralTypeID, TypeName FROM REFERRAL_TYPE ORDER BY ReferralTypeID')->fetchAll(),
    };
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="field-error">' . h($errors[$key]) . '</p>' : '';
}
