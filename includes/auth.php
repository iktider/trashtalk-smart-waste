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

if (session_status() === PHP_SESSION_NONE) {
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
