<?php
/**
 * functions.php — Shared utility functions
 */

require_once __DIR__ . '/db.php';

// ----------------------------------------------------------------
// Sanitization & Escaping
// ----------------------------------------------------------------

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize_input(string $s): string {
    return trim(strip_tags($s));
}

// ----------------------------------------------------------------
// Flash messages
// ----------------------------------------------------------------

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ----------------------------------------------------------------
// Date helpers
// ----------------------------------------------------------------

function due_date_from_today(int $days = 14): string {
    return date('Y-m-d', strtotime("+{$days} days"));
}

function is_overdue(string $due_date): bool {
    return strtotime($due_date) < strtotime('today') ;
}

function days_until_due(string $due_date): int {
    return (int) ceil((strtotime($due_date) - time()) / 86400);
}

function format_date(string $date): string {
    return date('M j, Y', strtotime($date));
}

// ----------------------------------------------------------------
// Books
// ----------------------------------------------------------------

function get_all_books(string $search = '', string $filter = ''): array {
    $db  = get_db();
    $sql = 'SELECT b.*, c.name AS category_name
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE 1=1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
        $like = "%{$search}%";
        $params = array_merge($params, [$like, $like, $like]);
    }

    if ($filter === 'available') {
        $sql .= ' AND b.available_copies > 0';
    } elseif ($filter === 'borrowed') {
        $sql .= ' AND b.available_copies = 0';
    }

    $sql .= ' ORDER BY b.title ASC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_book(int $id): ?array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function add_book(array $data): array {
    $db = get_db();
    $stmt = $db->prepare('INSERT INTO books (title, author, isbn, category_id, publisher, publish_year, total_copies, available_copies, description, location_shelf) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $data['title'], $data['author'], $data['isbn'] ?: null, $data['category_id'] ?: null,
        $data['publisher'] ?: null, $data['publish_year'] ?: null,
        (int)$data['total_copies'], (int)$data['total_copies'],
        $data['description'] ?: null, $data['location_shelf'] ?: null
    ]);
    return ['success' => true, 'id' => $db->lastInsertId()];
}

function update_book(int $id, array $data): array {
    $db = get_db();
    $stmt = $db->prepare('UPDATE books SET title=?, author=?, isbn=?, category_id=?, publisher=?, publish_year=?, total_copies=?, description=?, location_shelf=? WHERE id=?');
    $stmt->execute([
        $data['title'], $data['author'], $data['isbn'] ?: null, $data['category_id'] ?: null,
        $data['publisher'] ?: null, $data['publish_year'] ?: null,
        (int)$data['total_copies'], $data['description'] ?: null,
        $data['location_shelf'] ?: null, $id
    ]);
    return ['success' => true];
}

function delete_book(int $id): array {
    $db = get_db();
    // Check if currently borrowed
    $stmt = $db->prepare("SELECT id FROM borrowed_books WHERE book_id = ? AND status IN ('borrowed','overdue') LIMIT 1");
    $stmt->execute([$id]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Cannot delete — book is currently borrowed.'];
    }
    $db->prepare('DELETE FROM books WHERE id = ?')->execute([$id]);
    return ['success' => true];
}

// ----------------------------------------------------------------
// Borrow / Return
// ----------------------------------------------------------------

function borrow_book(int $user_id, int $book_id, int $admin_id, int $loan_days = 14): array {
    $db = get_db();

    // Check availability
    $stmt = $db->prepare('SELECT available_copies FROM books WHERE id = ? FOR UPDATE');
    $db->beginTransaction();
    try {
        $stmt->execute([$book_id]);
        $book = $stmt->fetch();
        if (!$book || $book['available_copies'] < 1) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Book is not available.'];
        }

        // Check student doesn't already have this book
        $chk = $db->prepare("SELECT id FROM borrowed_books WHERE user_id=? AND book_id=? AND status IN ('borrowed','overdue') LIMIT 1");
        $chk->execute([$user_id, $book_id]);
        if ($chk->fetch()) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Student already has this book.'];
        }

        $borrow_date = date('Y-m-d');
        $due_date    = date('Y-m-d', strtotime("+{$loan_days} days"));

        $ins = $db->prepare('INSERT INTO borrowed_books (user_id, book_id, borrow_date, due_date, status, issued_by) VALUES (?,?,?,?,?,?)');
        $ins->execute([$user_id, $book_id, $borrow_date, $due_date, 'borrowed', $admin_id]);

        $db->commit();

        // Log
        log_activity('admin', $admin_id, 'borrow', "Issued book #{$book_id} to student #{$user_id}");
        return ['success' => true, 'due_date' => $due_date];
    } catch (Throwable $e) {
        $db->rollBack();
        return ['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()];
    }
}

