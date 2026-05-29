<?php
// auth/register.php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php'; // For validateCsrfToken, log_action

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_guest'])) {
    // CSRF Validation
    validateCsrfToken($_POST['csrf_token'] ?? ''); // This was line 8 in your error

    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL)) : '';
    $phone_number = isset($_POST['phone_number']) ? trim(preg_replace('/[^0-9+\-().\s]/', '', $_POST['phone_number'])) : null;
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    $errors = [];

    // Full Name Validation
    if (empty($full_name)) {
        $errors[] = "Full Name is required.";
    } elseif (strlen($full_name) > 150) {
        $errors[] = "Full Name cannot exceed 150 characters.";
    } elseif (!preg_match("/^[a-zA-Z\s'.\-]+$/u", $full_name)) { // Added 'u' modifier for unicode, fixed apostrophe
        $errors[] = "Full Name contains invalid characters.";
    }

    // Email Validation
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } elseif (strlen($email) > 150) {
        $errors[] = "Email cannot exceed 150 characters.";
    }

    // Phone Number Validation (Optional field, but validate if provided)
    if (!empty($phone_number)) {
        if (strlen($phone_number) > 20) {
            $errors[] = "Phone number is too long (max 20 characters).";
        } elseif (!preg_match('/^[0-9+\-().\s]{7,20}$/', $phone_number)) { // Basic phone number pattern
             $errors[] = "Phone number contains invalid characters or is too short.";
        }
    }

    // Password Validation
    if (empty($password)) {
        $errors[] = "Password is required.";
    } else {
        if (strlen($password) < 8) { // Increased minimum length
            $errors[] = "Password must be at least 8 characters long.";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter.";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter.";
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number.";
        }
    }
    if (empty($confirm_password)) {
        $errors[] = "Confirm Password is required.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (!empty($errors)) {
        $_SESSION['error_message'] = implode("<br>", $errors);
        $_SESSION['form_data'] = $_POST; // To repopulate form
        header("Location: " . BASE_URL . "/index.php#signupTabPane"); // Ensure hash matches your tab pane ID
        exit();
    }

    try {
        $stmt_check_email = $pdo->prepare("SELECT user_id FROM users WHERE email = :email");
        $stmt_check_email->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt_check_email->execute();
        if ($stmt_check_email->fetch()) {
            $_SESSION['error_message'] = "This email address is already registered. Please try logging in.";
            $_SESSION['form_data'] = $_POST;
            header("Location: " . BASE_URL . "/index.php#signupTabPane");
            exit();
        }

        $stmt_role = $pdo->prepare("SELECT role_id FROM roles WHERE role_name = 'guest'");
        $stmt_role->execute();
        $role_row = $stmt_role->fetch(PDO::FETCH_ASSOC);
        if (!$role_row) {
            error_log("Critical: 'guest' role not found in roles table during registration.");
            $_SESSION['error_message'] = "Registration system error. Please contact support. (Ref: ARGR01)";
            header("Location: " . BASE_URL . "/index.php#signupTabPane");
            exit();
        }
        $guest_role_id = $role_row['role_id'];
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $sql_insert_user = "
            INSERT INTO users (full_name, email, phone_number, password_hash, role_id, created_at)
            VALUES (:full_name, :email, :phone_number, :password_hash, :role_id, NOW())
        ";
        $stmt_insert_user = $pdo->prepare($sql_insert_user);
        $stmt_insert_user->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':phone_number' => $phone_number ?: null, // Ensure NULL if empty
            ':password_hash' => $password_hash,
            ':role_id' => $guest_role_id
        ]);

        unset($_SESSION['form_data']);
        unset($_SESSION['csrf_token']); // Invalidate CSRF token after successful use
        log_action("New guest registration successful for email: {$email}");
        $_SESSION['success_message'] = "Registration successful! You can now log in with your email and password.";
        header("Location: " . BASE_URL . "/index.php#loginTabPane"); // Ensure hash matches your tab pane ID
        exit();

    } catch (PDOException $e) {
        error_log("Guest registration database error: " . $e->getMessage());
        $_SESSION['error_message'] = "Registration failed due to a server error. Please try again. (Ref: ARGD01)";
        $_SESSION['form_data'] = $_POST;
        header("Location: " . BASE_URL . "/index.php#signupTabPane");
        exit();
    }
} else {
    $_SESSION['error_message'] = "Invalid registration attempt.";
    header("Location: " . BASE_URL . "/index.php");
    exit();
}
?>