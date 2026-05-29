<?php
// includes/functions.php

if (!defined('BASE_URL')) {
    $config_path = __DIR__ . '/../config.php';
    if (file_exists($config_path)) {
        require_once $config_path;
    } else {
        die("FATAL ERROR: Configuration file not found for functions.php.");
    }
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($submitted_token) {
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted_token)) {
        log_action("CSRF token validation failed. Submitted: " . htmlspecialchars($submitted_token ?? '') . ", Session: " . ($_SESSION['csrf_token'] ?? 'Not Set'));
        unset($_SESSION['csrf_token']); // Invalidate the token
        $_SESSION['error_message'] = "Security token validation failed. Please try submitting the form again. (Ref: CSRF01)";
        if (defined('BASE_URL')) {
            if(isset($_SERVER['HTTP_REFERER']) && parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) == $_SERVER['SERVER_NAME']){
                header("Location: " . $_SERVER['HTTP_REFERER']);
            } else {
                header("Location: " . BASE_URL . "/index.php");
            }
        } else {
            header("Location: /index.php"); // Fallback
        }
        exit;
    }
    // One-time use: invalidate after successful check
    unset($_SESSION['csrf_token']);
}

function csrfInput() {
    echo '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error_message'] = "You must be logged in to access that page.";
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }
}

function requireRole($required_role) {
    requireLogin();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
        $_SESSION['error_message'] = "Access Denied: You do not have the necessary permissions for this page.";
        if (isset($_SESSION['role'])) {
            switch ($_SESSION['role']) {
                case 'guest': header("Location: " . BASE_URL . "/guest/guest_dashboard.php"); break;
                case 'receptionist': header("Location: " . BASE_URL . "/reception/reception_bookings.php"); break;
                case 'admin': header("Location: " . BASE_URL . "/admin/admin_dashboard.php"); break;
                default: header("Location: " . BASE_URL . "/index.php");
            }
        } else {
            header("Location: " . BASE_URL . "/index.php");
        }
        exit();
    }
}

function generateInvoiceRef() {
    return "INV-" . date("Ymd") . "-" . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

function format_price($price, $currencySymbol = '$') {
    if (!is_numeric($price)) {
        return $currencySymbol . '0.00';
    }
    return $currencySymbol . number_format((float)$price, 2);
}

function get_user_data($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT u.*, ro.role_name
                               FROM users u
                               JOIN roles ro ON u.role_id = ro.role_id
                               WHERE u.user_id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in get_user_data for user_id {$user_id}: " . $e->getMessage());
        return false;
    }
}

function escape($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function log_action($message) {
    $log_file = __DIR__ . '/../logs/actions.log';
    if (!is_dir(dirname($log_file))) {
        if (!mkdir(dirname($log_file), 0775, true) && !is_dir(dirname($log_file))) {
             error_log("Failed to create log directory: " . dirname($log_file));
             return;
        }
    }
    $timestamp = date("Y-m-d H:i:s");
    $user_info = isset($_SESSION['user_id']) ? "User ID: {$_SESSION['user_id']}" . (isset($_SESSION['username']) ? " ({$_SESSION['username']})" : "") : "Guest/System";
    $log_entry = "[{$timestamp}] [{$user_info}] - {$message}" . PHP_EOL;

    // FIX: Removed the error suppression operator '@'
    if (file_put_contents($log_file, $log_entry, FILE_APPEND) === false) {
        error_log("CRITICAL: Could not write to actions.log. Please check file permissions.");
    }
}
?>