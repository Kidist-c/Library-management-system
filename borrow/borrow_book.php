<?php
/**
 * LIBRARIUM — Borrow Book Endpoint
 * borrow/borrow_book.php
 *
 * POST /borrow/borrow_book.php
 * Body: { book_id, user_id, due_date }
 *
 * Frontend: BorrowPage.bindBorrowForm() → submit #borrowForm
 *
 * Returns the new borrow record in the shape frontend expects:
 * { id, bookId, userId, borrowDate, dueDate, returnDate, status }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth();   // any logged-in user (role enforced below)

$ct   = $_SERVER['CONTENT_TYPE'] ?? '';
$body = str_contains($ct, 'application/json') ? jsonBody() : $_POST;

$bookId  = (int)   ($body['book_id']  ?? $body['bookId']  ?? 0);
$dueDate = trim((string) ($body['due_date'] ?? $body['dueDate'] ?? ''));

// ── SECURITY: who is the book being issued to? ──
// A student can ONLY ever issue a book to themselves — the user_id
// supplied by the client is NEVER trusted for students, regardless
// of what the request body contains. This closes the IDOR that let
// any logged-in student borrow on behalf of another student by
// editing the "Choose Student" field/value before submitting.
$me = currentUser();
if ($me['role'] === 'student') {
    $userId = $me['id'];
} else {
    // Admin/librarian flow: still allowed to issue to a chosen student.
    $userId = (int) ($body['user_id'] ?? $body['userId'] ?? 0);
}

// ── Validate ──
if ($bookId <= 0) jsonError('Invalid book ID.',    400);
if ($userId <= 0) jsonError('Invalid student ID.', 400);

$errors = validate(['due_date' => $dueDate], ['due_date' => 'required']);
if ($errors) jsonError('Due date is required.', 422);

// Ensure due date is in the future
if ($dueDate <= date('Y-m-d')) {
    jsonError('Due date must be a future date.', 422);
}

try {
    $pdo = db();

    // ── Verify book exists and is available ──
    $bookStmt = $pdo->prepare('SELECT id, title, available FROM books WHERE id = ? FOR UPDATE');
    $bookStmt->execute([$bookId]);
    $book = $bookStmt->fetch();
    if (!$book)                    jsonError('Book not found.', 404);
    if ((int)$book['available'] < 1) jsonError('No copies available for this book.', 409);

    // ── Verify student exists and is active ──
    $userStmt = $pdo->prepare(
        "SELECT id, full_name, status FROM users WHERE id = ? AND role = 'student' LIMIT 1"
    );
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    if (!$user)                        jsonError('Student not found.', 404);
    if ($user['status'] !== 'active')  jsonError('Student account is not active.', 403);

    // ── Check student has no overdue books (optional policy) ──
    $overdueCheck = $pdo->prepare(
        "SELECT COUNT(*) FROM borrowed_books
         WHERE user_id = ? AND status = 'overdue'"
    );
    $overdueCheck->execute([$userId]);
    if ((int) $overdueCheck->fetchColumn() > 0) {
        jsonError('This student has overdue books. Please resolve them before issuing new ones.', 409);
    }

    // ── Run transaction ──
    $pdo->beginTransaction();

    $today  = date('Y-m-d');
    $status = calcBorrowStatus($dueDate, null);   // 'active' or 'due-soon'

    // Insert borrow record
    $ins = $pdo->prepare(
        'INSERT INTO borrowed_books (user_id, book_id, borrow_date, due_date, status)
         VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([$userId, $bookId, $today, $dueDate, $status]);
    $newId = (int) $pdo->lastInsertId();

    // Decrement available copies
    $upd = $pdo->prepare('UPDATE books SET available = available - 1 WHERE id = ? AND available > 0');
    $upd->execute([$bookId]);

    $pdo->commit();

    // ── Log activity ──
    logActivity(
        'borrow',
        "<strong>{$user['full_name']}</strong> borrowed <strong>{$book['title']}</strong>",
        '#4f6ef7'
    );

} catch (Throwable $e) {
    $pdo->inTransaction() && $pdo->rollBack();
    error_log('borrow_book error: ' . $e->getMessage());
    jsonError('Failed to process borrow. Please try again.', 500);
}

// ── Respond with new borrow record (matches frontend shape) ──
jsonSuccess([
    'id'         => $newId,
    'bookId'     => $bookId,
    'userId'     => $userId,
    'borrowDate' => $today,
    'dueDate'    => $dueDate,
    'returnDate' => null,
    'status'     => $status,
], "Book \"{$book['title']}\" issued to {$user['full_name']}.", 201);
