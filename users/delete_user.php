<?php
/**
 * LIBRARIUM — Delete User Endpoint
 * users/delete_user.php
 *
 * POST /users/delete_user.php
 * Body: { id }
 *
 * Frontend: UsersPage.deleteUser() → confirm modal → POST
 * Refuses deletion of the root admin (id=1) and users
 * with active borrows.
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
$id   = (int) ($body['id'] ?? 0);

if ($id <= 0) jsonError('Invalid user ID.', 400);

// Protect root admin
if ($id === 1) jsonError('Cannot delete the primary administrator account.', 403);

// Protect logged-in user from self-deletion
if ($id === (currentUser())['id']) {
    jsonError('You cannot delete your own account.', 403);
}

try {
    $user = db()->prepare('SELECT id, full_name FROM users WHERE id = ? LIMIT 1');
    $user->execute([$id]);
    $row = $user->fetch();
    if (!$row) jsonError('User not found.', 404);

    // Block if user has unreturned books
    $active = db()->prepare(
        "SELECT COUNT(*) FROM borrowed_books
         WHERE user_id = ? AND return_date IS NULL"
    );
    $active->execute([$id]);
    if ((int) $active->fetchColumn() > 0) {
        jsonError('Cannot delete user with unreturned books. Resolve borrows first.', 409);
    }

    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);

} catch (Throwable $e) {
    error_log('delete_user error: ' . $e->getMessage());
    jsonError('Failed to delete user.', 500);
}

jsonSuccess(null, "User \"{$row['full_name']}\" deleted.");
