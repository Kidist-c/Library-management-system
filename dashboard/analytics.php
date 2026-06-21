<?php
/**
 * LIBRARIUM — Analytics Endpoint
 * dashboard/analytics.php
 *
 * GET /dashboard/analytics.php
 *
 * Returns all data the analytics.html page needs:
 * - Monthly borrow/return counts (12 months)
 * - Genre distribution
 * - Daily sparkline (last 30 days)
 * - Heatmap data (last 48 weeks)
 * - Top borrowed books
 * - Most active students
 * - KPI numbers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_check.php';

setCorsHeaders();
requireMethod('GET');
requireAuth('admin');   // SECURITY: analytics (topStudents, system-wide borrow trends)
                        // is admin/librarian-only data — a student must never see
                        // other students' activity or library-wide transaction history.

try {
    $pdo = db();

    // ── KPI Numbers ──────────────────────────────────────────
    $thisMonthBorrows = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowed_books
         WHERE MONTH(borrow_date) = MONTH(CURDATE())
           AND YEAR(borrow_date)  = YEAR(CURDATE())"
    )->fetchColumn();

    $totalBorrows   = (int) $pdo->query("SELECT COUNT(*) FROM borrowed_books")->fetchColumn();
    $totalReturned  = (int) $pdo->query("SELECT COUNT(*) FROM borrowed_books WHERE return_date IS NOT NULL")->fetchColumn();
    $onTimeReturns  = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowed_books
         WHERE return_date IS NOT NULL AND return_date <= due_date"
    )->fetchColumn();
    $onTimeRate     = $totalReturned > 0 ? round(($onTimeReturns / $totalReturned) * 100) : 0;

    $activeMembers  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'")->fetchColumn();

    // Avg borrow duration (days)
    $avgDuration = (float) $pdo->query(
        "SELECT AVG(DATEDIFF(COALESCE(return_date, CURDATE()), borrow_date))
         FROM borrowed_books"
    )->fetchColumn();
    $avgDuration = round($avgDuration);

    // ── Monthly Borrows + Returns (last 12 months) ───────────
    $monthlyStmt = $pdo->query(
        "SELECT
            DATE_FORMAT(borrow_date, '%b') AS month,
            MONTH(borrow_date)             AS month_num,
            YEAR(borrow_date)              AS year_num,
            COUNT(*)                       AS borrows,
            SUM(CASE WHEN return_date IS NOT NULL THEN 1 ELSE 0 END) AS returns
         FROM borrowed_books
         WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
         GROUP BY year_num, month_num, month
         ORDER BY year_num ASC, month_num ASC"
    );
    $monthlyRaw = $monthlyStmt->fetchAll();

    // Fill any missing months with zeros
    $monthlyBorrows = [];
    $monthlyReturns = [];
    $monthLabels    = [];
    // Build last-12-month labels
    for ($i = 11; $i >= 0; $i--) {
        $dt    = new DateTime("first day of -{$i} month");
        $key   = $dt->format('Y-n');
        $label = $dt->format('M');
        $monthLabels[$key] = $label;
    }
    $dataByKey = [];
    foreach ($monthlyRaw as $row) {
        $dataByKey[$row['year_num'] . '-' . (int)$row['month_num']] = $row;
    }
    foreach ($monthLabels as $key => $label) {
        $monthlyBorrows[] = isset($dataByKey[$key]) ? (int)$dataByKey[$key]['borrows'] : 0;
        $monthlyReturns[] = isset($dataByKey[$key]) ? (int)$dataByKey[$key]['returns'] : 0;
    }
    $months = array_values($monthLabels);

    // ── Genre Distribution (donut) ────────────────────────────
    $genreStmt = $pdo->query(
        "SELECT genre, COUNT(*) AS count FROM books GROUP BY genre ORDER BY count DESC"
    );
    $genreColors = [
        'Fiction'    => '#4f6ef7', 'Technology' => '#16a34a',
        'Sci-Fi'     => '#7c3aed', 'Dystopia'   => '#dc2626',
        'Self-Help'  => '#d97706', 'Business'   => '#0284c7',
        'History'    => '#a78bfa', 'Biography'  => '#db2777',
        'Science'    => '#38bdf8', 'Non-Fiction' => '#f97316',
    ];
    $genres = array_map(function ($row) use ($genreColors): array {
        return [
            'label' => $row['genre'],
            'count' => (int) $row['count'],
            'color' => $genreColors[$row['genre']] ?? '#4f6ef7',
        ];
    }, $genreStmt->fetchAll());

    // ── Daily Sparkline — last 30 days ─────────────────────────
    $sparkStmt = $pdo->query(
        "SELECT DATE(borrow_date) AS day, COUNT(*) AS count
         FROM borrowed_books
         WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
         GROUP BY day ORDER BY day ASC"
    );
    $sparkRaw = $sparkStmt->fetchAll();
    // Fill all 30 days
    $sparkMap = [];
    foreach ($sparkRaw as $row) $sparkMap[$row['day']] = (int)$row['count'];
    $sparkline = [];
    for ($i = 29; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} days"));
        $sparkline[] = $sparkMap[$day] ?? 0;
    }

    // ── Heatmap — monthly borrow density (last 48 months) ────
    $heatStmt = $pdo->query(
        "SELECT YEAR(borrow_date) AS yr, MONTH(borrow_date) AS mo, COUNT(*) AS cnt
         FROM borrowed_books
         WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 4 YEAR)
         GROUP BY yr, mo"
    );
    $heatRaw = $heatStmt->fetchAll();
    $heatMap = [];
    foreach ($heatRaw as $row) {
        $heatMap[$row['yr'] . '-' . str_pad($row['mo'], 2, '0', STR_PAD_LEFT)] = (int)$row['cnt'];
    }
    $heatmapData = [];
    for ($i = 47; $i >= 0; $i--) {
        $dt  = new DateTime("first day of -{$i} month");
        $key = $dt->format('Y-m');
        $heatmapData[] = $heatMap[$key] ?? 0;
    }

    // ── Top 6 Borrowed Books ──────────────────────────────────
    $topBooksStmt = $pdo->query(
        "SELECT b.id, b.title, b.author, b.cover_emoji AS cover,
                b.copies, b.available,
                COUNT(bb.id) AS borrowCount
         FROM books b
         LEFT JOIN borrowed_books bb ON bb.book_id = b.id
         GROUP BY b.id
         ORDER BY borrowCount DESC, (b.copies - b.available) DESC
         LIMIT 6"
    );
    $topBooks = array_map(function ($b): array {
        $b['id'] = (int)$b['id']; $b['copies'] = (int)$b['copies'];
        $b['available'] = (int)$b['available']; $b['borrowCount'] = (int)$b['borrowCount'];
        return $b;
    }, $topBooksStmt->fetchAll());

    // ── Top 6 Most Active Students ────────────────────────────
    $topStudentsStmt = $pdo->query(
        "SELECT u.id, u.full_name AS name, u.initials, u.color,
                COUNT(bb.id) AS count
         FROM users u
         LEFT JOIN borrowed_books bb ON bb.user_id = u.id
         WHERE u.role = 'student'
         GROUP BY u.id
         ORDER BY count DESC
         LIMIT 6"
    );
    $topStudents = array_map(function ($u): array {
        $u['id'] = (int)$u['id']; $u['count'] = (int)$u['count'];
        return $u;
    }, $topStudentsStmt->fetchAll());

} catch (Throwable $e) {
    error_log('analytics error: ' . $e->getMessage());
    jsonError('Failed to load analytics data.', 500);
}

jsonSuccess([
    // KPIs
    'thisMonthBorrows' => $thisMonthBorrows,
    'onTimeRate'       => $onTimeRate,
    'activeMembers'    => $activeMembers,
    'avgDuration'      => $avgDuration,
    // Charts
    'months'           => $months,
    'monthlyBorrows'   => $monthlyBorrows,
    'monthlyReturns'   => $monthlyReturns,
    'genres'           => $genres,
    'sparkline'        => $sparkline,
    'heatmapData'      => $heatmapData,
    // Lists
    'topBooks'         => $topBooks,
    'topStudents'      => $topStudents,
]);
