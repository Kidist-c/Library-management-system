<?php
/**
 * LIBRARIUM — Update / Toggle User Status Endpoint
 * users/update_user.php
 *
 * POST /users/update_user.php
 * Body: { id, action: 'toggle_status' }
 *    OR Body: { id, full_name, email, role, status }  ← full update
 *
 * Frontend: UsersPage.toggleStatus(id) calls this with action='toggle_status'
 * Cycles: active → inactive → active (suspended → active)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth('admin');

$ct     = $_SERVER['CONTENT_TYPE'] ?? '';
$body   = str_contains($ct, 'application/json') ? jsonBody() : $_POST;
$id     = (int) ($body['id'] ?? 0);
$action = trim((string) ($body['action'] ?? 'toggle_status'));

if ($id <= 0) jsonError('Invalid user ID.', 400);

try {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) jsonError('User not found.', 404);

    if ($action === 'toggle_status') {
        // Mirror frontend cycle: active→inactive, inactive→active, suspended→active
        $cycle = ['active' => 'inactive', 'inactive' => 'active', 'suspended' => 'active'];
        $newStatus = $cycle[$user['status']] ?? 'active';

        db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $id]);

        jsonSuccess([
            'id'     => $id,
            'status' => $newStatus,
        ], "{$user['full_name']} is now {$newStatus}.");
    }

    // ── Full update ──
    $name   = trim((string) ($body['full_name'] ?? $body['name'] ?? $user['full_name']));
    $email  = trim((string) ($body['email']  ?? $user['email']));
    $role   = trim((string) ($body['role']   ?? $user['role']));
    $status = trim((string) ($body['status'] ?? $user['status']));

    $errors = validate(
        compact('name', 'email', 'role', 'status'),
        [
            'name'   => 'required|max:120',
            'email'  => 'required|email|max:180',
            'role'   => 'required|in:admin,student',
            'status' => 'required|in:active,inactive,suspended',
        ]
    );
    if ($errors) jsonError(implode(' ', $errors), 422);

    // Email uniqueness excluding self
    $dup = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $dup->execute([$email, $id]);
    if ($dup->fetch()) jsonError('Email already in use by another user.', 409);

    $initials = makeInitials($name);
    db()->prepare(
        'UPDATE users SET full_name = ?, email = ?, role = ?, status = ?, initials = ? WHERE id = ?'
    )->execute([$name, $email, $role, $status, $initials, $id]);

    jsonSuccess([
        'id'       => $id,
        'name'     => $name,
        'email'    => $email,
        'role'     => $role,
        'status'   => $status,
        'initials' => $initials,
    ], 'User updated.');

} catch (Throwable $e) {
    error_log('update_user error: ' . $e->getMessage());
    jsonError('Failed to update user.', 500);
}
