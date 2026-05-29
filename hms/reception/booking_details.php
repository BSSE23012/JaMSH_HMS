<?php
$page_title = "Booking Details";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('receptionist'); // Or 'admin' if they can also view

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id <= 0) {
    $_SESSION['error_message'] = "Invalid booking ID.";
    header("Location: " . BASE_URL . "/reception/reception_bookings.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as guest_name, u.email as guest_email, u.phone_number as guest_phone,
           r.room_number, rt.type_name as room_type_name, i.invoice_ref, i.total_amount as invoice_total, i.status as invoice_status
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN room_types rt ON r.room_type_id = rt.room_type_id
    LEFT JOIN invoices i ON b.invoice_pk = i.invoice_pk
    WHERE b.booking_id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['error_message'] = "Booking not found.";
    header("Location: " . BASE_URL . "/reception/reception_bookings.php");
    exit;
}

// Fetch associated services for this booking IF booking has an invoice_pk
// Or services linked directly via booking_id
$booked_services_list = [];
if ($booking['invoice_pk']) {
    $stmt_services = $pdo->prepare("
        SELECT bs.*, s.service_name 
        FROM booked_services bs 
        JOIN services s ON bs.service_id = s.service_id 
        WHERE bs.invoice_pk = ? OR bs.booking_id = ?  -- Check both links
    ");
    $stmt_services->execute([$booking['invoice_pk'], $booking_id]);
    $booked_services_list = $stmt_services->fetchAll();
} else {
     $stmt_services = $pdo->prepare("
        SELECT bs.*, s.service_name 
        FROM booked_services bs 
        JOIN services s ON bs.service_id = s.service_id 
        WHERE bs.booking_id = ?
    ");
    $stmt_services->execute([$booking_id]);
    $booked_services_list = $stmt_services->fetchAll();
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_reception.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Booking Details: #BK-<?php echo htmlspecialchars($booking['booking_id']); ?></h2>
        <a href="<?php echo BASE_URL; ?>/reception/reception_bookings.php" class="btn btn-outline-secondary">Back to Bookings List</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Booking Summary</h5>
            <span class="badge 
                <?php 
                switch ($booking['booking_status']) {
                    case 'pending_confirmation': echo 'bg-warning text-dark'; break;
                    case 'confirmed': echo 'bg-success'; break;
                    case 'checked_in': echo 'bg-info text-dark'; break;
                    case 'checked_out': echo 'bg-secondary'; break;
                    case 'cancelled': case 'no_show': echo 'bg-danger'; break;
                    default: echo 'bg-light text-dark'; break;
                }
                ?> fs-6">
                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $booking['booking_status']))); ?>
            </span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <h5 class="text-secondary">Guest Information</h5>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['guest_phone'] ?: 'N/A'); ?></p>
                </div>
                <div class="col-md-6 mb-3">
                    <h5 class="text-secondary">Room & Stay Details</h5>
                    <p><strong>Room:</strong> <?php echo htmlspecialchars($booking['room_number'] . ' - ' . $booking['room_type_name']); ?></p>
                    <p><strong>Check-in:</strong> <?php echo htmlspecialchars(date('D, M d, Y', strtotime($booking['check_in_date']))); ?></p>
                    <p><strong>Check-out:</strong> <?php echo htmlspecialchars(date('D, M d, Y', strtotime($booking['check_out_date']))); ?></p>
                    <p><strong>Guests:</strong> <?php echo htmlspecialchars($booking['num_guests']); ?></p>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <h5 class="text-secondary">Invoice Information</h5>
                    <p><strong>Invoice Ref:</strong> <?php echo htmlspecialchars($booking['invoice_ref'] ?: 'N/A'); ?></p>
                    <p><strong>Room Amount:</strong> <?php echo format_price($booking['booking_amount']); ?></p>
                    <p><strong>Total Invoice Amount:</strong> <?php echo format_price($booking['invoice_total'] ?: $booking['booking_amount']); ?></p>
                    <p><strong>Invoice Status:</strong> 
                        <span class="badge <?php 
                            switch ($booking['invoice_status']) {
                                case 'pending': echo 'bg-warning text-dark'; break;
                                case 'paid': echo 'bg-success'; break;
                                case 'partially_paid': echo 'bg-info text-dark'; break;
                                case 'overdue': case 'cancelled': echo 'bg-danger'; break;
                                default: echo 'bg-light text-dark'; break;
                            }
                        ?>">
                        <?php echo htmlspecialchars(ucfirst($booking['invoice_status'] ?: 'N/A')); ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-6 mb-3">
                     <?php if (!empty($booked_services_list)): ?>
                        <h5 class="text-secondary">Associated Services</h5>
                        <ul class="list-group list-group-flush">
                            <?php foreach($booked_services_list as $bs): ?>
                                <li class="list-group-item px-0">
                                    <?php echo htmlspecialchars($bs['service_name']); ?>
                                    <small class="d-block text-muted">
                                        On: <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($bs['requested_datetime']))); ?> |
                                        Qty: <?php echo htmlspecialchars($bs['quantity']); ?> |
                                        Status: <?php echo htmlspecialchars(ucfirst($bs['status'])); ?>
                                    </small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <h5 class="text-secondary">Associated Services</h5>
                        <p>No additional services linked to this booking/invoice.</p>
                    <?php endif; ?>
                </div>
            </div>
            

            <div class="mt-4 text-center">
                <?php if($booking['booking_status'] === 'pending_confirmation'): ?>
                <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" class="d-inline-block me-2">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                    <input type="hidden" name="new_status" value="confirmed">
                    <input type="hidden" name="redirect_to_details" value="true"> <!-- To redirect back here -->
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Confirm Booking</button>
                </form>
                <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" class="d-inline-block">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                    <input type="hidden" name="new_status" value="cancelled">
                    <input type="hidden" name="redirect_to_details" value="true">
                    <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> Cancel Booking</button>
                </form>
                <?php elseif($booking['booking_status'] === 'confirmed'): ?>
                <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" class="d-inline-block me-2">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                    <input type="hidden" name="new_status" value="checked_in">
                    <input type="hidden" name="redirect_to_details" value="true">
                    <button type="submit" class="btn btn-info text-dark"><i class="bi bi-box-arrow-in-right"></i> Check-In Guest</button>
                </form>
                 <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" class="d-inline-block">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                    <input type="hidden" name="new_status" value="no_show">
                     <input type="hidden" name="redirect_to_details" value="true">
                    <button type="submit" class="btn btn-warning text-dark" title="Mark as No Show"><i class="bi bi-calendar-x"></i> No Show</button>
                </form>
                <?php elseif($booking['booking_status'] === 'checked_in'): ?>
                 <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" class="d-inline-block">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                    <input type="hidden" name="new_status" value="checked_out">
                    <input type="hidden" name="redirect_to_details" value="true">
                    <button type="submit" class="btn btn-warning text-dark"><i class="bi bi-box-arrow-left"></i> Check-Out Guest</button>
                </form>
                <?php endif; ?>
                 <!-- Add more actions: Add Service, Print Folio, etc. -->
            </div>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>