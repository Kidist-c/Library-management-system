<?php
/**
 * LIBRARIUM — Logout Endpoint
 * auth/logout.php
 *
 * POST /auth/logout.php
 *
 * Destroys the session completely and responds with JSON.
 * Frontend sidebar user click → window.location.href = '../index.html'
 * after calling this endpoint.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

jsonSuccess(null, 'Logged out successfully.');
