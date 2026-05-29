<?php
// Set the content type to application/json for AJAX responses
header('Content-Type: application/json');

// It's good practice to have config loaded for constants like BASE_URL or DB credentials,
// even if this specific script doesn't directly use BASE_URL for output.
// db.php will require it.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php'; // Establishes $pdo
require_once __DIR__ . '/../includes/functions.php'; // For escape() or other helpers if needed

// --- Get and Sanitize Input Parameters ---
$room_type_id_filter = isset($_GET['room_type_id']) && !empty($_GET['room_type_id']) ? (int)$_GET['room_type_id'] : null;
$check_in_date_str = isset($_GET['check_in_date']) ? trim($_GET['check_in_date']) : null;
$check_out_date_str = isset($_GET['check_out_date']) ? trim($_GET['check_out_date']) : null;

// --- Validate Input ---
if (empty($check_in_date_str) || empty($check_out_date_str)) {
    echo json_encode(['error' => true, 'message' => 'Check-in and Check-out dates are mandatory.']);
    exit;
}

$check_in_date = DateTime::createFromFormat('Y-m-d', $check_in_date_str);
$check_out_date = DateTime::createFromFormat('Y-m-d', $check_out_date_str);
$today = new DateTime('today'); // To prevent booking in the past

if (!$check_in_date || $check_in_date->format('Y-m-d') !== $check_in_date_str ||
    !$check_out_date || $check_out_date->format('Y-m-d') !== $check_out_date_str) {
    echo json_encode(['error' => true, 'message' => 'Invalid date format. Please use YYYY-MM-DD.']);
    exit;
}

if ($check_in_date >= $check_out_date) {
    echo json_encode(['error' => true, 'message' => 'Check-out date must be after the check-in date.']);
    exit;
}

if ($check_in_date < $today) {
    echo json_encode(['error' => true, 'message' => 'Check-in date cannot be in the past.']);
    exit;
}

// --- Query the Database for Available Rooms ---
try {
    // The core of the query: select rooms that are 'available' and DO NOT have overlapping bookings
    // within the specified date range.
    // Overlap condition:
    // (ExistingBookStart < DesiredBookEnd) AND (ExistingBookEnd > DesiredBookStart)
    $sql = "
        SELECT 
            r.room_id, 
            r.room_number, 
            rt.type_name, 
            rt.description, 
            rt.base_price_per_night, 
            rt.image_url
        FROM rooms r
        JOIN room_types rt ON r.room_type_id = rt.room_type_id
        WHERE r.status = 'available' 
        AND r.room_id NOT IN (
            SELECT b.room_id
            FROM bookings b
            WHERE b.room_id IS NOT NULL  -- Ensure room_id is not NULL in bookings
            AND b.booking_status NOT IN ('cancelled', 'no_show', 'pending_payment') -- Consider which statuses make a room unavailable
            AND (
                (b.check_in_date < :check_out_date_param AND b.check_out_date > :check_in_date_param)
            )
        )
    ";

    $params = [
        ':check_in_date_param' => $check_in_date->format('Y-m-d'),
        ':check_out_date_param' => $check_out_date->format('Y-m-d')
    ];

    if ($room_type_id_filter !== null) {
        $sql .= " AND r.room_type_id = :room_type_id_param";
        $params[':room_type_id_param'] = $room_type_id_filter;
    }

    $sql .= " ORDER BY rt.base_price_per_night ASC, r.room_number ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $available_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // For image_url, ensure it's a relative path from the project root for client-side rendering
    // The JS in guest_rooms.php typically prepends BASE_URL if image_url is relative from root.
    // If image_url stored is already a full URL or relative from webroot, this adjustment might not be needed.
    // The current JS in guest_rooms.php expects image_url to be relative from project root like 'assets/img/room_types/image.jpg'.
    // If your DB stores it as './assets/img/room_types/image.jpg', the JS `replace(/^\.\//, '')` handles it.
    
    echo json_encode($available_rooms); // Send the array of available rooms as JSON

} catch (PDOException $e) {
    error_log("API Error (get_available_rooms): " . $e->getMessage());
    echo json_encode(['error' => true, 'message' => 'A database error occurred while fetching rooms. Please try again later. (Ref: AGAR01)']);
} catch (Exception $e) {
    error_log("API General Error (get_available_rooms): " . $e->getMessage());
    echo json_encode(['error' => true, 'message' => 'An unexpected error occurred. (Ref: AGAR02)']);
}
?>