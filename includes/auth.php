<?php
/**
 * HireMind — includes/auth.php
 * Purpose : Sign-in state and role checks. The acting user's ID always comes from the session,
 *           never from a form, so a user cannot act as somebody else by editing a request.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

const ROLE_HOME = [
    'FREELANCER' => 'freelancer/dashboard.php',
    'CLIENT'     => 'client/dashboard.php',
    'ADMIN'      => 'admin/dashboard.php',
    'MANAGER'    => 'manager/dashboard.php',
];

/** Store the signed-in user. A new session ID stops session-fixation attacks. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['user_id'],
        'name'  => $user['full_name'],
        'email' => $user['email'],
        'role'  => $user['role'],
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

/**
 * Starts a fresh, empty session after logout_user() so a flash message can still be shown.
 * A new ID is needed: logout_user() told the browser to delete the old session cookie.
 */
function restart_session(): void
{
    session_start();
    session_regenerate_id(true);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_user_id(): int
{
    return (int) (current_user()['id'] ?? 0);
}

function home_path_for(string $role): string
{
    return ROLE_HOME[$role] ?? 'login.php';
}

/**
 * Allow the page only for the given roles. Not signed in → login page.
 * Wrong role → 403 page. The account status is re-read on every request, so a user
 * suspended by an admin is signed out at their next click.
 */
function require_role(string ...$roles): array
{
    $user = current_user();
    if ($user === null) {
        flash('info', 'Please sign in to continue.');
        redirect('login.php');
    }

    $stmt = db()->prepare('SELECT account_status FROM users WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    if ($stmt->fetchColumn() !== 'ACTIVE') {
        logout_user();
        restart_session();
        flash('error', 'Your account is suspended. Please contact the HireMind team.');
        redirect('login.php');
    }

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        require APP_ROOT . '/403.php';
        exit;
    }
    return $user;
}
