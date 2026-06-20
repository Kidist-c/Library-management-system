<?php
/**
 * LIBRARIUM — Entry Point
 * index.php
 *
 * Place the entire project in htdocs/library-management-system/
 * Then visit: http://localhost/library-management-system/
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth_check.php';

// If already logged in → straight to dashboard
if (isLoggedIn()) {
    header('Location: pages/dashboard.html');
    exit;
}

// Otherwise → login page
header('Location: index.html');
exit;
