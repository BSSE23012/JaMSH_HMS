<?php
$page_title = "Manage Bookings";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('receptionist');

$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending'; // Default to pending

function getBookingsByStatus($pdo, $status_param, $searchTerm) {
    // $status_param can be a single string or an array of statuses
    $statuses = is_array($status_param) ? $status_param : [$status_param];
    $placeholders = rtrim(str_repeat('?,', count($statuses)), ',');

    $sql = "SELECT b.*, u.full_name as guest_name, r.room_number, rt.type_name as room_type_name, i.invoice_ref
            FROM bookings b
            JOIN users u ON b.user_id = u.user_id
            JOIN rooms r ON b.room_id = r.room_id
            JOIN room_types rt ON r.room_type_id = rt.room_type_id
            LEFT JOIN invoices i ON b.invoice_pk = i.invoice_pk
            WHERE b.booking_status IN ($placeholders)";
    
    $params = $statuses;

    if (!empty($searchTerm)) {
        // Simplified search: Invoice ID (use booking_id as proxy if invoice_ref not always there), Guest Name, Room Number, Room Type
        $sql .= " AND (b.booking_id LIKE ? OR u.full_name LIKE ? OR r.room_number LIKE ? OR rt.type_name LIKE ? OR i.invoice_ref LIKE ? OR b.check_in_date LIKE ? OR b.check_out_date LIKE ?)";
        $term_like = '%' . $searchTerm . '%';
        array_push($params, $term_like, $term_like, $term_like, $term_like, $term_like, $term_like, $term_like);
    }
    $sql .= " ORDER BY b.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$pending_bookings = [];
$confirmed_bookings = [];
$cancelled_bookings = [];
$checked_in_bookings = [];
$checked_out_bookings = [];


if ($active_tab === 'pending') {
    $pending_bookings = getBookingsByStatus($pdo, 'pending_confirmation', $search_term);
} elseif ($active_tab === 'confirmed') {
    $confirmed_bookings = getBookingsByStatus($pdo, 'confirmed', $search_term);
} elseif ($active_tab === 'checked_in') {
    $checked_in_bookings = getBookingsByStatus($pdo, 'checked_in', $search_term);
} elseif ($active_tab === 'checked_out') {
    $checked_out_bookings = getBookingsByStatus($pdo, 'checked_out', $search_term);
} elseif ($active_tab === 'cancelled') {
     $cancelled_bookings = getBookingsByStatus($pdo, ['cancelled', 'no_show'], $search_term);
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_reception.php';
?>

<div class="container py-5">
    <h2 class="mb-4 text-center text-primary">Room Bookings Management</h2>
    <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <input type="hidden" name="tab" id="current_tab_input" value="<?php echo htmlspecialchars($active_tab); ?>">
        <div class="input-group mb-3">
            <input type="text" name="search" class="form-control" placeholder="Search by Booking ID, Invoice, Guest, Room, Dates, Status" value="<?php echo htmlspecialchars($search_term); ?>" aria-label="Search">
            <button class="btn btn-outline-secondary" type="submit" id="search-button">Search</button>
        </div>
    </form>

    <ul class="nav nav-pills mb-3" id="pills-tab-bookings" role="tablist">
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'pending') ? 'active' : ''; ?>" data-tab-name="pending" href="?tab=pending<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Pending (<?php echo count($pending_bookings); ?>)</a>
      </li>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'confirmed') ? 'active' : ''; ?>" data-tab-name="confirmed" href="?tab=confirmed<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Confirmed (<?php echo count($confirmed_bookings); ?>)</a>
      </li>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'checked_in') ? 'active' : ''; ?>" data-tab-name="checked_in" href="?tab=checked_in<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Checked-In (<?php echo count($checked_in_bookings); ?>)</a>
      </li>
       <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'checked_out') ? 'active' : ''; ?>" data-tab-name="checked_out" href="?tab=checked_out<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Checked-Out (<?php echo count($checked_out_bookings); ?>)</a>
      </li>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'cancelled') ? 'active' : ''; ?>" data-tab-name="cancelled" href="?tab=cancelled<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Cancelled/No Show (<?php echo count($cancelled_bookings); ?>)</a>
      </li>
    </ul>

    <div class="tab-content" id="pills-tabContent-bookings">
      <?php
      $tabs_data = [
          'pending' => ['label' => 'Pending Confirmation', 'data' => $pending_bookings, 'badge_class' => 'bg-warning text-dark'],
          'confirmed' => ['label' => 'Confirmed', 'data' => $confirmed_bookings, 'badge_class' => 'bg-success'],
          'checked_in' => ['label' => 'Checked-In', 'data' => $checked_in_bookings, 'badge_class' => 'bg-info text-dark'],
          'checked_out' => ['label' => 'Checked-Out', 'data' => $checked_out_bookings, 'badge_class' => 'bg-secondary'],
          'cancelled' => ['label' => 'Cancelled/No Show', 'data' => $cancelled_bookings, 'badge_class' => 'bg-danger']
      ];

      foreach ($tabs_data as $tab_key => $tab_info):
      ?>
      <div class="tab-pane fade <?php echo ($active_tab == $tab_key) ? 'show active' : ''; ?>" id="bookings-<?php echo $tab_key; ?>" role="tabpanel">
        <h4 class="mb-3"><?php echo $tab_info['label']; ?> Bookings</h4>
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle text-center">
            <thead class="table-dark">
              <tr>
                <th>#</th>
                <th>Booking ID</th>
                <th>Invoice Ref</th>
                <th>Guest Name</th>
                <th>Room</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($tab_info['data'])): $count = 1; ?>
                <?php foreach ($tab_info['data'] as $booking): ?>
                <tr>
                  <td><?php echo $count++; ?></td>
                  <td>BK-<?php echo htmlspecialchars($booking['booking_id']); ?></td>
                  <td><?php echo htmlspecialchars($booking['invoice_ref'] ?: 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($booking['guest_name']); ?></td>
                  <td><?php echo htmlspecialchars($booking['room_number'] . ' - ' . $booking['room_type_name']); ?></td>
                  <td><?php echo htmlspecialchars(date('M d, Y', strtotime($booking['check_in_date']))); ?></td>
                  <td><?php echo htmlspecialchars(date('M d, Y', strtotime($booking['check_out_date']))); ?></td>
                  <td><span class="badge <?php echo $tab_info['badge_class']; ?>"><?php echo ucwords(str_replace('_', ' ', $booking['booking_status'])); ?></span></td>
                  <td>
                    <a href="<?php echo BASE_URL; ?>/reception/booking_details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-primary btn-sm mb-1">Details</a>
                    <?php if ($booking['booking_status'] === 'pending_confirmation'): ?>
                    <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" style="display:inline-block;">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="new_status" value="confirmed">
                        <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                        <button type="submit" class="btn btn-success btn-sm mb-1">Confirm</button>
                    </form>
                    <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" style="display:inline-block;">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="new_status" value="cancelled">
                        <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                        <button type="submit" class="btn btn-danger btn-sm mb-1">Cancel</button>
                    </form>
                    <?php elseif ($booking['booking_status'] === 'confirmed'): ?>
                     <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" style="display:inline-block;">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="new_status" value="checked_in">
                        <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                        <button type="submit" class="btn btn-info btn-sm text-dark mb-1">Check-In</button>
                    </form>
                     <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" style="display:inline-block;">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="new_status" value="no_show">
                        <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                        <button type="submit" class="btn btn-warning btn-sm text-dark mb-1" title="Mark as No Show">No Show</button>
                    </form>
                    <?php elseif ($booking['booking_status'] === 'checked_in'): ?>
                     <form action="<?php echo BASE_URL; ?>/reception/actions/update_booking_status.php" method="POST" style="display:inline-block;">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <input type="hidden" name="new_status" value="checked_out">
                        <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                        <button type="submit" class="btn btn-warning btn-sm text-dark mb-1">Check-Out</button>
                    </form>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="9">No bookings found in this category.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
</div>
<script>
    // To keep the search term in the tab links when switching tabs via JS (if Bootstrap's default is overridden)
    // Or, more simply, just rely on the server-side generation of tab links with search params.
    // The current PHP code already handles maintaining search term in tab links.
    // This script can set the hidden input for the form if search is done via JS/AJAX.
    document.addEventListener('DOMContentLoaded', function() {
        const currentTabHiddenInput = document.getElementById('current_tab_input');
        const navLinks = document.querySelectorAll('#pills-tab-bookings .nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                // If you were doing AJAX tab switching, you'd update the hidden input here.
                // For full page reloads, the PHP handles it.
                // For the search form to remember the active tab:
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