<?php
/**
 * ============================================================================
 * config/db.php
 * Database Connection using PHP Data Objects (PDO)
 * ============================================================================
 * Provides a single reusable function get_db_connection() that returns a
 * configured PDO instance with real prepared statements enabled for security.
 */

require_once __DIR__ . '/config.php';

/**
 * Creates (or reuses) a secure PDO connection to the MySQL database.
 *
 * @return PDO Active PDO database connection
 */
function get_db_connection(): PDO
{
    // Keep one shared connection per page request
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // Build the Data Source Name (DSN) for MySQL
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    // Recommended secure PDO options
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw clear exceptions on SQL errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return rows as associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real MySQL prepared statements
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Show a friendly error message without leaking sensitive credentials
        http_response_code(500);
        die(
            '<div style="font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #d93025;border-radius:8px;background:#fff5f5;">'
            . '<h2 style="color:#d93025;margin-top:0;">Database Connection Failed</h2>'
            . '<p>Could not connect to the MySQL database <strong>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
            . '<p>Please make sure MySQL is running and that you imported <code>database.sql</code>, and verify credentials in <code>config/config.php</code>.</p>'
            . '</div>'
        );
    }
}
