<?php
/**
 * LIBRARIUM — Add Book Endpoint
 * books/add_book.php
 *
 * POST /books/add_book.php
 * Body (JSON or form-data):
 *   { title, author, isbn, genre, year, copies, cover? }
 *
 * Frontend: BooksPage.bindAddForm() → submit #addBookForm
 * On success returns the newly created book object so the
 * frontend can push it into BooksPage.books[] without a re-fetch.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('POST');
requireAuth('admin');   // admin only

// ── Read body ──
$ct = $_SERVER['CONTENT_TYPE'] ?? '';
if (str_contains($ct, 'application/json')) {
    $body = jsonBody();
} else {
    $body = $_POST;
}

$title  = trim((string) ($body['title']  ?? ''));
$author = trim((string) ($body['author'] ?? ''));
$isbn   = trim((string) ($body['isbn']   ?? ''));
$genre  = trim((string) ($body['genre']  ?? ''));
$year   = trim((string) ($body['year']   ?? ''));
$copies = trim((string) ($body['copies'] ?? ''));
$cover  = trim((string) ($body['cover']  ?? '📖'));

// ── Validate ──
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
if ($errors) {
    jsonError(implode(' ', $errors), 422);
}

// ── Check ISBN uniqueness ──
try {
    $check = db()->prepare('SELECT id FROM books WHERE isbn = ? LIMIT 1');
    $check->execute([$isbn]);
    if ($check->fetch()) {
        jsonError('A book with this ISBN already exists.', 409);
    }
} catch (Throwable $e) {
    error_log('add_book ISBN check: ' . $e->getMessage());
    jsonError('Server error.', 500);
}

// ── Insert ──
try {
    $stmt = db()->prepare(
        'INSERT INTO books (title, author, isbn, genre, year, copies, available, cover_emoji)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$title, $author, $isbn, $genre, (int) $year, (int) $copies, (int) $copies, $cover]);
    $newId = (int) db()->lastInsertId();
} catch (Throwable $e) {
    error_log('add_book insert: ' . $e->getMessage());
    jsonError('Failed to add book.', 500);
}

// ── Log activity ──
logActivity('add', "New book added: <strong>{$title}</strong>", '#d97706');

// ── Return the new book (matches frontend book shape) ──
jsonSuccess([
    'id'        => $newId,
    'title'     => $title,
    'author'    => $author,
    'isbn'      => $isbn,
    'genre'     => $genre,
    'year'      => (int) $year,
    'copies'    => (int) $copies,
    'available' => (int) $copies,
    'cover'     => $cover,
], 'Book added successfully.', 201);
