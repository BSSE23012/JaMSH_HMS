<?php
// auth/login.php

// 1. Include config.php
require_once __DIR__ . '/../config.php';

// 2. Include db.php
require_once __DIR__ . '/../includes/db.php';

// 3. Include functions.php (WHERE validateCsrfToken() IS DEFINED)
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Validation (if you've added it)
    // validateCsrfToken($_POST['csrf_token'] ?? ''); // UNCOMMENT IF USING CSRF FOR LOGIN

    $role_input = isset($_POST['role']) ? trim($_POST['role']) : '';

    // --- Staff Login (Admin or Receptionist) ---
    if (isset($_POST['login_staff']) && ($role_input === 'admin' || $role_input === 'receptionist')) {
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if (empty($username) || empty($password)) {
            $_SESSION['error_message'] = "Username and password are required for staff login.";
            header("Location: " . BASE_URL . "/index.php#loginModal");
            exit();
        }

        try {
            $stmt = $pdo->prepare("
                SELECT u.user_id, u.username, u.password_hash, u.full_name, r.role_name
                FROM users u
                JOIN roles r ON u.role_id = r.role_id
                WHERE u.username = :username AND r.role_name = :role_name
            ");
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->bindParam(':role_name', $role_input, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role_name'];
                log_action("Staff login successful for user: {$user['username']} (Role: {$user['role_name']})");

                if ($user['role_name'] === 'admin') {
                    header("Location: " . BASE_URL . "/admin/admin_dashboard.php");
                } elseif ($user['role_name'] === 'receptionist') {
                    header("Location: " . BASE_URL . "/reception/reception_bookings.php");
                }
                exit();
            } else {
                $_SESSION['error_message'] = "Invalid username, password, or role for staff.";
                log_action("Staff login failed for username: {$username} (Role attempted: {$role_input})");
                header("Location: " . BASE_URL . "/index.php#loginModal");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Staff login database error: " . $e->getMessage());
            $_SESSION['error_message'] = "Login failed due to a server error. Please try again. (Ref: ALSF01)";
            header("Location: " . BASE_URL . "/index.php#loginModal");
            exit();
        }

    } elseif (isset($_POST['login_guest']) && $role_input === 'guest') {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if (empty($email) || empty($password)) {
            $_SESSION['error_message'] = "Email and password are required for guest login.";
            header("Location: " . BASE_URL . "/index.php#guestAuthModal");
            exit();
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error_message'] = "Invalid email format.";
            header("Location: " . BASE_URL . "/index.php#guestAuthModal");
            exit();
        }

        try {
            $stmt = $pdo->prepare("
                SELECT u.user_id, u.email, u.password_hash, u.full_name, r.role_name
                FROM users u
                JOIN roles r ON u.role_id = r.role_id
                WHERE u.email = :email AND r.role_name = 'guest'
            ");
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role_name'];
                log_action("Guest login successful for email: {$user['email']}");
                header("Location: " . BASE_URL . "/guest/guest_dashboard.php");
                exit();
            } else {
                $_SESSION['error_message'] = "Invalid email or password for guest.";
                log_action("Guest login failed for email: {$email}");
                header("Location: " . BASE_URL . "/index.php#guestAuthModal");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Guest login database error: " . $e->getMessage());
            $_SESSION['error_message'] = "Login failed due to a server error. Please try again. (Ref: ALGF01)";
            header("Location: " . BASE_URL . "/index.php#guestAuthModal");
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Invalid login attempt or unrecognized role.";
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }
} else {
    $_SESSION['error_message'] = "Direct access to login processing is not allowed.";
    header("Location: " . BASE_URL . "/index.php");
    exit();
}
?>