<?php
/**
 * LIBRARIUM — Add User Endpoint
 * users/add_user.php
 *
 * POST /users/add_user.php
 * Body: { full_name, email, password, role }
 *
 * Frontend: UsersPage.bindAddForm() → #addUserForm submit
 * Returns new user object (shape matches DB.users[])
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth('admin');

$ct   = $_SERVER['CONTENT_TYPE'] ?? '';
$body = str_contains($ct, 'application/json') ? jsonBody() : $_POST;

// Frontend sends: userName, userEmail, userRole, userPassword
$name     = trim((string) ($body['full_name'] ?? $body['userName']     ?? ''));
$email    = trim((string) ($body['email']     ?? $body['userEmail']    ?? ''));
$password = trim((string) ($body['password']  ?? $body['userPassword'] ?? ''));
$role     = trim((string) ($body['role']      ?? $body['userRole']     ?? 'student'));

// ── Validate ──
$errors = validate(
    compact('name', 'email', 'password', 'role'),
    [
        'name'     => 'required|max:120',
        'email'    => 'required|email|max:180',
        'password' => 'required|min:4|max:100',
        'role'     => 'required|in:admin,student',
    ]
);
if ($errors) jsonError(implode(' ', $errors), 422);

try {
    // ── Email uniqueness ──
    $dup = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $dup->execute([$email]);
    if ($dup->fetch()) jsonError('A user with this email already exists.', 409);

    $initials = makeInitials($name);
    $color    = randomColor();
    $hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = db()->prepare(
        'INSERT INTO users (full_name, email, password, role, status, initials, color)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $hash, $role, 'active', $initials, $color]);
    $newId = (int) db()->lastInsertId();

    logActivity('user', "New {$role} registered: <strong>{$name}</strong>", '#7c3aed');

} catch (Throwable $e) {
    error_log('add_user error: ' . $e->getMessage());
    jsonError('Failed to add user.', 500);
}

jsonSuccess([
    'id'           => $newId,
    'name'         => $name,
    'email'        => $email,
    'role'         => $role,
    'status'       => 'active',
    'joinDate'     => date('Y-m-d'),
    'initials'     => $initials,
    'color'        => $color,
    'borrowedCount' => 0,
], "User {$name} added successfully.", 201);
