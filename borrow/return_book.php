<?php
/**
 * LIBRARIUM — Return Book Endpoint
 * borrow/return_book.php
 *
 * POST /borrow/return_book.php
 * Body: { id }   ← borrow record id
 *
 * Frontend: BorrowPage.processReturn() → #confirmReturnBtn click
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth();

$ct   = $_SERVER['CONTENT_TYPE'] ?? '';
$body = str_contains($ct, 'application/json') ? jsonBody() : $_POST;
$id   = (int) ($body['id'] ?? 0);

if ($id <= 0) jsonError('Invalid borrow record ID.', 400);

try {
    $pdo = db();

    // ── Fetch the borrow record ──
    $stmt = $pdo->prepare(
        'SELECT bb.*, b.title AS book_title, b.id AS bid, u.full_name
         FROM borrowed_books bb
         JOIN books b ON b.id = bb.book_id
         JOIN users u ON u.id = bb.user_id
         WHERE bb.id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $record = $stmt->fetch();

    if (!$record)                       jsonError('Borrow record not found.', 404);
    if ($record['return_date'] !== null) jsonError('This book has already been returned.', 409);

    // ── SECURITY: ownership check ──
    // A student may only return a book that THEY borrowed. Without this
    // check, any logged-in student could pass an arbitrary borrow record
    // id and mark another student's book as returned (IDOR).
    $me = currentUser();
    if ($me['role'] === 'student' && (int) $record['user_id'] !== $me['id']) {
        jsonError('You can only return books that you borrowed.', 403);
    }

    // ── Transaction: mark returned + increment availability ──
    $pdo->beginTransaction();

    $today = date('Y-m-d');

    $upd = $pdo->prepare(
        "UPDATE borrowed_books
         SET return_date = ?, status = 'returned'
         WHERE id = ?"
    );
    $upd->execute([$today, $id]);

    $inc = $pdo->prepare('UPDATE books SET available = available + 1 WHERE id = ? AND available < copies');
    $inc->execute([$record['bid']]);

    $pdo->commit();

    // ── Log activity ──
    logActivity(
        'return',
        "<strong>{$record['full_name']}</strong> returned <strong>{$record['book_title']}</strong>",
        '#16a34a'
    );

} catch (Throwable $e) {
    $pdo->inTransaction() && $pdo->rollBack();
    error_log('return_book error: ' . $e->getMessage());
    jsonError('Failed to process return.', 500);
}

// ── Return updated record shape ──
jsonSuccess([
    'id'         => $id,
    'bookId'     => (int) $record['book_id'],
    'userId'     => (int) $record['user_id'],
    'borrowDate' => $record['borrow_date'],
    'dueDate'    => $record['due_date'],
    'returnDate' => $today,
    'status'     => 'returned',
], "Book \"{$record['book_title']}\" returned successfully.");
