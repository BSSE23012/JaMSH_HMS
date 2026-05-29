<?php
// auth/logout.php

require_once __DIR__ . '/../config.php';
// functions.php is needed for log_action()
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    $user_identifier = isset($_SESSION['username']) ? $_SESSION['username'] : (isset($_SESSION['email']) ? $_SESSION['email'] : "User ID: {$_SESSION['user_id']}");
    log_action("User logged out: {$user_identifier}");
}

$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

header("Location: " . BASE_URL . "/index.php?logout=success");
exit();
?>