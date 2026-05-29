<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('guest'); // Ensure user is logged in and is a guest

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $room_id = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;
    $check_in_date_str = isset($_POST['check_in_date']) ? trim($_POST['check_in_date']) : null;
    $check_out_date_str = isset($_POST['check_out_date']) ? trim($_POST['check_out_date']) : null;
    $num_guests = isset($_POST['num_guests']) ? (int)$_POST['num_guests'] : 1;

    // --- Input Validation ---
    if ($room_id <= 0 || empty($check_in_date_str) || empty($check_out_date_str) || $num_guests < 1) {
        $_SESSION['error_message'] = "Invalid booking request. All fields are required.";
        header("Location: " . BASE_URL . "/guest/guest_rooms.php");
        exit;
    }

    // Validate date formats and logical order
    $check_in_date = DateTime::createFromFormat('Y-m-d', $check_in_date_str);
    $check_out_date = DateTime::createFromFormat('Y-m-d', $check_out_date_str);
    $today = new DateTime('today');

    if (!$check_in_date || !$check_out_date || $check_in_date->format('Y-m-d') !== $check_in_date_str || $check_out_date->format('Y-m-d') !== $check_out_date_str) {
        $_SESSION['error_message'] = "Invalid date format supplied.";
        header("Location: " . BASE_URL . "/guest/guest_rooms.php");
        exit;
    }
    if ($check_in_date >= $check_out_date) {
        $_SESSION['error_message'] = "Check-out date must be after check-in date.";
        header("Location: " . BASE_URL . "/guest/guest_rooms.php");
        exit;
    }
    if ($check_in_date < $today) {
        $_SESSION['error_message'] = "Check-in date cannot be in the past.";
        header("Location: " . BASE_URL . "/guest/guest_rooms.php");
        exit;
    }


    try {
        $pdo->beginTransaction();

        // 1. CRITICAL: Re-check room availability to prevent race conditions/double booking
        $stmt_check_avail = $pdo->prepare("
            SELECT r.room_id FROM rooms r
            WHERE r.room_id = :room_id AND r.status = 'available' AND r.room_id NOT IN (
                SELECT b.room_id FROM bookings b
                WHERE b.room_id = :room_id_b AND b.booking_status NOT IN ('cancelled', 'no_show') AND
                (b.check_in_date < :checkout_date_param AND b.check_out_date > :checkin_date_param)
            ) LIMIT 1
        ");
        $stmt_check_avail->execute([
            ':room_id' => $room_id,
            ':room_id_b' => $room_id, // Parameter for subquery
            ':checkin_date_param' => $check_in_date->format('Y-m-d'),
            ':checkout_date_param' => $check_out_date->format('Y-m-d')
        ]);
        if (!$stmt_check_avail->fetch()) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Sorry, the selected room is no longer available for these dates. Please search again.";
            header("Location: " . BASE_URL . "/guest/guest_rooms.php");
            exit;
        }

        // 2. Get room price information
        $stmt_price = $pdo->prepare("
            SELECT rt.base_price_per_night 
            FROM rooms r 
            JOIN room_types rt ON r.room_type_id = rt.room_type_id 
            WHERE r.room_id = ?
        ");
        $stmt_price->execute([$room_id]);
        $room_price_details = $stmt_price->fetch();

        if (!$room_price_details) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Could not retrieve room pricing details. Please try again.";
            header("Location: " . BASE_URL . "/guest/guest_rooms.php");
            exit;
        }
        $price_per_night = (float)$room_price_details['base_price_per_night'];
        $interval = $check_in_date->diff($check_out_date);
        $nights = (int)$interval->days;
        $booking_amount = $price_per_night * $nights;

        // 3. Create an Invoice for this booking
        $invoice_ref = generateInvoiceRef(); // From functions.php
        $stmt_invoice = $pdo->prepare("
            INSERT INTO invoices (invoice_ref, user_id, total_amount, due_date, status, created_at) 
            VALUES (:invoice_ref, :user_id, :total_amount, :due_date, 'pending', NOW())
        ");
        $stmt_invoice->execute([
            ':invoice_ref' => $invoice_ref,
            ':user_id' => $user_id,
            ':total_amount' => $booking_amount,
            ':due_date' => $check_in_date->format('Y-m-d') // Due on check-in
        ]);
        $invoice_pk = $pdo->lastInsertId();

        // 4. Create the Booking record
        $sql_booking = "
            INSERT INTO bookings (user_id, room_id, invoice_pk, check_in_date, check_out_date, num_guests, booking_status, booking_amount, created_at)
            VALUES (:user_id, :room_id, :invoice_pk, :check_in_date, :check_out_date, :num_guests, 'pending_confirmation', :booking_amount, NOW())
        ";
        $stmt_booking = $pdo->prepare($sql_booking);
        $stmt_booking->execute([
            ':user_id' => $user_id,
            ':room_id' => $room_id,
            ':invoice_pk' => $invoice_pk,
            ':check_in_date' => $check_in_date->format('Y-m-d'),
            ':check_out_date' => $check_out_date->format('Y-m-d'),
            ':num_guests' => $num_guests,
            ':booking_amount' => $booking_amount
        ]);
        $booking_id = $pdo->lastInsertId();

        $pdo->commit();
        log_action("Room booking #{$booking_id} (Invoice: {$invoice_ref}) requested by user {$user_id} for room {$room_id}.");
        $_SESSION['success_message'] = "Room booking request (#BK-{$booking_id}) sent successfully! Your booking is pending confirmation. Invoice Ref: {$invoice_ref}. Please check 'My Bookings'.";
        header("Location: " . BASE_URL . "/guest/guest_booking.php");
        exit;

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Room booking failed for user {$user_id}: " . $e->getMessage());
        $_SESSION['error_message'] = "A database error occurred during booking. Please try again. If the problem persists, contact support. (Ref: GBR01)";
        header("Location: " . BASE_URL . "/guest/guest_rooms.php");
        exit;
    } catch (Exception $e) { // Catch other general exceptions
         if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("General error during room booking for user {$user_id}: " . $e->getMessage());
        $_SESSION['error_message'] = "An unexpected error occurred. Please try again. (Ref: GBR02)";
        header("Location: " . BASE_URL . "/guest/guest_rooms.php");
        exit;
    }
} else {
    // If not a POST request, redirect them.
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: " . BASE_URL . "/guest/guest_rooms.php");
    exit;
}
?>