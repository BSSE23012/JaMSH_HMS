<?php
$page_title = "My Bookings & Services";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('guest');
$user_id = $_SESSION['user_id'];

// Fetch Room Bookings for the user
$room_bookings = [];
try {
    $stmt_rooms = $pdo->prepare("
        SELECT b.*, r.room_number, rt.type_name, rt.image_url as room_type_image, i.invoice_ref, i.status as invoice_status
        FROM bookings b
        JOIN rooms r ON b.room_id = r.room_id
        JOIN room_types rt ON r.room_type_id = rt.room_type_id
        LEFT JOIN invoices i ON b.invoice_pk = i.invoice_pk
        WHERE b.user_id = ?
        ORDER BY b.check_in_date DESC, b.created_at DESC
    ");
    $stmt_rooms->execute([$user_id]);
    $room_bookings = $stmt_rooms->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching room bookings for user {$user_id}: " . $e->getMessage());
}

// Fetch Service Bookings for the user
$service_bookings = [];
try {
    $stmt_services = $pdo->prepare("
        SELECT bs.*, s.service_name, s.price as unit_price, i.invoice_ref, i.status as invoice_status, r.room_number
        FROM booked_services bs
        JOIN services s ON bs.service_id = s.service_id
        LEFT JOIN invoices i ON bs.invoice_pk = i.invoice_pk
        LEFT JOIN rooms r ON bs.room_id = r.room_id /* If service linked to a room */
        WHERE bs.user_id = ?
        ORDER BY bs.requested_datetime DESC, bs.created_at DESC
    ");
    $stmt_services->execute([$user_id]);
    $service_bookings = $stmt_services->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching service bookings for user {$user_id}: " . $e->getMessage());
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_guest.php';
?>
<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 text-primary">My Bookings Dashboard</h1>
        <p class="lead text-muted">View and manage your room reservations and service requests.</p>
    </div>

    <!-- Rooms Booked Section -->
    <section class="mb-5">
        <h3 class="text-secondary mb-4 d-flex justify-content-between align-items-center">
            <span><i class="bi bi-door-open-fill me-2"></i>My Room Reservations</span>
            <a href="<?php echo BASE_URL; ?>/guest/guest_rooms.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Book New Room</a>
        </h3>
        <?php if (empty($room_bookings)): ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle-fill me-2"></i>You currently have no room bookings.
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-lg-2 g-4">
                <?php foreach ($room_bookings as $booking): ?>
                <div class="col">
                    <div class="card shadow-sm h-100">
                        <div class="row g-0">
                            <div class="col-md-4">
                                <?php
                                $room_image_path_on_server = __DIR__ .'/../'. ltrim(escape($booking['room_type_image']), './');
                                $room_image_display_url = BASE_URL . '/assets/img/basic_room.jpg';
                                if (!empty($booking['room_type_image']) && file_exists($room_image_path_on_server)) {
                                    $room_image_display_url = BASE_URL . '/' . ltrim(escape($booking['room_type_image']), './');
                                }
                                ?>
                                <img src="<?php echo $room_image_display_url; ?>" class="img-fluid rounded-start h-100" alt="<?php echo escape($booking['type_name']); ?>" style="object-fit: cover;">
                            </div>
                            <div class="col-md-8">
                                <div class="card-body d-flex flex-column h-100">
                                    <h5 class="card-title text-primary">Room <?php echo escape($booking['room_number']); ?> - <?php echo escape($booking['type_name']); ?></h5>
                                    <p class="card-text small mb-1">
                                        <i class="bi bi-calendar-event me-1"></i>Check-in: <strong><?php echo escape(date('M d, Y', strtotime($booking['check_in_date']))); ?></strong>
                                    </p>
                                    <p class="card-text small mb-1">
                                        <i class="bi bi-calendar-x me-1"></i>Check-out: <strong><?php echo escape(date('M d, Y', strtotime($booking['check_out_date']))); ?></strong>
                                    </p>
                                    <p class="card-text small mb-1"><i class="bi bi-people-fill me-1"></i>Guests: <strong><?php echo escape($booking['num_guests']); ?></strong></p>
                                    <p class="card-text small mb-1"><i class="bi bi-receipt me-1"></i>Invoice: <strong><?php echo $booking['invoice_ref'] ? escape($booking['invoice_ref']) : 'N/A'; ?></strong></p>
                                    <p class="card-text small mb-2"><i class="bi bi-cash-coin me-1"></i>Room Cost: <strong class="text-success"><?php echo format_price($booking['booking_amount']); ?></strong></p>
                                    
                                    <div class="mt-auto">
                                        <span class="badge me-2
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
                                            <i class="bi bi-bookmark-star-fill me-1"></i><?php echo escape(ucwords(str_replace('_', ' ', $booking['booking_status']))); ?>
                                        </span>
                                        <?php if ($booking['invoice_pk'] && $booking['invoice_status'] === 'pending' && $booking['booking_amount'] > 0): ?>
                                            <a href="<?php echo BASE_URL; ?>/guest/guest_payment.php?invoice_pk=<?php echo $booking['invoice_pk']; ?>" class="btn btn-sm btn-success">
                                                <i class="bi bi-credit-card-2-front-fill me-1"></i>Pay Now
                                            </a>
                                        <?php elseif ($booking['invoice_pk'] && $booking['invoice_status'] === 'paid'): ?>
                                            <span class="badge bg-success-light text-success border border-success"><i class="bi bi-patch-check-fill me-1"></i>Invoice Paid</span>
                                        <?php endif; ?>
                                    </div>
                                     <?php if ($booking['booking_status'] === 'pending_confirmation' || $booking['booking_status'] === 'confirmed'): ?>
                                        <!-- Add cancel button here based on cancellation policy (more complex) -->
                                        <!-- Example: <button class="btn btn-sm btn-outline-danger mt-2">Cancel Booking</button> -->
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Services Booked Section -->
    <section>
        <h3 class="text-secondary mb-4 d-flex justify-content-between align-items-center">
            <span><i class="bi bi-bell-concierge-fill me-2"></i>My Service Requests</span>
            <a href="<?php echo BASE_URL; ?>/guest/guest_services.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Request New Service</a>
        </h3>
        <?php if (empty($service_bookings)): ?>
             <div class="alert alert-info text-center">
                 <i class="bi bi-info-circle-fill me-2"></i>You have no service requests at this time.
            </div>
        <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($service_bookings as $service): ?>
                <div class="list-group-item">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1 text-primary"><?php echo escape($service['service_name']); ?></h5>
                        <small class="text-muted"><?php echo escape(date('M d, Y H:i', strtotime($service['requested_datetime']))); ?></small>
                    </div>
                    <p class="mb-1 small">
                        <?php if($service['room_number']) echo "For Room: <strong>" . escape($service['room_number']) . "</strong> | "; ?>
                        Quantity: <strong><?php echo escape($service['quantity']); ?></strong> |
                        Total Cost: <strong class="text-success"><?php echo format_price($service['service_amount']); ?></strong> <br>
                        Invoice: <strong><?php echo $service['invoice_ref'] ? escape($service['invoice_ref']) : 'N/A'; ?></strong>
                    </p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge 
                            <?php 
                            switch ($service['status']) {
                                case 'requested': echo 'bg-warning text-dark'; break;
                                case 'confirmed': echo 'bg-info text-dark'; break;
                                case 'in_progress': echo 'bg-primary'; break;
                                case 'completed': echo 'bg-success'; break;
                                case 'cancelled': echo 'bg-danger'; break;
                                default: echo 'bg-light text-dark'; break;
                            }
                            ?> fs-6">
                            <i class="bi bi-hourglass-split me-1"></i><?php echo escape(ucwords($service['status'])); ?>
                        </span>
                        <?php if ($service['invoice_pk'] && $service['invoice_status'] === 'pending' && $service['service_amount'] > 0): ?>
                            <a href="<?php echo BASE_URL; ?>/guest/guest_payment.php?invoice_pk=<?php echo $service['invoice_pk']; ?>" class="btn btn-sm btn-success">
                                <i class="bi bi-credit-card-2-front-fill me-1"></i>Pay Now
                            </a>
                        <?php elseif ($service['invoice_pk'] && $service['invoice_status'] === 'paid'): ?>
                            <span class="badge bg-success-light text-success border border-success"><i class="bi bi-patch-check-fill me-1"></i>Invoice Paid</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>