function return_book(int $borrow_id, int $admin_id): array {
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM borrowed_books WHERE id = ? AND status IN ('borrowed','overdue') LIMIT 1");
    $stmt->execute([$borrow_id]);
    $record = $stmt->fetch();

    if (!$record) {
        return ['success' => false, 'message' => 'Borrow record not found or already returned.'];
    }

    $return_date = date('Y-m-d');
    $fine = 0;
    if (is_overdue($record['due_date'])) {
        $overdue_days = abs(days_until_due($record['due_date']));
        $fine = $overdue_days * 1.00; // $1/day fine
    }

    $upd = $db->prepare('UPDATE borrowed_books SET status=?, return_date=?, fine_amount=?, returned_to=? WHERE id=?');
    $upd->execute(['returned', $return_date, $fine, $admin_id, $borrow_id]);

    log_activity('admin', $admin_id, 'return', "Returned book #{$record['book_id']} from student #{$record['user_id']}");
    return ['success' => true, 'fine' => $fine];
}

// ----------------------------------------------------------------
// Stats
// ----------------------------------------------------------------

function get_admin_stats(): array {
    $db = get_db();

    $books    = $db->query('SELECT COUNT(*) AS cnt, SUM(available_copies) AS avail FROM books')->fetch();
    $users    = $db->query('SELECT COUNT(*) AS cnt FROM users WHERE is_active=1')->fetch();
    $borrowed = $db->query("SELECT COUNT(*) AS cnt FROM borrowed_books WHERE status='borrowed'")->fetch();
    $overdue  = $db->query("SELECT COUNT(*) AS cnt FROM borrowed_books WHERE status='overdue'")->fetch();

    return [
        'total_books'     => (int)$books['cnt'],
        'available_books' => (int)$books['avail'],
        'total_users'     => (int)$users['cnt'],
        'borrowed_books'  => (int)$borrowed['cnt'],
        'overdue_books'   => (int)$overdue['cnt'],
    ];
}

function get_student_stats(int $user_id): array {
    $db   = get_db();
    $stmt = $db->prepare("SELECT
        SUM(status IN ('borrowed','overdue'))  AS active,
        SUM(status = 'returned')               AS returned,
        SUM(status = 'overdue')                AS overdue
        FROM borrowed_books WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return [
        'active'   => (int)$row['active'],
        'returned' => (int)$row['returned'],
        'overdue'  => (int)$row['overdue'],
    ];
}

function get_recent_activity(int $limit = 10): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT * FROM activity_log ORDER BY created_at DESC LIMIT ?');
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function get_student_borrows(int $user_id): array {
    $db   = get_db();
    $stmt = $db->prepare('SELECT bb.*, b.title, b.author, b.cover_image FROM borrowed_books bb JOIN books b ON bb.book_id=b.id WHERE bb.user_id=? ORDER BY bb.borrow_date DESC');
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function get_all_borrows(): array {
    $db = get_db();
    return $db->query('SELECT bb.*, b.title, b.author, u.full_name AS student_name, u.student_id AS student_code FROM borrowed_books bb JOIN books b ON bb.book_id=b.id JOIN users u ON bb.user_id=u.id ORDER BY bb.borrow_date DESC')->fetchAll();
}

function get_all_students(): array {
    $db = get_db();
    return $db->query('SELECT u.*, (SELECT COUNT(*) FROM borrowed_books bb WHERE bb.user_id=u.id AND bb.status IN (\'borrowed\',\'overdue\')) AS active_borrows FROM users u ORDER BY u.full_name')->fetchAll();
}

function get_categories(): array {
    return get_db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
}

// Update overdue status
function sync_overdue(): void {
    try {
        get_db()->exec("UPDATE borrowed_books SET status='overdue', fine_amount=DATEDIFF(CURDATE(), due_date)*1.00 WHERE status='borrowed' AND due_date < CURDATE()");
    } catch (Throwable $e) {}
}
