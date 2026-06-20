<?php
/**
 * LIBRARIUM — Authentication Middleware
 * includes/auth_check.php
 *
 * Include at the top of any protected API endpoint.
 * Reads session, validates, and optionally enforces role.
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/auth_check.php';
 *   requireAuth();           // any logged-in user
 *   requireAuth('admin');    // admin only
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
    ]);
}

/**
 * Enforce authentication. Sends 401/403 JSON on failure.
 *
 * @param string|null $role  'admin' | 'student' | null (any role)
 */
function requireAuth(?string $role = null): void
{
    if (empty($_SESSION['user_id'])) {
        jsonError('Unauthenticated. Please log in.', 401);
    }

    // Optionally enforce a specific role
    if ($role !== null && ($_SESSION['user_role'] ?? '') !== $role) {
        jsonError('Forbidden. Insufficient permissions.', 403);
    }
}

/**
 * Returns the currently logged-in user's session data.
 * Frontend maps: id, name, role, email, initials, color
 */
function currentUser(): array
{
    return [
        'id'       => (int)    ($_SESSION['user_id']       ?? 0),
        'name'     => (string) ($_SESSION['user_name']     ?? ''),
        'role'     => (string) ($_SESSION['user_role']     ?? ''),
        'email'    => (string) ($_SESSION['user_email']    ?? ''),
        'initials' => (string) ($_SESSION['user_initials'] ?? ''),
        'color'    => (string) ($_SESSION['user_color']    ?? '#4f6ef7'),
    ];
}

/**
 * Check if the current user is logged in (without throwing).
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Check if the current user is an admin.
 */
function isAdmin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}
