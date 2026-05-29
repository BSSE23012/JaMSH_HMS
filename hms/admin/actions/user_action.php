<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('admin');

// FIX: Added CSRF validation
validateCsrfToken($_POST['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Common fields for add/edit staff/guest
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : null;
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;
    $username = isset($_POST['username']) ? trim($_POST['username']) : null;
    $phone_number = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : null;
    $address = isset($_POST['address']) ? trim($_POST['address']) : null;
    $loyalty_points = isset($_POST['loyalty_points']) ? (int)$_POST['loyalty_points'] : null;
    $role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : null;
    $password = isset($_POST['password']) ? $_POST['password'] : null;
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : null;
    $user_id_to_act_on = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;


    // Validate role_id is for staff (admin or receptionist) if adding/editing staff
    $is_valid_staff_role = false;
    if ($role_id && in_array($action, ['add_staff', 'edit_staff'])) {
        $stmt_role_check = $pdo->prepare("SELECT role_name FROM roles WHERE role_id = ?");
        $stmt_role_check->execute([$role_id]);
        $role_details = $stmt_role_check->fetch();
        if ($role_details && in_array($role_details['role_name'], ['admin', 'receptionist'])) {
            $is_valid_staff_role = true;
        }
    }


    try {
        if ($action === 'add_staff') {
            if (empty($full_name) || empty($email) || empty($username) || empty($password) || empty($confirm_password) || !$is_valid_staff_role) {
                $_SESSION['error_message'] = "All fields (Full Name, Email, Username, Password, Confirm Password, Role) are required for new staff.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                 $_SESSION['error_message'] = "Invalid email format.";
            } elseif ($password !== $confirm_password) {
                 $_SESSION['error_message'] = "Passwords do not match.";
            } elseif (strlen($password) < 6) {
                 $_SESSION['error_message'] = "Password must be at least 6 characters long.";
            } else {
                // Check if username or email already exists
                $stmt_check = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
                $stmt_check->execute([$username, $email]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "Username or Email already exists. Please choose different ones.";
                } else {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt_insert = $pdo->prepare("INSERT INTO users (full_name, email, username, phone_number, role_id, password_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt_insert->execute([$full_name, $email, $username, $phone_number, $role_id, $password_hash]);
                    $_SESSION['success_message'] = "Staff user '{$full_name}' added successfully.";
                    log_action("Admin added staff user: {$username}, Name: {$full_name}, Role ID: {$role_id}");
                }
            }
            header("Location: " . BASE_URL . "/admin/admin_users.php");
            exit();

        } elseif ($action === 'edit_staff' && $user_id_to_act_on > 0) {
            if (empty($full_name) || empty($email) || !$is_valid_staff_role) { // Username not editable, password optional
                $_SESSION['error_message'] = "Full Name, Email, and Role are required for updating staff.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                 $_SESSION['error_message'] = "Invalid email format.";
            } else {
                // Prevent admin from changing their own role
                if ($user_id_to_act_on == $_SESSION['user_id']) {
                    // Fetch current role of the user being edited to ensure it's not changed if it's the logged-in admin
                    $stmt_current_role = $pdo->prepare("SELECT role_id FROM users WHERE user_id = ?");
                    $stmt_current_role->execute([$user_id_to_act_on]);
                    $current_user_db_role_id = $stmt_current_role->fetchColumn();
                    if ($role_id != $current_user_db_role_id) {
                         $_SESSION['error_message'] = "You cannot change your own role. This was prevented.";
                         $role_id = $current_user_db_role_id; // Revert to original role
                    }
                }

                // Check if new email conflicts with another existing user (excluding the current user being edited)
                $stmt_check_email = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                $stmt_check_email->execute([$email, $user_id_to_act_on]);
                if ($stmt_check_email->fetch()) {
                     $_SESSION['error_message'] = "Email '{$email}' is already in use by another user.";
                } else {
                    if (!empty($password)) { // If password is being updated
                        if (strlen($password) < 6) {
                             $_SESSION['error_message'] = "New password must be at least 6 characters long.";
                             header("Location: " . BASE_URL . "/admin/admin_users.php?action=edit&id=" . $user_id_to_act_on); exit();
                        }
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt_update = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ?, role_id = ?, password_hash = ? WHERE user_id = ?");
                        $stmt_update->execute([$full_name, $email, $phone_number, $role_id, $password_hash, $user_id_to_act_on]);
                        log_action("Admin updated staff user ID {$user_id_to_act_on} (Name: {$full_name}) with new password.");
                    } else { // Password not being updated
                        $stmt_update = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ?, role_id = ? WHERE user_id = ?");
                        $stmt_update->execute([$full_name, $email, $phone_number, $role_id, $user_id_to_act_on]);
                        log_action("Admin updated staff user ID {$user_id_to_act_on} (Name: {$full_name}).");
                    }
                    $_SESSION['success_message'] = "Staff user '{$full_name}' updated successfully.";
                }
            }
            header("Location: " . BASE_URL . "/admin/admin_users.php");
            exit();

        } elseif ($action === 'delete_staff' && $user_id_to_act_on > 0) {
            if ($user_id_to_act_on == $_SESSION['user_id']) {
                $_SESSION['error_message'] = "You cannot delete your own account.";
            } else {
                $stmt_get_user = $pdo->prepare("SELECT username, full_name FROM users WHERE user_id = ?");
                $stmt_get_user->execute([$user_id_to_act_on]);
                $deleted_user_info = $stmt_get_user->fetch();

                $stmt_delete = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt_delete->execute([$user_id_to_act_on]);
                $_SESSION['success_message'] = "Staff user '" . escape($deleted_user_info['full_name'] ?? "ID: {$user_id_to_act_on}") . "' deleted successfully.";
                log_action("Admin deleted staff user: " . escape($deleted_user_info['username'] ?? "ID: {$user_id_to_act_on}"));
            }
            header("Location: " . BASE_URL . "/admin/admin_users.php");
            exit();

        // FIX: Added dedicated logic for editing a guest user
        } elseif ($action === 'edit_guest' && $user_id_to_act_on > 0) {
            if (empty($full_name) || empty($email)) {
                $_SESSION['error_message'] = "Full Name and Email are required for updating a guest.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                 $_SESSION['error_message'] = "Invalid email format.";
            } else {
                 // Check if new email conflicts with another existing user
                $stmt_check_email = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                $stmt_check_email->execute([$email, $user_id_to_act_on]);
                if ($stmt_check_email->fetch()) {
                     $_SESSION['error_message'] = "Email '{$email}' is already in use by another user.";
                } else {
                    $sql_update_guest = "UPDATE users SET full_name = ?, email = ?, phone_number = ?, address = ?, loyalty_points = ? WHERE user_id = ? AND role_id = (SELECT role_id FROM roles WHERE role_name = 'guest')";
                    $params = [$full_name, $email, $phone_number, $address, $loyalty_points, $user_id_to_act_on];

                    if (!empty($password)) {
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $sql_update_guest = "UPDATE users SET full_name = ?, email = ?, phone_number = ?, address = ?, loyalty_points = ?, password_hash = ? WHERE user_id = ? AND role_id = (SELECT role_id FROM roles WHERE role_name = 'guest')";
                        $params = [$full_name, $email, $phone_number, $address, $loyalty_points, $password_hash, $user_id_to_act_on];
                    }

                    $stmt_update = $pdo->prepare($sql_update_guest);
                    $stmt_update->execute($params);
                    $_SESSION['success_message'] = "Guest '{$full_name}' updated successfully.";
                    log_action("Admin updated guest ID {$user_id_to_act_on}.");
                }
            }
            header("Location: " . BASE_URL . "/admin/admin_guests.php");
            exit();

        } else {
            $_SESSION['error_message'] = "Invalid action or user ID specified.";
        }
    } catch (PDOException $e) {
        error_log("User Action Error: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "Invalid request method or action not set.";
}

// Default redirect if one wasn't hit
header("Location: " . BASE_URL . "/admin/admin_dashboard.php");
exit();
?>