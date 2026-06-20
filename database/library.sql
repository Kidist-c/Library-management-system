-- ============================================================
-- library_db— Library Management System
-- Database Schema v1.0
-- Compatible with Librarium Frontend v2.0
-- Run this in phpMyAdmin or MySQL CLI
-- ============================================================
-- Create and select database
CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;
-- ============================================================
-- TABLE: users
-- Maps to frontend: DB.users[]
-- Fields match: id, name(full_name), email, role, status,
--               joinDate(created_at), initials, color
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') NOT NULL DEFAULT 'student',
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    initials VARCHAR(3) NOT NULL DEFAULT '',
    color VARCHAR(10) NOT NULL DEFAULT '#4f6ef7',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_email (email)
) ENGINE = InnoDB;
-- ============================================================
-- TABLE: books
-- Maps to frontend: DB.books[]
-- Fields match: id, title, author, isbn, genre(category),
--               year, copies(quantity), available(available_quantity)
-- ============================================================
CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(180) NOT NULL,
    isbn VARCHAR(25) NOT NULL UNIQUE,
    genre VARCHAR(80) NOT NULL DEFAULT 'General',
    year YEAR NOT NULL,
    copies SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    available SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    cover_emoji VARCHAR(10) NOT NULL DEFAULT '📖',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_genre (genre),
    INDEX idx_isbn (isbn),
    CONSTRAINT chk_available CHECK (available <= copies),
    CONSTRAINT chk_copies CHECK (copies >= 0)
) ENGINE = InnoDB;
-- ============================================================
-- TABLE: borrowed_books
-- Maps to frontend: DB.borrows[]
-- Fields match: id, userId(user_id), bookId(book_id),
--               borrowDate, dueDate, returnDate, status
-- ============================================================
CREATE TABLE IF NOT EXISTS borrowed_books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    status ENUM('active', 'due-soon', 'overdue', 'returned') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_book_id (book_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    CONSTRAINT fk_borrow_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_borrow_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE = InnoDB;
-- ============================================================
-- TABLE: activity_log
-- Maps to frontend: DB.activities[]
-- Tracks borrow/return/add/user events for the dashboard feed
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM(
        'borrow',
        'return',
        'overdue',
        'add',
        'user',
        'delete'
    ) NOT NULL,
    text VARCHAR(512) NOT NULL,
    color VARCHAR(10) NOT NULL DEFAULT '#4f6ef7',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
) ENGINE = InnoDB;
-- ============================================================
-- SEED DATA — matches frontend DB object exactly
-- ============================================================
-- Admin & students (passwords are bcrypt of 'password123')
INSERT INTO users (
        id,
        full_name,
        email,
        password,
        role,
        status,
        initials,
        color,
        created_at
    )
VALUES (
        1,
        'Admin User',
        'admin@librarium.com',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'admin',
        'active',
        'AU',
        '#4f6ef7',
        '2024-01-15 09:00:00'
    ),
    (
        2,
        'Sarah Johnson',
        'sarah@librarium.com',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'admin',
        'active',
        'SJ',
        '#7c3aed',
        '2024-02-20 09:00:00'
    ),
    (
        3,
        'Marcus Reed',
        'marcus@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'active',
        'MR',
        '#16a34a',
        '2024-09-01 09:00:00'
    ),
    (
        4,
        'Emily Chen',
        'emily@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'active',
        'EC',
        '#d97706',
        '2024-09-01 09:00:00'
    ),
    (
        5,
        'James Okafor',
        'james@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'inactive',
        'JO',
        '#0284c7',
        '2024-09-05 09:00:00'
    ),
    (
        6,
        'Priya Patel',
        'priya@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'active',
        'PP',
        '#dc2626',
        '2024-09-10 09:00:00'
    ),
    (
        7,
        'Lucas Martinez',
        'lucas@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'active',
        'LM',
        '#4f6ef7',
        '2024-10-01 09:00:00'
    ),
    (
        8,
        'Amara Diallo',
        'amara@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'active',
        'AD',
        '#7c3aed',
        '2024-10-15 09:00:00'
    ),
    (
        9,
        'Noah Williams',
        'noah@students.edu',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uX5LXQKBK',
        'student',
        'suspended',
        'NW',
        '#16a34a',
        '2024-11-01 09:00:00'
    );
-- Books (seed data matches frontend)
INSERT INTO books (
        id,
        title,
        author,
        isbn,
        genre,
        year,
        copies,
        available,
        cover_emoji
    )
