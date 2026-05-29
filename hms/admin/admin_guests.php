<?php
$page_title = "Guest Management";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$search_guest_term = isset($_GET['search_guest']) ? trim($_GET['search_guest']) : '';

$guests_list = [];
try {
    $sql_guests = "
        SELECT u.user_id, u.full_name, u.email, u.phone_number, u.loyalty_points, u.created_at,
               (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.user_id AND b.booking_status NOT IN ('cancelled', 'no_show')) as total_bookings,
               (SELECT MAX(b.check_out_date) FROM bookings b WHERE b.user_id = u.user_id AND b.booking_status = 'checked_out') as last_stay_checkout
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        WHERE r.role_name = 'guest'
    ";
    $params_guests = [];

    if (!empty($search_guest_term)) {
        $sql_guests .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone_number LIKE ?)";
        $term_like = '%' . $search_guest_term . '%';
        array_push($params_guests, $term_like, $term_like, $term_like);
    }
    $sql_guests .= " ORDER BY u.full_name ASC";

    $stmt_guests = $pdo->prepare($sql_guests);
    $stmt_guests->execute($params_guests);
    $guests_list = $stmt_guests->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Admin Guests List Error: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load guest information.";
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-person-lines-fill me-2"></i>Guest Management</h2>
        <!-- Add button for "Add Guest Manually" if needed -->
    </div>

    <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="mb-4">
        <div class="input-group input-group-lg">
            <input type="text" name="search_guest" class="form-control" placeholder="Search guests by Name, Email, or Phone..." value="<?php echo escape($search_guest_term); ?>">
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Search Guests</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
           <h5 class="mb-0">Registered Guests (<?php echo count($guests_list); ?>)</h5>
           <!-- Export button can be added here -->
        </div>
        <div class="card-body p-0">
            <?php if (empty($guests_list)): ?>
                <p class="text-center p-4 lead text-muted">
                    <?php if(!empty($search_guest_term)): ?>
                        No guests found matching "<?php echo escape($search_guest_term); ?>".
                    <?php else: ?>
                        No guests registered in the system yet.
                    <?php endif; ?>
                </p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Guest ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Total Bookings</th>
                            <th>Last Stay (Checkout)</th>
                            <th>Loyalty Points</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($guests_list as $guest): ?>
                        <tr>
                            <td>GUEST-<?php echo escape($guest['user_id']); ?></td>
                            <td class="fw-bold"><?php echo escape($guest['full_name']); ?></td>
                            <td><?php echo escape($guest['email']); ?></td>
                            <td><?php echo escape($guest['phone_number'] ?: 'N/A'); ?></td>
                            <td class="text-center"><?php echo escape($guest['total_bookings']); ?></td>
                            <td class="text-center"><?php echo $guest['last_stay_checkout'] ? escape(date('M d, Y', strtotime($guest['last_stay_checkout']))) : 'N/A'; ?></td>
                            <td class="text-center fw-bold text-success"><?php echo escape($guest['loyalty_points']); ?> pts</td>
                            <td class="text-end">
                                <!-- FIX: Link points to the new dedicated guest edit page -->
                                <a href="<?php echo BASE_URL; ?>/admin/admin_edit_guest.php?id=<?php echo $guest['user_id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Guest Profile">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>/admin/admin_bookings.php?search=<?php echo urlencode($guest['email']); ?>" class="btn btn-sm btn-outline-info" title="View Guest Bookings">
                                    <i class="bi bi-journal-richtext"></i>
                                </a>
                                <!-- Add more actions: e.g., View Full History, Manage Loyalty -->
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php if (!empty($guests_list)): ?>
        <div class="card-footer text-muted small">
            Displaying <?php echo count($guests_list); ?> guest(s). Consider pagination for larger datasets.
        </div>
        <?php endif; ?>
    </div>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>