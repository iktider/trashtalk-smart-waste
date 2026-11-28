<?php
/**
 * includes/auth.php  -  LOGIN SESSION + ROLE GUARDS (owner: Member 1)
 *
 * Put this at the TOP of every protected page:
 *     require_once __DIR__ . '/../includes/auth.php';
 *     require_login(ROLE_USER);          // or ROLE_ADMIN / ROLE_COLLECTOR
 *
 * Session keys (same for every role):
 *     $_SESSION['role']  -> 'user' | 'admin' | 'collector'
 *     $_SESSION['id']    -> user_id | admin_id | collector_id
 *     $_SESSION['name']  -> display name
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/database.php';

// Basic protection headers on every page (clickjacking, content sniffing, referrer leaks)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');          // the server never accepts a session id it did not create
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function login_session(string $role, int $id, string $name): void
{
    session_regenerate_id(true);
    $_SESSION['role'] = $role;
    $_SESSION['id']   = $id;
    $_SESSION['name'] = $name;
}
function is_logged_in(): bool      { return isset($_SESSION['role'], $_SESSION['id']); }
function current_role(): ?string   { return $_SESSION['role'] ?? null; }
function current_id(): int         { return (int)($_SESSION['id'] ?? 0); }
function current_name(): string    { return (string)($_SESSION['name'] ?? ''); }

/** Where each role lands after login */
function dashboard_path(string $role): string
{
    return match ($role) {
        ROLE_ADMIN     => 'admin/dashboard.php',
        ROLE_COLLECTOR => 'collector/dashboard.php',
        default        => 'citizen/dashboard.php',
    };
}

/** Is this citizen / collector still allowed in? (admins have no status). */
function account_is_active(string $role, int $id): bool
{
    if ($role === ROLE_ADMIN) return true;
    $sql = $role === ROLE_COLLECTOR
        ? "SELECT status FROM collectors WHERE collector_id = ?"
        : "SELECT status FROM users WHERE user_id = ?";
    $st = db_main()->prepare($sql);
    $st->execute([$id]);
    return $st->fetchColumn() === 'active';
}

/** Ends the session, then shows a message on the login page. */
function logout_with_message(string $type, string $message): void
{
    logout_session();
    session_id(bin2hex(random_bytes(16)));      // fresh session only to carry the message
    session_start();
    flash_set($type, $message);
    redirect('login.php');
}

/** Stops the page unless the right kind of person is logged in. */
function require_login(?string $role = null): void
{
    if (!is_logged_in()) {
        flash_set('error', 'Please log in first.');
        redirect('login.php');
    }
    if ($role !== null && current_role() !== $role) {
        http_response_code(403);
        exit('Access denied: this page is not for your account type.');
    }
    // An account that the admin deactivated is logged out on its very next page.
    if (!account_is_active(current_role(), current_id())) {
        logout_with_message('error', 'Your account is deactivated. Please contact the administrator.');
    }
}

function logout_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* Password helpers - ALWAYS use these, never store plain passwords */
function hash_password(string $plain): string        { return password_hash($plain, PASSWORD_DEFAULT); }
function check_password(string $plain, string $hash): bool { return password_verify($plain, $hash); }
