<?php
/**
 * LIBRARIUM — Edit Book Endpoint
 * books/edit_book.php
 *
 * POST /books/edit_book.php
 * Body: { id, title, author, isbn, genre, year, copies }
 *
 * Frontend: BooksPage.bindEditForm() → submit #editBookForm
 * Recalculates available copies by applying the diff between
 * old and new total copies — mirrors frontend logic exactly.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth('admin');

// ── Read body ──
$ct = $_SERVER['CONTENT_TYPE'] ?? '';
$body = str_contains($ct, 'application/json') ? jsonBody() : $_POST;

$id     = (int) ($body['id']     ?? 0);
$title  = trim((string) ($body['title']  ?? ''));
$author = trim((string) ($body['author'] ?? ''));
$isbn   = trim((string) ($body['isbn']   ?? ''));
$genre  = trim((string) ($body['genre']  ?? ''));
$year   = trim((string) ($body['year']   ?? ''));
$copies = trim((string) ($body['copies'] ?? ''));

// ── Validate ──
if ($id <= 0) jsonError('Invalid book ID.', 400);

$errors = validate(
    compact('title', 'author', 'isbn', 'genre', 'year', 'copies'),
    [
        'title'  => 'required|max:255',
        'author' => 'required|max:180',
        'isbn'   => 'required|max:25',
        'genre'  => 'required|max:80',
        'year'   => 'required|numeric|year',
        'copies' => 'required|numeric|min_val:1',
    ]
);
if ($errors) jsonError(implode(' ', $errors), 422);

try {
    // ── Fetch existing book ──
    $existing = db()->prepare('SELECT * FROM books WHERE id = ? LIMIT 1');
    $existing->execute([$id]);
    $book = $existing->fetch();
    if (!$book) jsonError('Book not found.', 404);

    // ── ISBN uniqueness (excluding self) ──
    $dupCheck = db()->prepare('SELECT id FROM books WHERE isbn = ? AND id != ? LIMIT 1');
    $dupCheck->execute([$isbn, $id]);
    if ($dupCheck->fetch()) jsonError('Another book already uses this ISBN.', 409);

    // ── Recalculate available (mirror frontend diff logic) ──
    $oldCopies    = (int) $book['copies'];
    $newCopies    = (int) $copies;
    $diff         = $newCopies - $oldCopies;
    $newAvailable = max(0, (int) $book['available'] + $diff);

    // ── Update ──
    $stmt = db()->prepare(
        'UPDATE books
         SET title = ?, author = ?, isbn = ?, genre = ?, year = ?,
             copies = ?, available = ?
         WHERE id = ?'
    );
    $stmt->execute([$title, $author, $isbn, $genre, (int) $year, $newCopies, $newAvailable, $id]);

} catch (Throwable $e) {
    error_log('edit_book error: ' . $e->getMessage());
    jsonError('Failed to update book.', 500);
}

jsonSuccess([
    'id'        => $id,
    'title'     => $title,
    'author'    => $author,
    'isbn'      => $isbn,
    'genre'     => $genre,
    'year'      => (int) $year,
    'copies'    => $newCopies,
    'available' => $newAvailable,
    'cover'     => $book['cover_emoji'],
], 'Book updated successfully.');
