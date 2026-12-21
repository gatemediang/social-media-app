<?php
/** Author: Surajudeen Ologun
 * ============================================================
 * DATABASE CONFIGURATION FILE
 * ============================================================
 * 
 * This file handles the core database connection for the Pattr
 * social media application. It is included by every PHP page
 * using require_once to ensure a single database connection
 * is shared across the entire application.
 * 
 * Key Responsibilities:
 * 1. Start the PHP session for user authentication
 * 2. Define the BASE_URL constant used in all page links
 * 3. Establish a PDO database connection to MySQL
 * 4. Configure PDO error handling and fetch modes
 * 
 * 
 * ============================================================
 */

// Start PHP session - required for login/logout functionality
// Sessions store the user's login state across page requests
session_start();

/**
 * BASE_URL Constant
 * 
 * This constant is prepended to all URLs throughout the application
 * to ensure links work correctly regardless of where the app is installed.
 * 
 * Examples of usage in PHP files:
 *   href="<?= BASE_URL ?>/home.php"     -> /pattr/home.php
 *   src="<?= BASE_URL ?>/css/style.css" -> /pattr/css/style.css
 * 
 * Change to '' (empty string) if app is installed at web root
 */
define('BASE_URL', '/~2408768/pattr');

/**
 * ============================================================
 * MySQL DATABASE CONFIGURATION
 * ============================================================
 * 
 * Connection credentials for the MySQL database server.
 * The schema must be imported from pattr_schema.sql via phpMyAdmin
 * before the application can be used.
 * 
 * For XAMPP: Default values below should work out of the box.
 * For Web Hosting: Update credentials to match your host's
 *   MySQL database settings (found in cPanel > MySQL Databases).
 * ============================================================
 */
define('DB_HOST', 'lochnagar.abertay.ac.uk');       // Database server hostname
define('DB_NAME', 'sql2408768');       // Database name created in phpMyAdmin
define('DB_USER', 'sql2408768');           // MySQL username (default 'root' for XAMPP)
define('DB_PASS', 'mailing-such-virtual-dial');               // MySQL password (empty by default on XAMPP)
/**
 * Establish Database Connection using PDO
 * 
 * PDO (PHP Data Objects) provides a secure, consistent interface
 * for accessing MySQL databases. Prepared statements used throughout
 * the application prevent SQL injection attacks.
 * 
 * The try-catch block handles connection failures gracefully,
 * displaying an error message instead of exposing sensitive
 * database credentials.
 */
try {
    // Build the Data Source Name (DSN) string for MySQL connection
    // charset=utf8mb4 ensures full Unicode support (including emojis)
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    // Create a new PDO connection to the MySQL server
    $pdo = new PDO($dsn, DB_USER, DB_PASS);

    // Enable exception-based error handling for database queries
    // This makes debugging easier by throwing errors instead of failing silently
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Set default fetch mode to associative arrays
    // This means query results return arrays like: $row['username'] instead of $row[0]
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // If connection fails, stop execution and show error
    // In production, you would log this error instead of displaying it
    die("Database connection failed: " . $e->getMessage());
}
