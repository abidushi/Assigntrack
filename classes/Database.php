<?php
/**
 * classes/Database.php
 * Creates ONE shared PDO connection for the whole application (singleton style).
 * Other classes (User, Assignment, ...) will call Database::getConnection().
 */

declare(strict_types=1);

// Load the connection settings (DB_DSN, DB_USER, DB_PASS, DB_OPTIONS).
// __DIR__ is this file's folder, so the path works from anywhere.
require_once __DIR__ . '/../config/database.php';

final class Database
{
    // Holds the single PDO connection. Null means "not connected yet".
    // "static" means it belongs to the class itself, not to an object.
    private static ?PDO $connection = null;

    // Private constructor: nobody can write "new Database()".
    // This is what forces everyone to use getConnection().
    private function __construct()
    {
    }

    // Private clone: prevents making a second copy of the object.
    private function __clone()
    {
    }

    // Blocks unserialize(), another way to create a copy.
    public function __wakeup(): void
    {
        throw new Exception('Cannot unserialize a singleton.');
    }

    /**
     * Returns the shared PDO connection.
     * Connects on the first call and reuses the same connection afterwards.
     */
    public static function getConnection(): PDO
    {
        // Only connect if we have not connected already.
        if (self::$connection === null) {
            try {
                // Create the connection using the settings from config/database.php.
                // DB_OPTIONS already sets: exceptions on errors, associative
                // fetch mode, and real (non-emulated) prepared statements.
                self::$connection = new PDO(DB_DSN, DB_USER, DB_PASS, DB_OPTIONS);
            } catch (PDOException $e) {
                // Write the technical reason to the server's private error log.
                error_log('AssignTrack DB connection failed: ' . $e->getMessage());

                // Throw a NEW, generic exception for the rest of the app.
                // We do NOT pass $e along: its stack trace could contain
                // the username and password if errors were ever displayed.
                throw new RuntimeException(
                    'Unable to connect to the database. Please try again later.'
                );
            }
        }

        return self::$connection;
    }
}