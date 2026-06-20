<?php
/**
 * LIBRARIUM — Database Connection
 * config/database.php
 *
 * Provides a singleton PDO connection to MySQL.
 * Uses environment-aware defaults for XAMPP localhost.
 */

declare(strict_types=1);

// ── Database credentials (edit for your environment) ──
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'library_db');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO instance.
 * Throws a RuntimeException if the connection fails.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // arrays by default
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        PDO::ATTR_PERSISTENT         => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Never expose DB credentials in error messages
        error_log('DB connection failed: ' . $e->getMessage());
        throw new RuntimeException('Database connection failed. Check config/database.php.');
    }

    return $pdo;
}
