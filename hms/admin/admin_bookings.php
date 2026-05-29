<?php
$page_title = "All Bookings";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// This will be very similar to reception_bookings.php
// Key differences for Admin:
// - Might see ALL bookings, not just those assigned to them (if such a concept exists)
// - Might have more powerful actions (e.g., full refund, override status)
// - Might see more financial details directly in the list.

// For this example, let's use the same function as reception for now,
// but you could create an admin-specific getBookings function.
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'all'; // Default to 'all' for admin or 'pending'

// Simplified: Fetch all bookings, or filter by status if tab is set
$all_bookings = [];
$sql_bookings = "
    SELECT b.*, u.full_name as guest_name, r.room_number, rt.type_name as room_type_name, i.invoice_ref, i.status as invoice_status
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN room_types rt ON r.room_type_id = rt.room_type_id
    LEFT JOIN invoices i ON b.invoice_pk = i.invoice_pk
";
$params_bookings = [];

$where_clauses = [];
if ($active_tab !== 'all' && !empty($active_tab)) {
    // Map tab names to one or more database statuses if needed
    $status_map_admin = [
        'pending' => ['pending_confirmation'],
        'confirmed' => ['confirmed'],
        'active' => ['checked_in'], // 'active' might mean checked_in
        'completed' => ['checked_out'],
        'cancelled' => ['cancelled', 'no_show']
    ];
    if (array_key_exists($active_tab, $status_map_admin)) {
        $statuses_for_tab = $status_map_admin[$active_tab];
        $placeholders = rtrim(str_repeat('?,', count($statuses_for_tab)), ',');
        $where_clauses[] = "b.booking_status IN ($placeholders)";
        $params_bookings = array_merge($params_bookings, $statuses_for_tab);
    }
}

if (!empty($search_term)) {
    $where_clauses[] = "(b.booking_id LIKE ? OR u.full_name LIKE ? OR r.room_number LIKE ? OR i.invoice_ref LIKE ?)";
    $term_like = '%' . $search_term . '%';
    array_push($params_bookings, $term_like, $term_like, $term_like, $term_like);
}

if (!empty($where_clauses)) {
    $sql_bookings .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql_bookings .= " ORDER BY b.created_at DESC";

try {
    $stmt_bookings = $pdo->prepare($sql_bookings);
    $stmt_bookings->execute($params_bookings);
    $all_bookings = $stmt_bookings->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Admin Bookings Fetch Error: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load bookings data.";
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <h2 class="mb-4 text-center text-primary"><i class="bi bi-calendar2-week-fill me-2"></i>Booking Management Oversight</h2>
     <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <input type="hidden" name="tab" id="current_admin_booking_tab" value="<?php echo escape($active_tab); ?>">
        <div class="input-group mb-3 input-group-lg">
            <input type="text" name="search" class="form-control" placeholder="Search all bookings..." value="<?php echo escape($search_term); ?>" aria-label="Search Bookings">
            <button class="btn btn-outline-primary" type="submit" id="search-button"><i class="bi bi-search"></i> Search</button>
        </div>
    </form>

    <ul class="nav nav-tabs mb-3">
      <li class="nav-item"><a class="nav-link <?php echo ($active_tab == 'all') ? 'active' : ''; ?>" data-tab-name="all" href="?tab=all<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">All (<?php echo count($all_bookings); ?>)</a></li>
      <li class="nav-item"><a class="nav-link <?php echo ($active_tab == 'pending') ? 'active' : ''; ?>" data-tab-name="pending" href="?tab=pending<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Pending</a></li>
      <li class="nav-item"><a class="nav-link <?php echo ($active_tab == 'confirmed') ? 'active' : ''; ?>" data-tab-name="confirmed" href="?tab=confirmed<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Confirmed</a></li>
      <li class="nav-item"><a class="nav-link <?php echo ($active_tab == 'active') ? 'active' : ''; ?>" data-tab-name="active" href="?tab=active<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Checked-In</a></li>
      <li class="nav-item"><a class="nav-link <?php echo ($active_tab == 'completed') ? 'active' : ''; ?>" data-tab-name="completed" href="?tab=completed<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Checked-Out</a></li>
      <li class="nav-item"><a class="nav-link <?php echo ($active_tab == 'cancelled') ? 'active' : ''; ?>" data-tab-name="cancelled" href="?tab=cancelled<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Cancelled/No Show</a></li>
    </ul>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($all_bookings) && ($active_tab == 'all' || !empty($search_term) || !empty($active_tab)) ): ?>
                 <p class="text-center p-4 lead text-muted">
                    <?php if(!empty($search_term)): ?>
                        No bookings found matching your search criteria "<?php echo escape($search_term); ?>".
                    <?php elseif($active_tab !== 'all'): ?>
                        No bookings found in the "<?php echo escape(ucfirst($active_tab)); ?>" category.
                    <?php else: ?>
                        There are currently no bookings in the system.
                    <?php endif; ?>
                </p>
            <?php elseif (!empty($all_bookings)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-light">
                        <tr class="text-center">
                            <th>BK ID</th>
                            <th>Invoice</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Type</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Status</th>
                            <th>Inv. Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_bookings as $booking): ?>
                        <tr class="text-center">
                            <td>BK-<?php echo escape($booking['booking_id']); ?></td>
                            <td><?php echo escape($booking['invoice_ref'] ?: 'N/A'); ?></td>
                            <td class="text-start"><?php echo escape($booking['guest_name']); ?></td>
                            <td><?php echo escape($booking['room_number']); ?></td>
                            <td><?php echo escape($booking['room_type_name']); ?></td>
                            <td><?php echo escape(date('M d, Y', strtotime($booking['check_in_date']))); ?></td>
                            <td><?php echo escape(date('M d, Y', strtotime($booking['check_out_date']))); ?></td>
                            <td>
                                <span class="badge fs-6 bg-<?php echo ($booking['booking_status'] == 'pending_confirmation' ? 'warning text-dark' : ($booking['booking_status'] == 'confirmed' ? 'success' : ($booking['booking_status'] == 'checked_in' ? 'info text-dark' : ($booking['booking_status'] == 'checked_out' ? 'secondary' : 'danger')))); ?>">
                                    <?php echo escape(ucwords(str_replace('_', ' ', $booking['booking_status']))); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge fs-6 bg-<?php echo ($booking['invoice_status'] == 'pending' ? 'warning text-dark' : ($booking['invoice_status'] == 'paid' ? 'success' : 'light text-dark border')); ?>">
                                    <?php echo escape(ucfirst($booking['invoice_status'] ?: 'N/A')); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <!-- Admin might have different actions than reception -->
                                <a href="<?php echo BASE_URL; ?>/reception/booking_details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-outline-primary" title="View Details">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                                <!-- Add more admin-specific actions: e.g., edit booking, cancel with override, manage payment -->
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Add Pagination if many bookings -->
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const currentTabHiddenInput = document.getElementById('current_admin_booking_tab');
        const navLinks = document.querySelectorAll('.nav-tabs .nav-link'); // Target .nav-tabs for this page
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if(currentTabHiddenInput) {
                    currentTabHiddenInput.value = this.dataset.tabName;
                }
            });
        });
    });
</script>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>