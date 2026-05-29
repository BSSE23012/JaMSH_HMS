<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('admin');
validateCsrfToken($_POST['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    $room_type_id = isset($_POST['room_type_id']) ? (int)$_POST['room_type_id'] : 0;
    $type_name = isset($_POST['type_name']) ? trim($_POST['type_name']) : null;
    $description = isset($_POST['description']) ? trim($_POST['description']) : null;
    $base_price = isset($_POST['base_price_per_night']) ? (float)$_POST['base_price_per_night'] : null;
    $image_url = isset($_POST['image_url']) ? trim($_POST['image_url']) : null;
    if (empty($image_url)) $image_url = null; // Store NULL if empty

    try {
        if ($action === 'add') {
            if (empty($type_name) || $base_price === null || $base_price < 0) {
                $_SESSION['error_message'] = "Type Name and a valid Base Price (0 or more) are required.";
            } else {
                $stmt_check = $pdo->prepare("SELECT room_type_id FROM room_types WHERE type_name = ?");
                $stmt_check->execute([$type_name]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "A room type with the name '{$type_name}' already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO room_types (type_name, description, base_price_per_night, image_url) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$type_name, $description, $base_price, $image_url]);
                    $_SESSION['success_message'] = "Room type '{$type_name}' added successfully.";
                    log_action("Admin added room type: {$type_name}");
                }
            }
        } elseif ($action === 'edit' && $room_type_id > 0) {
            if (empty($type_name) || $base_price === null || $base_price < 0) {
                $_SESSION['error_message'] = "Type Name and a valid Base Price are required for update.";
            } else {
                $stmt_check = $pdo->prepare("SELECT room_type_id FROM room_types WHERE type_name = ? AND room_type_id != ?");
                $stmt_check->execute([$type_name, $room_type_id]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "Another room type with the name '{$type_name}' already exists.";
                } else {
                    $stmt = $pdo->prepare("UPDATE room_types SET type_name = ?, description = ?, base_price_per_night = ?, image_url = ? WHERE room_type_id = ?");
                    $stmt->execute([$type_name, $description, $base_price, $image_url, $room_type_id]);
                    $_SESSION['success_message'] = "Room type '{$type_name}' updated successfully.";
                    log_action("Admin updated room type ID {$room_type_id}");
                }
            }
        } elseif ($action === 'delete' && $room_type_id > 0) {
            // IMPORTANT: Safety check to prevent deleting a type that is in use by rooms.
            $stmt_check_usage = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE room_type_id = ?");
            $stmt_check_usage->execute([$room_type_id]);
            if ($stmt_check_usage->fetchColumn() > 0) {
                $_SESSION['error_message'] = "Cannot delete this room type because one or more rooms are assigned to it. Please reassign those rooms to another type first.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM room_types WHERE room_type_id = ?");
                $stmt->execute([$room_type_id]);
                $_SESSION['success_message'] = "Room type deleted successfully.";
                log_action("Admin deleted room type ID {$room_type_id}");
            }
        } else {
            $_SESSION['error_message'] = "Invalid action or room type ID specified.";
        }
    } catch (PDOException $e) {
        error_log("Room Type Action Error: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error occurred. " . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "Invalid request method or action not set.";
}

header("Location: " . BASE_URL . "/admin/admin_room_types.php");
exit();
?>