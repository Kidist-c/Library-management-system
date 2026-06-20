<?php
/**
 * LIBRARIUM — Fetch Books Endpoint
 * books/fetch_books.php
 *
 * GET /books/fetch_books.php
 * GET /books/fetch_books.php?search=gatsby
 * GET /books/fetch_books.php?genre=Fiction
 * GET /books/fetch_books.php?status=available
 * GET /books/fetch_books.php?sort=title&dir=asc
 *
 * Response data shape matches frontend DB.books[] exactly:
 * { id, title, author, isbn, genre, year, copies, available, cover }
 *
 * Frontend consumers:
 *  - BooksPage.init()         → full list
 *  - BorrowPage.init()        → available books for select
 *  - SearchPage.doSearch()    → filtered catalog
 *  - DashboardPage.init()     → top books list
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');
requireAuth();   // any logged-in user

// ── Query params ──
$search = get('search');
$genre  = get('genre');
$status = get('status');    // 'available' | 'unavailable' | ''
$sort   = get('sort', 'title');
$dir    = strtoupper(get('dir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

// ── Whitelist sort columns ──
$sortMap = [
    'title'   => 'b.title',
    'author'  => 'b.author',
    'year'    => 'b.year',
    'genre'   => 'b.genre',
    'popular' => '(b.copies - b.available)',
];
$orderBy = $sortMap[$sort] ?? 'b.title';

// ── Build query ──
$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.genre LIKE ?)';
    $like     = '%' . $search . '%';
    $params   = array_merge($params, [$like, $like, $like, $like]);
}

if ($genre !== '' && $genre !== 'all') {
    $where[]  = 'b.genre = ?';
    $params[] = $genre;
}

if ($status === 'available') {
    $where[] = 'b.available > 0';
} elseif ($status === 'unavailable') {
    $where[] = 'b.available = 0';
}

$sql = sprintf(
    'SELECT b.id,
            b.title,
            b.author,
            b.isbn,
            b.genre,
            b.year,
            b.copies,
            b.available,
            b.cover_emoji AS cover
     FROM books b
     WHERE %s
     ORDER BY %s %s',
    implode(' AND ', $where),
    $orderBy,
    $dir
);

try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('fetch_books error: ' . $e->getMessage());
    jsonError('Failed to fetch books.', 500);
}

// ── Cast numeric fields (PDO returns strings) ──
$books = array_map(function (array $b): array {
    $b['id']        = (int) $b['id'];
    $b['year']      = (int) $b['year'];
    $b['copies']    = (int) $b['copies'];
    $b['available'] = (int) $b['available'];
    return $b;
}, $books);

jsonSuccess($books);
