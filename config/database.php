<?php
/**
 * config/database.php
 * Database connection settings for AssignTrack.
 * This file only stores settings. The connection itself will be
 * made later by the Database class.
 *
 * SECURITY: never commit real passwords to Git. Add this file to .gitignore.
 */

declare(strict_types=1);

// Name of the MySQL database created by sql/schema.sql.
define('DB_NAME', 'assigntrack');

// Where MySQL is running. 'localhost' is correct for XAMPP.
define('DB_HOST', 'localhost');

// MySQL username. XAMPP's default is 'root' (for local development ONLY).
define('DB_USER', 'root');

// MySQL password. XAMPP's default is an empty string.
define('DB_PASS', '');

// Character set. utf8mb4 stores any character, including Bangla and emoji.
define('DB_CHARSET', 'utf8mb4');

// DSN (Data Source Name): the connection string PDO needs.
define(
    'DB_DSN',
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET
);

// Safe PDO options, used when the connection is created.
define('DB_OPTIONS', [
    // Throw exceptions on SQL errors instead of failing silently.
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    // Return rows as associative arrays, e.g. $row['title'].
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // Use real prepared statements (not PHP-simulated ones) to block SQL injection.
    PDO::ATTR_EMULATE_PREPARES   => false,
]);