<?php
/**
 * LIBRARIUM — Login Endpoint
 * auth/login.php
 *
 * POST /auth/login.php
 * Body: { email, password, role? }
 *
 * Frontend call (LoginPage.bindForm):
 *   fetch('../../auth/login.php', { method:'POST', body: formData })
 *
 * Response on success:
 *   { success: true, data: { id, name, role, email, initials, color }, message: 'Login successful' }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');

// ── Read input (supports both JSON body and form-data) ──
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (str_contains($contentType, 'application/json')) {
    $body     = jsonBody();
    $email    = trim((string) ($body['email']    ?? ''));
    $password = trim((string) ($body['password'] ?? ''));
    $roleHint = trim((string) ($body['role']     ?? ''));   // 'admin'|'student' — optional hint from tab
} else {
    $email    = post('email');
    $password = post('password');
    $roleHint = post('role');
}

// ── Validate presence ──
$errors = validate(
    ['email' => $email, 'password' => $password],
    ['email' => 'required|email', 'password' => 'required|min:4']
);
if ($errors) {
    jsonError(implode(' ', $errors), 422);
}

// ── Fetch user by email ──
try {
    $stmt = db()->prepare(
        'SELECT id, full_name, email, password, role, status, initials, color
         FROM users
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();
} catch (Throwable $e) {
    error_log('Login DB error: ' . $e->getMessage());
    jsonError('Server error. Please try again.', 500);
}

// ── Verify user exists ──
if (!$user) {
    jsonError('Invalid email or password.', 401);
}

// ── Verify password ──
if (!password_verify($password, $user['password'])) {
    jsonError('Invalid email or password.', 401);
}

// ── Check account status ──
if ($user['status'] !== 'active') {
    jsonError('Your account is ' . $user['status'] . '. Please contact an administrator.', 403);
}

// ── Optional role-tab validation (matches frontend login tabs) ──
if ($roleHint !== '' && $user['role'] !== $roleHint) {
    jsonError("This account is not registered as a {$roleHint}. Please select the correct role.", 403);
}

// ── Regenerate session ID for security ──
session_regenerate_id(true);

// ── Store session data (maps to frontend currentUser shape) ──
$_SESSION['user_id']       = $user['id'];
$_SESSION['user_name']     = $user['full_name'];
$_SESSION['user_role']     = $user['role'];
$_SESSION['user_email']    = $user['email'];
$_SESSION['user_initials'] = $user['initials'];
$_SESSION['user_color']    = $user['color'];
$_SESSION['login_time']    = time();

// ── Respond with user data ──
// Shape matches frontend DB.currentUser exactly
jsonSuccess([
    'id'       => (int)    $user['id'],
    'name'     => $user['full_name'],
    'role'     => $user['role'],
    'email'    => $user['email'],
    'initials' => $user['initials'],
    'color'    => $user['color'],
], 'Login successful.');