VALUES (
        1,
        'The Great Gatsby',
        'F. Scott Fitzgerald',
        '978-0-7432-7356-5',
        'Fiction',
        1925,
        5,
        3,
        '📗'
    ),
    (
        2,
        'To Kill a Mockingbird',
        'Harper Lee',
        '978-0-06-112008-4',
        'Fiction',
        1960,
        4,
        2,
        '📘'
    ),
    (
        3,
        'Clean Code',
        'Robert C. Martin',
        '978-0-13-235088-4',
        'Technology',
        2008,
        6,
        6,
        '📙'
    ),
    (
        4,
        '1984',
        'George Orwell',
        '978-0-45-152493-5',
        'Dystopia',
        1949,
        3,
        1,
        '📕'
    ),
    (
        5,
        'The Pragmatic Programmer',
        'Andrew Hunt',
        '978-0-13-595705-9',
        'Technology',
        1999,
        4,
        4,
        '📒'
    ),
    (
        6,
        'Dune',
        'Frank Herbert',
        '978-0-44-100590-7',
        'Sci-Fi',
        1965,
        5,
        3,
        '📗'
    ),
    (
        7,
        'Atomic Habits',
        'James Clear',
        '978-0-73-521129-2',
        'Self-Help',
        2018,
        8,
        5,
        '📘'
    ),
    (
        8,
        'Sapiens',
        'Yuval Noah Harari',
        '978-0-06-231609-7',
        'History',
        2011,
        3,
        0,
        '📙'
    ),
    (
        9,
        'The Alchemist',
        'Paulo Coelho',
        '978-0-06-112241-5',
        'Fiction',
        1988,
        6,
        4,
        '📕'
    ),
    (
        10,
        'Design Patterns',
        'Gang of Four',
        '978-0-20-163361-5',
        'Technology',
        1994,
        2,
        2,
        '📒'
    ),
    (
        11,
        'Brave New World',
        'Aldous Huxley',
        '978-0-06-085052-4',
        'Dystopia',
        1932,
        4,
        2,
        '📗'
    ),
    (
        12,
        'The Lean Startup',
        'Eric Ries',
        '978-0-30-781753-0',
        'Business',
        2011,
        5,
        3,
        '📘'
    );
-- Borrow records (seed data)
INSERT INTO borrowed_books (
        id,
        user_id,
        book_id,
        borrow_date,
        due_date,
        return_date,
        status
    )
VALUES (
        1,
        3,
        4,
        '2025-05-01',
        '2025-05-15',
        NULL,
        'overdue'
    ),
    (
        2,
        4,
        2,
        '2025-05-10',
        '2025-05-24',
        NULL,
        'due-soon'
    ),
    (
        3,
        5,
        8,
        '2025-04-20',
        '2025-05-05',
        '2025-05-04',
        'returned'
    ),
    (
        4,
        6,
        1,
        '2025-05-12',
        '2025-05-26',
        NULL,
        'active'
    ),
    (
        5,
        3,
        6,
        '2025-05-08',
        '2025-05-22',
        NULL,
        'active'
    ),
    (
        6,
        7,
        7,
        '2025-04-28',
        '2025-05-12',
        '2025-05-11',
        'returned'
    ),
    (
        7,
        8,
        9,
        '2025-05-14',
        '2025-05-28',
        NULL,
        'active'
    ),
    (
        8,
        4,
        3,
        '2025-05-05',
        '2025-05-19',
        NULL,
        'due-soon'
    );
-- Activity log (seed)
INSERT INTO activity_log (type, text, color, created_at)
VALUES (
        'borrow',
        '<strong>Emily Chen</strong> borrowed <strong>Clean Code</strong>',
        '#4f6ef7',
        NOW() - INTERVAL 2 MINUTE
    ),
    (
        'return',
        '<strong>Lucas Martinez</strong> returned <strong>Atomic Habits</strong>',
        '#16a34a',
        NOW() - INTERVAL 18 MINUTE
    ),
    (
        'overdue',
        '<strong>Marcus Reed</strong> has an overdue book: <strong>1984</strong>',
        '#dc2626',
        NOW() - INTERVAL 1 HOUR
    ),
    (
        'add',
        'New book added: <strong>The Lean Startup</strong>',
        '#d97706',
        NOW() - INTERVAL 3 HOUR
    ),
    (
        'user',
        'New student registered: <strong>Amara Diallo</strong>',
        '#7c3aed',
        NOW() - INTERVAL 5 HOUR
    ),
    (
        'borrow',
        '<strong>Priya Patel</strong> borrowed <strong>The Great Gatsby</strong>',
        '#4f6ef7',
        NOW() - INTERVAL 1 DAY
    ),
    (
        'return',
        '<strong>James Okafor</strong> returned <strong>Sapiens</strong>',
        '#16a34a',
        NOW() - INTERVAL 1 DAY
    );
UPDATE users -- Reset auto_increment after seed
ALTER TABLE users AUTO_INCREMENT = 10;
ALTER TABLE books AUTO_INCREMENT = 13;
ALTER TABLE borrowed_books AUTO_INCREMENT = 9;