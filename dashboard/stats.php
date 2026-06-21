<?php
/**
 * LIBRARIUM — Dashboard Statistics Endpoint
 * dashboard/stats.php
 *
 * GET /dashboard/stats.php
 *
 * Called by DashboardPage.renderStats() and the welcome banner.
 * Returns all numbers the dashboard needs in ONE request.
 *
 * Response shape:
 * {
 *   totalBooks, availableBooks, borrowedBooks, overdueBooks,
 *   totalMembers, activeMembers,
 *   recentBorrows: [...],    ← last 5, for "Recent Borrows" card
 *   topBooks:      [...],    ← top 5 by borrow count
 *   activities:    [...],    ← last 7 activity log entries
 *   collectionUsagePct, activeMemberPct, returnRatePct
 * }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');
requireAuth();

$me = currentUser();

try {
    $pdo = db();

    // ── Core counts ──
    $totalBooks     = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
    $totalCopies    = (int) $pdo->query('SELECT SUM(copies) FROM books')->fetchColumn();
    $availableCopies = (int) $pdo->query('SELECT SUM(available) FROM books')->fetchColumn();
    $borrowedBooks  = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowed_books WHERE return_date IS NULL"
    )->fetchColumn();
    $overdueBooks   = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowed_books WHERE status = 'overdue' AND return_date IS NULL"
    )->fetchColumn();
    $totalMembers   = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'student'"
    )->fetchColumn();
    $activeMembers  = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'"
    )->fetchColumn();
    $totalReturned  = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowed_books WHERE return_date IS NOT NULL"
    )->fetchColumn();
    $totalBorrows   = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowed_books"
    )->fetchColumn();

    // ── Recent borrows (last 5) ──
    // SECURITY: for a student this must only ever contain THEIR OWN
    // records — showing other students' borrow activity here would be
    // the same "system-wide transaction history" leak as the old
    // borrowed_books.php endpoint, just surfaced on the dashboard instead.
    $recentSql = 'SELECT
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
         JOIN users u ON u.id = bb.user_id';
    if ($me['role'] === 'student') {
        $recentSql .= ' WHERE bb.user_id = ' . (int) $me['id'];
    }
    $recentSql  .= ' ORDER BY bb.id DESC LIMIT 5';
    $recentStmt  = $pdo->query($recentSql);
    $recentBorrows = $recentStmt->fetchAll();

    // ── Top 5 most borrowed books ──
    $topStmt = $pdo->query(
        'SELECT
            b.id,
            b.title,
            b.author,
            b.copies,
            b.available,
            b.cover_emoji AS cover,
            COUNT(bb.id)  AS borrowCount
         FROM books b
         LEFT JOIN borrowed_books bb ON bb.book_id = b.id
         GROUP BY b.id
         ORDER BY borrowCount DESC, (b.copies - b.available) DESC
         LIMIT 5'
    );
    $topBooks = $topStmt->fetchAll();

    // ── Activity feed (last 7) ──
    // SECURITY: activity_log is a global, free-text log (no user_id
    // column), and entries name other students/admins by name
    // (e.g. "Jane borrowed The Hobbit"). It is system-wide transaction
    // history and must not be shown to students — only to admins.
    if ($me['role'] === 'admin') {
        $actStmt = $pdo->query(
            'SELECT type, text, color,
                    CASE
                        WHEN created_at >= NOW() - INTERVAL 1 MINUTE   THEN "just now"
                        WHEN created_at >= NOW() - INTERVAL 60 MINUTE  THEN CONCAT(TIMESTAMPDIFF(MINUTE, created_at, NOW()), " minutes ago")
                        WHEN created_at >= NOW() - INTERVAL 24 HOUR    THEN CONCAT(TIMESTAMPDIFF(HOUR,   created_at, NOW()), " hours ago")
                        ELSE "Yesterday"
                    END AS time
             FROM activity_log
             ORDER BY created_at DESC
             LIMIT 7'
        );
        $activities = $actStmt->fetchAll();
    } else {
        $activities = [];
    }

    // ── Computed percentages for progress bars ──
    $collectionUsagePct = $totalCopies > 0
        ? round((($totalCopies - $availableCopies) / $totalCopies) * 100)
        : 0;
    $activeMemberPct = $totalMembers > 0
        ? round(($activeMembers / $totalMembers) * 100)
        : 0;
    $returnRatePct = $totalBorrows > 0
        ? round(($totalReturned / $totalBorrows) * 100)
        : 100;

    // ── Cast types ──
    $recentBorrows = array_map(function ($r) {
        $r['id'] = (int)$r['id']; $r['userId'] = (int)$r['userId']; $r['bookId'] = (int)$r['bookId'];
        return $r;
    }, $recentBorrows);
    $topBooks = array_map(function ($b) {
        $b['id'] = (int)$b['id']; $b['copies'] = (int)$b['copies'];
        $b['available'] = (int)$b['available']; $b['borrowCount'] = (int)$b['borrowCount'];
        return $b;
    }, $topBooks);

} catch (Throwable $e) {
    error_log('dashboard stats error: ' . $e->getMessage());
    jsonError('Failed to load dashboard statistics.', 500);
}

jsonSuccess([
    // Stat cards — match frontend statTotalBooks, statAvailable, etc.
    'totalBooks'     => $totalBooks,
    'availableBooks' => $availableCopies,
    'borrowedBooks'  => $borrowedBooks,
    'overdueBooks'   => $overdueBooks,
    'totalMembers'   => $totalMembers,
    'activeMembers'  => $activeMembers,
    // Cards data
    'recentBorrows'  => $recentBorrows,
    'topBooks'       => $topBooks,
    'activities'     => $activities,
    // Progress bars
    'collectionUsagePct' => $collectionUsagePct,
    'activeMemberPct'    => $activeMemberPct,
    'returnRatePct'      => $returnRatePct,
]);
