<?php
// Database credentials
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'hms_db');

// Base URL of the application
define('BASE_URL', 'http://localhost/hms');

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (for development)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('America/New_York');


// ==================================================================
//  NEW CODE BLOCK TO BE ADDED AT THE END OF THE FILE
// ==================================================================
//
// Initial Setup Check:
// This code checks if an administrator account exists. If not, it forces
// a redirect to the setup page. This ensures the system cannot be used
// without a primary admin account.

try {
    // We need a DB connection here, so we include db.php temporarily.
    // Use require_once to prevent re-inclusion on pages that already load it.
    require_once __DIR__ . '/includes/db.php';
    
    // Check if an admin user exists in the database.
    $stmt = $pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON u.role_id = r.role_id WHERE r.role_name = 'admin'");
    $admin_exists = ($stmt->fetchColumn() > 0);

    // Get the name of the current script to prevent a redirect loop.
    $current_page = basename($_SERVER['PHP_SELF']);

    if (!$admin_exists && $current_page !== 'setup.php') {
        // If no admin exists AND we are not already on the setup page, redirect to setup.
        header("Location: " . BASE_URL . "/setup.php");
        exit;
    }

} catch (PDOException $e) {
    // If the database connection fails, it might be because the DB hasn't been set up.
    // In a real production app, you might show a friendlier error page.
    // For this project, dying is acceptable to see the error immediately.
    if (strpos($e->getMessage(), "Unknown database") !== false || strpos($e->getMessage(), "Base table or view not found") !== false) {
        die("Database connection error: The database 'hms_db' or its tables might not exist. Please import the `database.sql` file first. <br><br>Error: " . $e->getMessage());
    } else {
         die("A critical database error occurred: " . $e->getMessage());
    }
}
?>