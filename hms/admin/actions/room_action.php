<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('admin');

// FIX: Added CSRF validation
validateCsrfToken($_POST['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Common fields for add/edit
    $room_number = isset($_POST['room_number']) ? trim($_POST['room_number']) : null;
    $room_type_id = isset($_POST['room_type_id']) ? (int)$_POST['room_type_id'] : null;
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'available'; // Default status
    $room_id = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;

    // FIX: This list now matches the updated ENUM in database.sql
    $allowed_statuses = ['available', 'maintenance', 'cleaning', 'occupied_dirty', 'out_of_order'];

    try {
        if ($action === 'add') {
            if (empty($room_number) || empty($room_type_id) || !in_array($status, $allowed_statuses)) {
                $_SESSION['error_message'] = "Room Number, Room Type, and a valid Status are required.";
            } else {
                // Check if room number already exists
                $stmt_check = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ?");
                $stmt_check->execute([$room_number]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "Room number '{$room_number}' already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, status) VALUES (?, ?, ?)");
                    $stmt->execute([$room_number, $room_type_id, $status]);
                    $_SESSION['success_message'] = "Room '{$room_number}' added successfully.";
                    log_action("Admin added room: {$room_number}, Type ID: {$room_type_id}, Status: {$status}");
                }
            }
        } elseif ($action === 'edit' && $room_id > 0) {
             if (empty($room_number) || empty($room_type_id) || !in_array($status, $allowed_statuses)) {
                $_SESSION['error_message'] = "Room Number, Room Type, and a valid Status are required for update.";
            } else {
                // Check if new room number conflicts with another existing room
                $stmt_check = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ? AND room_id != ?");
                $stmt_check->execute([$room_number, $room_id]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "Room number '{$room_number}' is already in use by another room.";
                } else {
                    $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type_id = ?, status = ? WHERE room_id = ?");
                    $stmt->execute([$room_number, $room_type_id, $status, $room_id]);
                    $_SESSION['success_message'] = "Room '{$room_number}' updated successfully.";
                    log_action("Admin updated room ID: {$room_id} to Number: {$room_number}, Type ID: {$room_type_id}, Status: {$status}");
                }
            }
        } elseif ($action === 'delete' && $room_id > 0) {
            // Check if room has any active or future bookings before deleting
            $stmt_check_bookings = $pdo->prepare("
                SELECT COUNT(*) FROM bookings
                WHERE room_id = ? AND booking_status NOT IN ('cancelled', 'no_show', 'checked_out')
                AND check_out_date >= CURDATE()
            ");
            $stmt_check_bookings->execute([$room_id]);
            if ($stmt_check_bookings->fetchColumn() > 0) {
                $_SESSION['error_message'] = "Cannot delete room: It has active or upcoming bookings. Please cancel/reassign bookings first.";
            } else {
                // Also consider if it's linked in booked_services (though less critical for deletion)
                $stmt_get_room_num = $pdo->prepare("SELECT room_number FROM rooms WHERE room_id = ?");
                $stmt_get_room_num->execute([$room_id]);
                $deleted_room_number = $stmt_get_room_num->fetchColumn() ?: "ID: {$room_id}";

                $stmt = $pdo->prepare("DELETE FROM rooms WHERE room_id = ?");
                $stmt->execute([$room_id]);
                $_SESSION['success_message'] = "Room " . escape($deleted_room_number) . " deleted successfully.";
                log_action("Admin deleted room: " . escape($deleted_room_number));
            }
        } else {
            $_SESSION['error_message'] = "Invalid action or room ID specified.";
        }
    } catch (PDOException $e) {
        error_log("Room Action Error: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        if (strpos(strtolower($e->getMessage()), 'foreign key constraint fails') !== false || strpos(strtolower($e->getMessage()), 'cannot delete or update a parent row') !== false) {
             $_SESSION['error_message'] = "Operation failed. This room might be referenced in bookings or service requests. Please check related records.";
        }
    }
} else {
    $_SESSION['error_message'] = "Invalid request method or action not set.";
}

// FIX: Corrected redirect path
header("Location: " . BASE_URL . "/admin/admin_rooms.php");
exit();
?>