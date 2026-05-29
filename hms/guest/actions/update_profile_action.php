<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('guest');
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_section = isset($_POST['form_section']) ? $_POST['form_section'] : '';

    if ($form_section === 'basic_info' && isset($_POST['update_basic_info'])) {
        // --- Handle Basic Information Update ---
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone_number = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : null;
        $address = isset($_POST['address']) ? trim($_POST['address']) : null;

        // Basic validation for name and email
        if (empty($full_name) || empty($email)) {
            $_SESSION['error_message'] = "Full name and email are required for profile update.";
            header("Location: " . BASE_URL . "/guest/guest_profile.php");
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error_message'] = "Invalid email format.";
            header("Location: " . BASE_URL . "/guest/guest_profile.php");
            exit;
        }

        try {
            // Check if email (if changed) is already taken by another user
            $stmt_email_check = $pdo->prepare("SELECT user_id FROM users WHERE email = :email AND user_id != :user_id");
            $stmt_email_check->execute([':email' => $email, ':user_id' => $user_id]);
            if ($stmt_email_check->fetch()) {
                $_SESSION['error_message'] = "This email address is already in use by another account.";
                header("Location: " . BASE_URL . "/guest/guest_profile.php");
                exit;
            }

            // Update basic profile information
            $sql_update_basic = "UPDATE users SET full_name = :full_name, email = :email, phone_number = :phone_number, address = :address WHERE user_id = :user_id";
            $stmt_update_basic = $pdo->prepare($sql_update_basic);
            $stmt_update_basic->execute([
                ':full_name' => $full_name,
                ':email' => $email,
                ':phone_number' => $phone_number,
                ':address' => $address,
                ':user_id' => $user_id
            ]);

            log_action("User {$user_id} updated basic profile information.");
            $_SESSION['success_message'] = "Your profile information has been updated successfully.";
            // Update session variables if name/email changed
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email; // If email is used for display elsewhere in session

        } catch (PDOException $e) {
            error_log("Error updating basic profile for user {$user_id}: " . $e->getMessage());
            $_SESSION['error_message'] = "Error updating profile information. Please try again. (Ref: GUPB01)";
        }

    } elseif ($form_section === 'password_update' && isset($_POST['update_password'])) {
        // --- Handle Password Update ---
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_new_password = $_POST['confirm_new_password'];

        if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
            $_SESSION['error_message'] = "All password fields are required to change your password.";
            header("Location: " . BASE_URL . "/guest/guest_profile.php");
            exit;
        }
        if (strlen($new_password) < 6) { // Example minimum length
             $_SESSION['error_message'] = "New password must be at least 6 characters long.";
            header("Location: " . BASE_URL . "/guest/guest_profile.php");
            exit;
        }
        if ($new_password !== $confirm_new_password) {
            $_SESSION['error_message'] = "New passwords do not match.";
            header("Location: " . BASE_URL . "/guest/guest_profile.php");
            exit;
        }

        try {
            // Verify current password
            $stmt_pass = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
            $stmt_pass->execute([$user_id]);
            $user_pass_data = $stmt_pass->fetch();

            if ($user_pass_data && password_verify($current_password, $user_pass_data['password_hash'])) {
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $sql_update_pass = "UPDATE users SET password_hash = ? WHERE user_id = ?";
                $stmt_update_pass = $pdo->prepare($sql_update_pass);
                $stmt_update_pass->execute([$new_password_hash, $user_id]);

                log_action("User {$user_id} updated their password.");
                $_SESSION['success_message'] = "Your password has been updated successfully.";
            } else {
                $_SESSION['error_message'] = "Incorrect current password. Password not changed.";
            }
        } catch (PDOException $e) {
            error_log("Error updating password for user {$user_id}: " . $e->getMessage());
            $_SESSION['error_message'] = "Error updating password. Please try again. (Ref: GUPP01)";
        }
    } else {
        $_SESSION['error_message'] = "Invalid profile update request.";
    }

    header("Location: " . BASE_URL . "/guest/guest_profile.php");
    exit;

} else {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: " . BASE_URL . "/guest/guest_profile.php");
    exit;
}
?>