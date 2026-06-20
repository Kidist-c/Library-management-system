<?php
/**
 * LIBRARIUM — Fetch Users Endpoint
 * users/fetch_users.php
 *
 * GET /users/fetch_users.php
 * GET /users/fetch_users.php?role=student
 * GET /users/fetch_users.php?status=active
 * GET /users/fetch_users.php?search=emily
 *
 * Response shape matches frontend DB.users[]:
 * { id, name, email, role, status, joinDate, initials, color, borrowedCount }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');
requireAuth('admin');

$role   = get('role');
$status = get('status');
$search = get('search');

$where  = ['1=1'];
$params = [];

if ($role !== '' && $role !== 'all') {
    $where[]  = 'u.role = ?';
    $params[] = $role;
}

if ($status !== '' && $status !== 'all') {
    $where[]  = 'u.status = ?';
    $params[] = $status;
}

if ($search !== '') {
    $like    = '%' . $search . '%';
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
    $params  = array_merge($params, [$like, $like]);
}

$sql = sprintf(
    'SELECT
        u.id,
        u.full_name                                            AS name,
        u.email,
        u.role,
        u.status,
        DATE(u.created_at)                                     AS joinDate,
        u.initials,
        u.color,
        COUNT(CASE WHEN bb.return_date IS NULL THEN 1 END)    AS borrowedCount
     FROM users u
     LEFT JOIN borrowed_books bb ON bb.user_id = u.id
     WHERE %s
     GROUP BY u.id
     ORDER BY u.created_at ASC',
    implode(' AND ', $where)
);

try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('fetch_users error: ' . $e->getMessage());
    jsonError('Failed to fetch users.', 500);
}

$users = array_map(function (array $u): array {
    $u['id']           = (int) $u['id'];
    $u['borrowedCount'] = (int) $u['borrowedCount'];
    return $u;
}, $users);

jsonSuccess($users);
