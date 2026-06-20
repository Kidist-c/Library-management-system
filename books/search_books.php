<?php
/**
 * LIBRARIUM — Advanced Book Search Endpoint
 * books/search_books.php
 *
 * GET /books/search_books.php
 * GET /books/search_books.php?q=gatsby&genre=Fiction&availability=available&sort=popular
 *
 * Powers search.html's SearchPage.doSearch()
 * Returns full book objects + borrow stats for the detail modal.
 *
 * Extra fields vs fetch_books.php:
 *   - borrowCount   (total times ever borrowed)
 *   - currentBorrows (currently out)
 *   - borrowPct     (% of copies borrowed right now)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');
requireAuth();

$q      = get('q',            get('search', ''));
$genre  = get('genre',        'all');
$avail  = get('availability', get('status', 'all'));
$sort   = get('sort',         'title');
$dir    = strtoupper(get('dir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
$tab    = get('tab',          'all');   // all | available | fiction | tech | scifi

// Sort map
$sortMap = [
    'title'      => 'b.title',
    'title-desc' => 'b.title',
    'author'     => 'b.author',
    'year-desc'  => 'b.year',
    'year-asc'   => 'b.year',
    'popular'    => 'borrowCount',
];
$orderBy = $sortMap[$sort] ?? 'b.title';
// Override direction for compound sort keys
if ($sort === 'title-desc')  { $orderBy = 'b.title';  $dir = 'DESC'; }
if ($sort === 'year-desc')   { $orderBy = 'b.year';   $dir = 'DESC'; }
if ($sort === 'year-asc')    { $orderBy = 'b.year';   $dir = 'ASC'; }
if ($sort === 'popular')     { $dir = 'DESC'; }

$where  = ['1=1'];
$params = [];

// Full text search across 4 columns
if ($q !== '') {
    $like     = '%' . $q . '%';
    $where[]  = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.genre LIKE ?)';
    $params   = array_merge($params, [$like, $like, $like, $like]);
}

// Genre filter
if ($genre !== '' && $genre !== 'all') {
    $where[]  = 'b.genre = ?';
    $params[] = $genre;
}

// Availability filter
if ($avail === 'available')   $where[] = 'b.available > 0';
if ($avail === 'unavailable') $where[] = 'b.available = 0';

// Tab shortcut filters (mirrors SearchPage tab logic)
switch ($tab) {
    case 'available': $where[] = 'b.available > 0'; break;
    case 'fiction':   $where[] = "b.genre = 'Fiction'"; break;
    case 'tech':      $where[] = "b.genre = 'Technology'"; break;
    case 'scifi':     $where[] = "b.genre IN ('Sci-Fi','Dystopia')"; break;
}

$sql = sprintf(
    "SELECT
        b.id,
        b.title,
        b.author,
        b.isbn,
        b.genre,
        b.year,
        b.copies,
        b.available,
        b.cover_emoji                                       AS cover,
        COUNT(bb.id)                                        AS borrowCount,
        SUM(CASE WHEN bb.return_date IS NULL THEN 1 ELSE 0 END) AS currentBorrows,
        ROUND(
            (SUM(CASE WHEN bb.return_date IS NULL THEN 1 ELSE 0 END) / b.copies) * 100
        )                                                   AS borrowPct
     FROM books b
     LEFT JOIN borrowed_books bb ON bb.book_id = b.id
     WHERE %s
     GROUP BY b.id
     ORDER BY %s %s",
    implode(' AND ', $where),
    $orderBy,
    $dir
);

try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('search_books error: ' . $e->getMessage());
    jsonError('Search failed.', 500);
}

$books = array_map(function (array $b): array {
    $b['id']             = (int)    $b['id'];
    $b['year']           = (int)    $b['year'];
    $b['copies']         = (int)    $b['copies'];
    $b['available']      = (int)    $b['available'];
    $b['borrowCount']    = (int)    $b['borrowCount'];
    $b['currentBorrows'] = (int)    $b['currentBorrows'];
    $b['borrowPct']      = (int)   ($b['borrowPct'] ?? 0);
    return $b;
}, $books);

jsonSuccess($books);
