<?php
/**
 * HostelFinder GH - Flash messages, CSRF protection, the "Are you sure?" page, login and roles.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   Flash messages, CSRF, forms
   ========================================================= */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop forged form posts from other websites. Call at the top of every POST handler. */
function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
    // Forms for deleting or cancelling carry a hidden "confirm_question" field.
    // The first time, show an "Are you sure?" page instead of doing the action.
    if (isset($_POST['confirm_question']) && ($_POST['confirmed'] ?? '') !== '1') {
        show_confirm_page((string) $_POST['confirm_question']);
    }
}

/**
 * "Are you sure?" page. "Yes" sends the same form again with confirmed=1, "No" goes back.
 */
function show_confirm_page(string $question): void
{
    $page_title = 'Please confirm';
    $back = url(current_path());
    require APP_ROOT . '/includes/header.php';
    echo '<section class="container narrow"><div class="card pad confirm-box">'
        . '<h1>Are you sure?</h1><p>' . e($question) . '</p>'
        . '<form method="post" action="' . e($back) . '">' . csrf_field()
        . '<input type="hidden" name="confirmed" value="1">';
    foreach ($_POST as $key => $value) {
        if (in_array($key, ['csrf', 'confirmed'], true) || !is_scalar($value)) {
            continue;
        }
        echo '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '">';
    }
    echo '<div class="form-actions"><a class="btn btn--ghost" href="' . e($back) . '">No, go back</a>'
        . '<button class="btn btn--danger" type="submit">Yes, continue</button></div>'
        . '</form></div></section>';
    require APP_ROOT . '/includes/footer.php';
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* =========================================================
   Users, login and roles
   ========================================================= */

function current_user(): ?array
{
    static $loaded = false, $user = null;
    if (!$loaded) {
        $loaded = true;
        if (!empty($_SESSION['uid'])) {
            $user = row('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['uid']]);
            if (!$user) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function user_id(): ?int
{
    $u = current_user();
    return $u ? (int) $u['id'] : null;
}

function has_role(string ...$roles): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], $roles, true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
}

/** Send visitors to the login page, or block users with the wrong role. Returns the user. */
function require_login(string ...$roles): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode(current_path()));
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        abort(403, 'This page is only for ' . implode(' / ', $roles) . ' accounts.');
    }
    return $u;
}

function home_for(array $user): string
{
    switch ($user['role']) {
        case 'admin': return 'admin/index.php';
        case 'owner': return 'owner/index.php';
        default:      return 'hostels.php';
    }
}

/** Show an error page and stop. */
function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $titles = [403 => 'Not allowed', 404 => 'Page not found', 400 => 'Bad request'];
    $page_title = $titles[$code] ?? 'Error';
    require APP_ROOT . '/includes/header.php';
    echo '<section class="container narrow empty-state"><h1>' . e($page_title) . '</h1><p>'
        . e($message ?: 'Sorry, we could not find what you were looking for.') . '</p>'
        . '<p><a class="btn" href="' . e(url('index.php')) . '">Go to the home page</a></p></section>';
    require APP_ROOT . '/includes/footer.php';
    exit;
}
