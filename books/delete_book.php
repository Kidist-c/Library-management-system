<?php
/**
 * LIBRARIUM — Delete Book Endpoint
 * books/delete_book.php
 *
 * POST /books/delete_book.php
 * Body: { id }
 *
 * Frontend: BooksPage.deleteBook() → confirm modal → POST
 * Refuses deletion if the book has active/overdue borrows.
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

if ($id <= 0) jsonError('Invalid book ID.', 400);

try {
    // ── Verify book exists ──
    $book = db()->prepare('SELECT id, title FROM books WHERE id = ? LIMIT 1');
    $book->execute([$id]);
    $row = $book->fetch();
    if (!$row) jsonError('Book not found.', 404);

    // ── Block deletion if active borrows exist ──
    $active = db()->prepare(
        "SELECT COUNT(*) FROM borrowed_books
         WHERE book_id = ? AND status IN ('active','due-soon','overdue')"
    );
    $active->execute([$id]);
    if ((int) $active->fetchColumn() > 0) {
        jsonError('Cannot delete a book that is currently borrowed. Return all copies first.', 409);
    }

    // ── Delete (FK cascade removes borrow history) ──
    $del = db()->prepare('DELETE FROM books WHERE id = ?');
    $del->execute([$id]);

    logActivity('delete', "Book removed: <strong>{$row['title']}</strong>", '#dc2626');

} catch (Throwable $e) {
    error_log('delete_book error: ' . $e->getMessage());
    jsonError('Failed to delete book.', 500);
}

jsonSuccess(null, "Book \"{$row['title']}\" removed from the catalog.");
