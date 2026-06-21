<?php
/**
 * LIBRARIUM — Fetch Borrow Records Endpoint
 * borrow/borrowed_books.php
 *
 * GET /borrow/borrowed_books.php
 * GET /borrow/borrowed_books.php?status=active
 * GET /borrow/borrowed_books.php?search=gatsby
 *
 * Auto-recalculates borrow statuses based on today's date
 * so overdue/due-soon badges are always accurate.
 *
 * Response shape matches frontend DB.borrows[] exactly:
 * { id, bookId, userId, borrowDate, dueDate, returnDate, status }
 *
 * Includes enriched book + user data for table rendering:
 * { bookTitle, bookAuthor, bookCover, userName, userInitials, userColor }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');
requireAuth();

$status = get('status');   // active | overdue | returned | due-soon | ''
$search = get('search');   // book title (students) or book/student name (admin)
$me     = currentUser();

// ── First: update stale statuses in DB ──
// Any active/due-soon record past its due_date becomes overdue
try {
    db()->exec(
        "UPDATE borrowed_books
         SET status = 'overdue'
         WHERE return_date IS NULL
           AND due_date < CURDATE()
           AND status != 'overdue'"
    );
    // active → due-soon when within 3 days
    db()->exec(
        "UPDATE borrowed_books
         SET status = 'due-soon'
         WHERE return_date IS NULL
           AND due_date >= CURDATE()
           AND DATEDIFF(due_date, CURDATE()) <= 3
           AND status = 'active'"
    );
} catch (Throwable) { /* non-fatal */ }

// ── Build query ──
$where  = ['1=1'];
$params = [];

// ── SECURITY: scope to the logged-in student ──
// Students must NEVER see other students' borrow/return records.
// This is enforced server-side (not just hidden in the UI) by forcing
// the user_id filter to the session's own id whenever the caller is
// a student, regardless of any query-string parameters supplied.
if ($me['role'] === 'student') {
    $where[]  = 'bb.user_id = ?';
    $params[] = $me['id'];
}

if ($status !== '' && $status !== 'all') {
    if ($status === 'active') {
        // 'active' tab in frontend shows both active + due-soon
        $where[] = "bb.status IN ('active','due-soon')";
    } else {
        $where[]  = 'bb.status = ?';
        $params[] = $status;
    }
}

if ($search !== '') {
    if ($me['role'] === 'student') {
        // Students may only search within their own records, and only
        // by book title — searching by another student's name would
        // otherwise leak whether that student exists/has borrowed.
        $where[]  = 'b.title LIKE ?';
        $params[] = '%' . $search . '%';
    } else {
        $like     = '%' . $search . '%';
        $where[]  = '(b.title LIKE ? OR u.full_name LIKE ?)';
        $params   = array_merge($params, [$like, $like]);
    }
}

$sql = sprintf(
    'SELECT
        bb.id,
        bb.user_id    AS userId,
        bb.book_id    AS bookId,
        bb.borrow_date AS borrowDate,
        bb.due_date    AS dueDate,
        bb.return_date AS returnDate,
        bb.status,
        b.title        AS bookTitle,
        b.author       AS bookAuthor,
        b.cover_emoji  AS bookCover,
        u.full_name    AS userName,
        u.initials     AS userInitials,
        u.color        AS userColor
     FROM borrowed_books bb
     JOIN books b ON b.id = bb.book_id
     JOIN users u ON u.id = bb.user_id
     WHERE %s
     ORDER BY bb.id DESC',
    implode(' AND ', $where)
);

try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('borrowed_books error: ' . $e->getMessage());
    jsonError('Failed to fetch borrow records.', 500);
}

// ── Cast types ──
$rows = array_map(function (array $r): array {
    $r['id']     = (int) $r['id'];
    $r['userId'] = (int) $r['userId'];
    $r['bookId'] = (int) $r['bookId'];
    return $r;
}, $rows);

jsonSuccess($rows);
