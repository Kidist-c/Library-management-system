<?php
/**
 * LIBRARIUM — Session Check Endpoint
 * auth/session.php
 *
 * GET /auth/session.php
 *
 * Called by frontend on every page load to restore currentUser
 * from server session (replaces localStorage-only approach).
 *
 * Response:
 *   { success: true,  data: { id, name, role, email, initials, color } }  — logged in
 *   { success: false, message: 'Not authenticated' }  — not logged in
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');

if (!isLoggedIn()) {
    jsonError('Not authenticated.', 401);
}

jsonSuccess(currentUser());
