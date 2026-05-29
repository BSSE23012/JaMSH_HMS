<?php
$page_title = "Admin Dashboard";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// Fetch some quick stats (examples)
$total_bookings = 0;
$pending_bookings_count = 0;
$active_guests_count = 0;
$available_rooms_count = 0;

try {
    $stmt_total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status NOT IN ('cancelled', 'no_show')");
    $total_bookings = $stmt_total_bookings->fetchColumn();

    $stmt_pending_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending_confirmation'");
    $pending_bookings_count = $stmt_pending_bookings->fetchColumn();

    $stmt_active_guests = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE booking_status = 'checked_in'");
    $active_guests_count = $stmt_active_guests->fetchColumn();

    // Available rooms: status 'available' AND not currently checked_in for today
    $stmt_available_rooms = $pdo->query("
        SELECT COUNT(r.room_id) 
        FROM rooms r
        WHERE r.status = 'available' 
        AND NOT EXISTS (
            SELECT 1 FROM bookings b 
            WHERE b.room_id = r.room_id 
            AND b.booking_status = 'checked_in' 
            AND CURDATE() BETWEEN b.check_in_date AND DATE_SUB(b.check_out_date, INTERVAL 1 DAY) -- occupied until day before checkout
        )
    ");
    $available_rooms_count = $stmt_available_rooms->fetchColumn();

} catch (PDOException $e) {
    error_log("Admin Dashboard Stats Error: " . $e->getMessage());
    // Set a session error or display a less critical error message if stats fail
    $_SESSION['error_message'] = "Could not load all dashboard statistics.";
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>

<!-- Admin Hero/Welcome Section -->
<div class="bg-light p-5 rounded-lg mb-4 shadow-sm">
  <div class="container">
    <h1 class="display-4 fw-bold">Administrator Dashboard</h1>
    <p class="lead col-md-8 fs-4">Welcome, <?php echo escape($_SESSION['full_name']); ?>! Manage all aspects of the Hotel Management System from here.</p>
  </div>
</div>

<div class="container my-4">
    <!-- Quick Stats Row -->
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-primary shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="card-title text-uppercase mb-0">Active Bookings</h5>
                            <span class="h2 fw-bold mb-0"><?php echo $total_bookings; ?></span>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-check-fill fs-1 text-white-50"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo BASE_URL; ?>/admin/admin_bookings.php" class="text-white stretched-link small">View Details <i class="bi bi-arrow-right-circle"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card text-dark bg-warning shadow h-100">
                <div class="card-body">
                     <div class="row align-items-center">
                        <div class="col">
                            <h5 class="card-title text-uppercase mb-0">Pending Requests</h5>
                            <span class="h2 fw-bold mb-0"><?php echo $pending_bookings_count; ?></span>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-hourglass-split fs-1 text-dark-50"></i>
                        </div>
                    </div>
                </div>
                 <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo BASE_URL; ?>/admin/admin_bookings.php?tab=pending" class="text-dark stretched-link small">View Details <i class="bi bi-arrow-right-circle"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-success shadow h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="card-title text-uppercase mb-0">Checked-In Guests</h5>
                            <span class="h2 fw-bold mb-0"><?php echo $active_guests_count; ?></span>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-person-check-fill fs-1 text-white-50"></i>
                        </div>
                    </div>
                </div>
                 <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo BASE_URL; ?>/admin/admin_bookings.php?tab=checked_in" class="text-white stretched-link small">View Details <i class="bi bi-arrow-right-circle"></i></a>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-info shadow h-100">
                <div class="card-body">
                     <div class="row align-items-center">
                        <div class="col">
                            <h5 class="card-title text-uppercase mb-0">Rooms Available</h5>
                            <span class="h2 fw-bold mb-0"><?php echo $available_rooms_count; ?></span>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-door-open-fill fs-1 text-white-50"></i>
                        </div>
                    </div>
                </div>
                 <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo BASE_URL; ?>/admin/admin_view_status.php" class="text-white stretched-link small">View Status <i class="bi bi-arrow-right-circle"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Features Section -->
    <h3 class="mb-4 text-secondary">Management Sections</h3>
    <div class="row g-4 justify-content-center">
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4 d-flex flex-column">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-tags-fill"></i></div>
              <h5 class="card-title">Room Type Management</h5>
              <p class="card-text small text-muted flex-grow-1">Define room categories, set base prices, and manage descriptions (e.g., Standard, Deluxe, Suite).</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_room_types.php" class="btn btn-outline-primary stretched-link mt-auto">Manage Room Types</a>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4 d-flex flex-column">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-door-closed-fill"></i></div>
              <h5 class="card-title">Room Management</h5>
              <p class="card-text small text-muted flex-grow-1">Add or edit individual rooms, assign them a type, and update their physical status (e.g., Available, Maintenance).</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_rooms.php" class="btn btn-outline-secondary stretched-link mt-auto">Manage Rooms</a>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-calendar2-week-fill"></i></div>
              <h5 class="card-title">Booking Management</h5>
              <p class="card-text small text-muted">Oversee all bookings, manage statuses, and view detailed booking information.</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_bookings.php" class="btn btn-outline-primary stretched-link mt-auto">View All Bookings</a>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-person-lines-fill"></i></div>
              <h5 class="card-title">Guest Management</h5>
              <p class="card-text small text-muted">Access guest history, contact details, and manage loyalty information.</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_guests.php" class="btn btn-outline-primary stretched-link mt-auto">Manage Guests</a>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-graph-up-arrow"></i></div>
              <h5 class="card-title">Reporting & Analytics</h5>
              <p class="card-text small text-muted">Generate revenue summaries, occupancy reports, and service usage statistics.</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_reports.php" class="btn btn-outline-primary stretched-link mt-auto">View Reports</a>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-box-seam-fill"></i></div>
              <h5 class="card-title">Hotel Services Catalog</h5>
              <p class="card-text small text-muted">Define and manage the list of services offered by the hotel and their prices.</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_services_master.php" class="btn btn-outline-primary stretched-link mt-auto">Manage Hotel Services</a>
            </div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="card feature-card shadow-sm h-100 hover-lift">
            <div class="card-body text-center p-4">
              <div class="fs-1 text-primary mb-3"><i class="bi bi-people-fill"></i></div>
              <h5 class="card-title">Staff User Accounts</h5>
              <p class="card-text small text-muted">Manage administrator and receptionist user accounts and their permissions.</p>
              <a href="<?php echo BASE_URL; ?>/admin/admin_users.php" class="btn btn-outline-primary stretched-link mt-auto">Manage Staff</a>
            </div>
          </div>
        </div>
    </div>
</div>
<style>
    .hover-lift:hover {
        transform: translateY(-5px);
        box-shadow: 0 1rem 3rem rgba(0,0,0,.175)!important;
    }
    .feature-card { transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out; }
</style>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>