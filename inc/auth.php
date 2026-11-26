<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Configure secure session settings
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_name('student_library_session');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/~2414740/student_library_project/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Prevent sensitive pages from being cached
header('Cache-Control: no-store, private');

// Session inactivity timeout: 30 minutes
define('SESSION_TIMEOUT', 1800);

if (isset($_SESSION['last_activity'])) {

    if (
        time() - $_SESSION['last_activity']
        > SESSION_TIMEOUT
    ) {

        $_SESSION = [];

        session_regenerate_id(true);
    }
}

$_SESSION['last_activity'] = time();


/**
 * Generate a CSRF protection token.
 */
function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * Validate the submitted CSRF token.
 */
function validate_csrf_token(mixed $token): bool
{
    if (
        !is_string($token) ||
        empty($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}


/**
 * Check whether the user is logged in.
 */
function is_logged_in(): bool
{
    return
        !empty($_SESSION['is_logged_in']) &&
        !empty($_SESSION['user_id']);
}


/**
 * Check whether the user is an administrator.
 */
function is_admin(): bool
{
    return is_logged_in() &&
        ($_SESSION['role'] ?? '') === 'admin';
}


/**
 * Protect pages that require authentication.
 */
function require_login(): void
{
    if (is_logged_in()) {
        require_once __DIR__ . '/db.php';
        $q = getPDO()->prepare('SELECT status, role FROM users WHERE id=?');
        $q->execute([$_SESSION['user_id']]);
        $account = $q->fetch();
        if (!$account || $account['status'] !== 'active') { logout_user(); }
        else { $_SESSION['role'] = $account['role']; }
    }
    if (!is_logged_in()) {

        header(
            'Location: ' . BASE_URL . 'login.php'
        );

        exit;
    }
}


/**
 * Protect administrator-only pages.
 */
function require_admin(): void
{
    require_login();

    require_once __DIR__ . '/db.php';
    $stmt = getPDO()->prepare('SELECT role,status FROM users WHERE id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $account = $stmt->fetch();
    if (!$account || $account['status'] !== 'active' || $account['role'] !== 'admin' || !is_admin()) {

        http_response_code(403);

        if (function_exists('fail')) fail(403, 'Administrator privileges required.');
        exit('Access denied.');
    }
}


/**
 * Establish an authenticated user session.
 */
function login_user(array $user): void
{
    // Prevent session fixation attacks
    session_regenerate_id(true);

    // Remove previous session information
    $_SESSION = [];

    $_SESSION['is_logged_in'] = true;

    $_SESSION['user_id'] = (int) $user['id'];

    $_SESSION['full_name'] = $user['full_name'];

    $_SESSION['username'] = $user['username'];

    $_SESSION['email'] = $user['email'];

    $_SESSION['role'] = $user['role'];

    $_SESSION['last_activity'] = time();

    $_SESSION['login_time'] = time();

    // Generate a fresh CSRF token
    generate_csrf_token();
}


/**
 * Retrieve the currently authenticated user.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}


/**
 * Securely destroy the authenticated session.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax'
            ]
        );
    }

    session_destroy();
}