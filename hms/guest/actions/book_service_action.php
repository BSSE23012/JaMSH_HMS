<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('guest');

validateCsrfToken($_POST['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $service_id = isset($_POST['service_id']) ? (int)$_POST['service_id'] : 0;
    $room_id_for_service = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;
    $requested_date_str = isset($_POST['requested_date']) ? trim($_POST['requested_date']) : null;
    $requested_time_str = isset($_POST['requested_time']) ? trim($_POST['requested_time']) : null;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    // --- Stricter validation ---
    if ($service_id <= 0 || $room_id_for_service <= 0 || empty($requested_date_str) || empty($requested_time_str) || $quantity < 1) {
        $_SESSION['error_message'] = "Invalid service request. You must select a service, a room, date, time, and quantity.";
        header("Location: " . BASE_URL . "/guest/guest_services.php");
        exit;
    }

    $requested_datetime_str = $requested_date_str . ' ' . $requested_time_str;
    $requested_datetime = DateTime::createFromFormat('Y-m-d H:i', $requested_datetime_str);
    if (!$requested_datetime) {
        $_SESSION['error_message'] = "Invalid date or time format provided.";
        header("Location: " . BASE_URL . "/guest/guest_services.php");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Get service details
        $stmt_service_details = $pdo->prepare("SELECT service_name, price FROM services WHERE service_id = ?");
        $stmt_service_details->execute([$service_id]);
        $service_details = $stmt_service_details->fetch();
        if (!$service_details) {
            throw new Exception("Selected service could not be found.");
        }
        $service_name = $service_details['service_name'];
        $service_amount_total = (float)$service_details['price'] * $quantity;

        // 2. Find the active booking for the specified room and user to get the invoice_pk
        $stmt_find_booking = $pdo->prepare("
            SELECT booking_id, invoice_pk FROM bookings
            WHERE user_id = :user_id AND room_id = :room_id
            AND booking_status IN ('confirmed', 'checked_in')
            ORDER BY check_in_date DESC LIMIT 1
        ");
        $stmt_find_booking->execute([':user_id' => $user_id, ':room_id' => $room_id_for_service]);
        $relevant_booking = $stmt_find_booking->fetch();

        if (!$relevant_booking || !$relevant_booking['invoice_pk']) {
            throw new Exception("Could not find an active booking or a valid invoice for the selected room. Please contact reception.");
        }
        
        $booking_id_for_service = $relevant_booking['booking_id'];
        $invoice_pk = $relevant_booking['invoice_pk'];

        // 3. Add the service cost to the booking's existing invoice
        $stmt_update_invoice = $pdo->prepare("UPDATE invoices SET total_amount = total_amount + ? WHERE invoice_pk = ?");
        $stmt_update_invoice->execute([$service_amount_total, $invoice_pk]);
        
        // 4. Create the booked_service record, linking it to everything
        $sql_booked_service = "
            INSERT INTO booked_services (user_id, service_id, invoice_pk, booking_id, room_id, requested_datetime, quantity, service_amount, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'requested')
        ";
        $stmt_booked_service = $pdo->prepare($sql_booked_service);
        $stmt_booked_service->execute([
            $user_id, $service_id, $invoice_pk, $booking_id_for_service,
            $room_id_for_service, $requested_datetime->format('Y-m-d H:i:s'),
            $quantity, $service_amount_total
        ]);
        $booked_service_id = $pdo->lastInsertId();

        $pdo->commit();

        log_action("Service request #{$booked_service_id} (Service ID: {$service_id}) for room ID {$room_id_for_service} added to invoice PK {$invoice_pk} by user {$user_id}.");
        $_SESSION['success_message'] = "Service '{$service_name}' (x{$quantity}) has been successfully requested for your room and added to your bill.";
        header("Location: " . BASE_URL . "/guest/guest_booking.php");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Service booking failed for user {$user_id}: " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred while requesting the service: " . $e->getMessage();
        header("Location: " . BASE_URL . "/guest/guest_services.php");
        exit;
    }
} else {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: " . BASE_URL . "/guest/guest_services.php");
    exit;
}
?>