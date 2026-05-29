<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('receptionist');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
    $new_status = isset($_POST['new_status']) ? trim($_POST['new_status']) : '';
    $redirect_to_details = isset($_POST['redirect_to_details']) && $_POST['redirect_to_details'] === 'true';
    $current_tab_name = isset($_POST['current_tab_name']) ? trim($_POST['current_tab_name']) : '';


    $allowed_statuses = ['confirmed', 'cancelled', 'checked_in', 'checked_out', 'no_show'];

    if ($booking_id > 0 && in_array($new_status, $allowed_statuses)) {
        try {
            // Additional logic can be added here, e.g.,
            // - If 'checked_out', ensure invoice is paid or handle outstanding balance.
            // - If 'cancelled' by reception, maybe add a note or reason.
            // - If 'no_show', apply no-show fee if applicable.
            
            $stmt = $pdo->prepare("UPDATE bookings SET booking_status = :new_status WHERE booking_id = :booking_id");
            $stmt->bindParam(':new_status', $new_status);
            $stmt->bindParam(':booking_id', $booking_id);
            $stmt->execute();
            $_SESSION['success_message'] = "Booking #BK-{$booking_id} status updated to " . ucwords(str_replace('_', ' ', $new_status)) . " successfully.";

            // Log action (optional but good for audit trail)
            // log_action("Booking {$booking_id} status changed to {$new_status} by user {$_SESSION['user_id']}");

        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Failed to update booking status: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Invalid data for status update.";
    }
}

if ($redirect_to_details && $booking_id > 0) {
    header("Location: " . BASE_URL . "/reception/booking_details.php?id=" . $booking_id);
} else {
    $redirect_url = BASE_URL . "/reception/reception_bookings.php";
    if (!empty($current_tab_name)) {
        $redirect_url .= "?tab=" . urlencode($current_tab_name);
    }
    header("Location: " . $redirect_url);
}
exit();
?>