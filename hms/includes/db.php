<?php
// This file should be included after config.php or ensure config.php defines the DB constants.
if (!defined('DB_SERVER')) {
    // Attempt to load config if not already loaded (e.g., if db.php is included directly somewhere)
    // Adjust path if db.php is not directly in 'includes' or config.php is not in root.
    $config_path = __DIR__ . '/../config.php';
    if (file_exists($config_path)) {
        require_once $config_path;
    } else {
        die("FATAL ERROR: Configuration file not found and DB constants not defined.");
    }
}

$dsn = "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // Fetch associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                // Use native prepared statements
];

try {
    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
} catch (PDOException $e) {
    // In a real application, log this error and show a more user-friendly message.
    // For development, this is fine:
    error_log("Database Connection Error: " . $e->getMessage()); // Log to server error log
    die("ERROR: Could not connect to the database. Please check server logs or contact support.");
}
?>