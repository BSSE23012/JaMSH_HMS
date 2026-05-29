<?php
$page_title = "Room Status Overview";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$rooms_status = [];
$current_date = date('Y-m-d');

try {
    // FIX: Replaced the N+1 query loop with a single, efficient query using LEFT JOINs and CASE statements.
    $stmt = $pdo->prepare("
        SELECT
            r.room_id,
            r.room_number,
            rt.type_name,
            r.status AS room_physical_status,
            b.booking_id AS current_booking_id,
            b.booking_status AS current_booking_status,
            b.guest_name AS current_guest_name,
            b.check_out_date AS current_checkout,
            d.booking_id AS departure_booking_id,
            d.guest_name AS departure_guest_name
        FROM rooms r
        JOIN room_types rt ON r.room_type_id = rt.room_type_id
        LEFT JOIN (
            SELECT
                bk.booking_id, bk.room_id, u.full_name AS guest_name,
                bk.check_out_date, bk.booking_status
            FROM bookings bk
            JOIN users u ON bk.user_id = u.user_id
            WHERE
                :current_date BETWEEN bk.check_in_date AND DATE_SUB(bk.check_out_date, INTERVAL 1 DAY)
                AND bk.booking_status IN ('checked_in', 'confirmed')
        ) AS b ON r.room_id = b.room_id
        LEFT JOIN (
            SELECT
                bk.booking_id, bk.room_id, u.full_name AS guest_name
            FROM bookings bk
            JOIN users u ON bk.user_id = u.user_id
            WHERE bk.check_out_date = :current_date_dep AND bk.booking_status = 'checked_in'
        ) AS d ON r.room_id = d.room_id
        ORDER BY r.room_number ASC
    ");

    $stmt->execute([':current_date' => $current_date, ':current_date_dep' => $current_date]);
    $rooms_status_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process the results into the final structure
    foreach ($rooms_status_raw as $room_raw) {
        $booking_status_derived = 'Available';
        $guest_name = null;
        $booking_id = null;
        $check_out_display = null;

        if ($room_raw['current_booking_id']) {
            if ($room_raw['current_booking_status'] === 'checked_in') {
                $booking_status_derived = 'Occupied';
            } elseif ($room_raw['current_booking_status'] === 'confirmed') {
                $booking_status_derived = 'Arrival Today';
            }
            $guest_name = $room_raw['current_guest_name'];
            $booking_id = $room_raw['current_booking_id'];
            $check_out_display = date('M d, Y', strtotime($room_raw['current_checkout']));
        } elseif ($room_raw['departure_booking_id']) {
            $booking_status_derived = 'Departure Today';
            $guest_name = $room_raw['departure_guest_name'];
            $booking_id = $room_raw['departure_booking_id'];
            $check_out_display = date('M d, Y', strtotime($current_date));
        }

         $rooms_status[] = [
            'room_id' => $room_raw['room_id'],
            'room_number' => $room_raw['room_number'],
            'type_name' => $room_raw['type_name'],
            'physical_status' => $room_raw['room_physical_status'],
            'booking_status_derived' => $booking_status_derived,
            'guest_name' => $guest_name,
            'booking_id' => $booking_id,
            'check_out_display' => $check_out_display
        ];
    }


} catch (PDOException $e) {
    error_log("Admin Room Status Overview Error: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load room status information.";
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container-fluid py-4"> <!-- Use container-fluid for wider layout -->
    <div class="d-flex justify-content-between align-items-center mb-4 px-2">
        <h2 class="text-primary"><i class="bi bi-kanban-fill me-2"></i>Room Status Overview - <?php echo date('D, M d, Y'); ?></h2>
        <div>
            <!-- Add filters here if needed: by room type, floor, etc. -->
            <a href="<?php echo BASE_URL; ?>/admin/admin_rooms.php" class="btn btn-outline-secondary"><i class="bi bi-pencil-square me-1"></i>Manage Rooms</a>
        </div>
    </div>

    <?php if (empty($rooms_status)): ?>
        <div class="alert alert-info text-center">No rooms configured in the system yet.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($rooms_status as $room_stat): ?>
            <?php
                $card_class = 'bg-light'; // Default
                $status_text = escape(ucwords(str_replace('_', ' ', $room_stat['physical_status'])));
                $icon = 'bi-door-closed';
                $occupancy_info = '';

                // Determine card color and main status based on physical and booking status
                if ($room_stat['physical_status'] === 'available') {
                    if ($room_stat['booking_status_derived'] === 'Occupied') {
                        $card_class = 'bg-danger text-white';
                        $status_text = 'Occupied';
                        $icon = 'bi-person-badge-fill';
                        if($room_stat['guest_name']) $occupancy_info .= '<p class="mb-0 small">Guest: ' . escape($room_stat['guest_name']) . '</p>';
                        if($room_stat['check_out_display']) $occupancy_info .= '<p class="mb-0 small">Checkout: ' . escape($room_stat['check_out_display']) . '</p>';
                    } elseif ($room_stat['booking_status_derived'] === 'Arrival Today') {
                        $card_class = 'bg-info text-dark';
                        $status_text = 'Arrival';
                        $icon = 'bi-box-arrow-in-right';
                         if($room_stat['guest_name']) $occupancy_info .= '<p class="mb-0 small">Guest: ' . escape($room_stat['guest_name']) . '</p>';
                    } elseif ($room_stat['booking_status_derived'] === 'Departure Today') {
                        $card_class = 'bg-warning text-dark'; // Could be yellow/orange
                        $status_text = 'Departure';
                        $icon = 'bi-box-arrow-left';
                        if($room_stat['guest_name']) $occupancy_info .= '<p class="mb-0 small">Guest: ' . escape($room_stat['guest_name']) . '</p>';
                    }
                    else { // Truly available
                        $card_class = 'bg-success text-white';
                        $status_text = 'Available';
                        $icon = 'bi-door-open-fill';
                    }
                } elseif (in_array($room_stat['physical_status'], ['maintenance', 'cleaning', 'out_of_order', 'occupied_dirty'])) {
                    $card_class = 'bg-secondary text-white'; // Or specific colors like orange for cleaning
                    $icon = 'bi-tools';
                    if($room_stat['physical_status'] === 'cleaning') $icon = 'bi-water';
                    if($room_stat['physical_status'] === 'occupied_dirty') {
                        $status_text = 'Occupied (Needs Cleaning)';
                        $card_class = 'bg-warning text-dark'; // If it was occupied and now needs cleaning
                    }
                }
            ?>
            <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                <div class="card shadow-sm h-100 room-status-card <?php echo $card_class; ?>">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5 class="card-title mb-0">#<?php echo escape($room_stat['room_number']); ?></h5>
                            <i class="bi <?php echo $icon; ?> fs-3"></i>
                        </div>
                        <p class="card-text small mb-1"><?php echo escape($room_stat['type_name']); ?></p>
                        <p class="fw-bold mb-1"><?php echo $status_text; ?></p>
                        <div class="occupancy-details small">
                            <?php echo $occupancy_info; ?>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-0 p-2 text-center">
                         <a href="<?php echo BASE_URL; ?>/admin/admin_rooms.php?action=edit&id=<?php echo $room_stat['room_id']; ?>" class="btn btn-sm btn-outline-light <?php if(strpos($card_class, 'dark') !== false) echo 'btn-outline-dark';?>">
                            <i class="bi bi-pencil-square"></i> Manage
                        </a>
                        <?php if($room_stat['booking_id']): ?>
                        <a href="<?php echo BASE_URL; ?>/reception/booking_details.php?id=<?php echo $room_stat['booking_id']; ?>" class="btn btn-sm btn-outline-light ms-1 <?php if(strpos($card_class, 'dark') !== false) echo 'btn-outline-dark';?>">
                            <i class="bi bi-journal-text"></i> Booking
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
     <hr class="my-4">
    <div class="row">
        <div class="col-md-12">
            <h5>Legend:</h5>
            <span class="badge bg-success me-2">Available</span>
            <span class="badge bg-danger text-white me-2">Occupied</span>
            <span class="badge bg-info text-dark me-2">Arrival Today</span>
            <span class="badge bg-warning text-dark me-2">Departure Today / Needs Cleaning</span>
            <span class="badge bg-secondary text-white me-2">Maintenance/Cleaning/Out of Order</span>
        </div>
    </div>
</div>
<style>
    .room-status-card { transition: transform 0.2s ease-in-out; }
    .room-status-card:hover { transform: scale(1.03); z-index: 10; }
    .occupancy-details { min-height: 40px; /* Ensure consistent card height for details */ }
</style>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>