<?php
/**
 * auth.php — Session management & authentication helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
    ]);
}

require_once __DIR__ . '/db.php';

// ----------------------------------------------------------------
// Session helpers
// ----------------------------------------------------------------

function is_logged_in(): bool {
    return isset($_SESSION['user_id'], $_SESSION['user_type']);
}

function require_login(string $type = ''): void {
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
    if ($type && $_SESSION['user_type'] !== $type) {
        header('Location: /login.php?error=unauthorized');
        exit;
    }
}

function require_admin(): void { require_login('admin'); }
function require_student(): void { require_login('student'); }

function current_user(): array {
    return [
        'id'        => $_SESSION['user_id']   ?? null,
        'name'      => $_SESSION['user_name'] ?? 'Guest',
        'email'     => $_SESSION['user_email'] ?? '',
        'type'      => $_SESSION['user_type'] ?? '',
        'role'      => $_SESSION['user_role'] ?? '',
    ];
}

// ----------------------------------------------------------------
// Login
// ----------------------------------------------------------------

function login_admin(string $email, string $password): array {
    $db = get_db();
    $stmt = $db->prepare('SELECT id, full_name, email, password_hash, role FROM admins WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']    = $admin['id'];
    $_SESSION['user_name']  = $admin['full_name'];
    $_SESSION['user_email'] = $admin['email'];
    $_SESSION['user_type']  = 'admin';
    $_SESSION['user_role']  = $admin['role'];

    log_activity('admin', $admin['id'], 'login', 'Admin logged in');
    return ['success' => true];
}

function login_student(string $email, string $password): array {
    $db = get_db();
    $stmt = $db->prepare('SELECT id, full_name, email, password_hash, student_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']         = $user['id'];
    $_SESSION['user_name']       = $user['full_name'];
    $_SESSION['user_email']      = $user['email'];
    $_SESSION['user_type']       = 'student';
    $_SESSION['user_student_id'] = $user['student_id'];

    log_activity('student', $user['id'], 'login', 'Student logged in');
    return ['success' => true];
}

// ----------------------------------------------------------------
// Registration
// ----------------------------------------------------------------

function register_student(array $data): array {
    $db = get_db();

    // Check duplicate email
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? OR student_id = ? LIMIT 1');
    $stmt->execute([$data['email'], $data['student_id']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email or Student ID already registered.'];
    }

    $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $db->prepare('INSERT INTO users (full_name, email, password_hash, student_id, phone) VALUES (?,?,?,?,?)');
    $stmt->execute([$data['full_name'], $data['email'], $hash, $data['student_id'], $data['phone'] ?? null]);

    return ['success' => true, 'message' => 'Registration successful! You can now log in.'];
}

// ----------------------------------------------------------------
// Logout
// ----------------------------------------------------------------

function logout(): void {
    if (is_logged_in()) {
        $u = current_user();
        log_activity($u['type'], $u['id'], 'logout', 'User logged out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ----------------------------------------------------------------
// Activity log
// ----------------------------------------------------------------

function log_activity(string $actor_type, int $actor_id, string $action, string $description = ''): void {
    try {
        $db = get_db();
        $stmt = $db->prepare('INSERT INTO activity_log (actor_type, actor_id, action, description) VALUES (?,?,?,?)');
        $stmt->execute([$actor_type, $actor_id, $action, $description]);
    } catch (Throwable $e) {
        // Non-fatal — silently fail logging
    }
}
