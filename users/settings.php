<?php
/**
 * LIBRARIUM — Settings Endpoint
 * users/settings.php
 *
 * POST /users/settings.php
 * Body: { action: 'update_profile' | 'change_password', ...fields }
 *
 * Actions:
 *   update_profile  → { full_name, email, job_title }
 *   change_password → { current_password, new_password, confirm_password }
 *
 * Frontend: settings.html #saveSettingsBtn / #updatePasswordBtn
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth();

$ct     = $_SERVER['CONTENT_TYPE'] ?? '';
$body   = str_contains($ct, 'application/json') ? jsonBody() : $_POST;
$action = trim((string) ($body['action'] ?? 'update_profile'));
$userId = currentUser()['id'];

// ── UPDATE PROFILE ──────────────────────────────────────────
if ($action === 'update_profile') {
    $name  = trim((string) ($body['full_name'] ?? ''));
    $email = trim((string) ($body['email']     ?? ''));

    $errors = validate(
        compact('name', 'email'),
        ['name' => 'required|max:120', 'email' => 'required|email|max:180']
    );
    if ($errors) jsonError(implode(' ', $errors), 422);

    try {
        // Email uniqueness excluding self
        $dup = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $dup->execute([$email, $userId]);
        if ($dup->fetch()) jsonError('Email already in use.', 409);

        $initials = makeInitials($name);
        db()->prepare(
            'UPDATE users SET full_name = ?, email = ?, initials = ? WHERE id = ?'
        )->execute([$name, $email, $initials, $userId]);

        // Refresh session
        $_SESSION['user_name']     = $name;
        $_SESSION['user_email']    = $email;
        $_SESSION['user_initials'] = $initials;

    } catch (Throwable $e) {
        error_log('settings update_profile: ' . $e->getMessage());
        jsonError('Failed to update profile.', 500);
    }

    jsonSuccess([
        'name'     => $name,
        'email'    => $email,
        'initials' => $initials,
    ], 'Profile updated successfully.');
}

// ── CHANGE PASSWORD ─────────────────────────────────────────
if ($action === 'change_password') {
    $currentPw  = trim((string) ($body['current_password']  ?? ''));
    $newPw      = trim((string) ($body['new_password']      ?? ''));
    $confirmPw  = trim((string) ($body['confirm_password']  ?? ''));

    $errors = validate(
        ['current_password' => $currentPw, 'new_password' => $newPw],
        ['current_password' => 'required', 'new_password' => 'required|min:4']
    );
    if ($errors) jsonError(implode(' ', $errors), 422);

    if ($newPw !== $confirmPw) {
        jsonError('New passwords do not match.', 422);
    }

    try {
        $stmt = db()->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPw, $user['password'])) {
            jsonError('Current password is incorrect.', 401);
        }

        $hash = password_hash($newPw, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $userId]);

    } catch (Throwable $e) {
        error_log('settings change_password: ' . $e->getMessage());
        jsonError('Failed to update password.', 500);
    }

    jsonSuccess(null, 'Password changed successfully.');
}

// ── SAVE NOTIFICATION PREFERENCES ───────────────────────────
if ($action === 'save_preferences') {
    // Store in session for now (extend to a preferences table later)
    $_SESSION['prefs'] = [
        'overdueAlerts'    => !empty($body['overdueAlerts']),
        'newMemberAlerts'  => !empty($body['newMemberAlerts']),
        'lowStockWarning'  => !empty($body['lowStockWarning']),
        'weeklyReport'     => !empty($body['weeklyReport']),
        'borrowConfirm'    => !empty($body['borrowConfirm']),
    ];
    jsonSuccess($_SESSION['prefs'], 'Preferences saved.');
}

jsonError('Unknown action.', 400);
