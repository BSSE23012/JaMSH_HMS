<?php
$active_page = basename($_SERVER['PHP_SELF']);
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config.php';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?php echo BASE_URL; ?>/guest/guest_dashboard.php">
        <i class="bi bi-house-heart-fill me-2"></i>Hotel Guest Portal
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavGuest" aria-controls="navbarNavGuest" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNavGuest">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'guest_dashboard.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/guest/guest_dashboard.php">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'guest_rooms.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/guest/guest_rooms.php">
                <i class="bi bi-door-closed-fill me-1"></i>Rooms
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'guest_services.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/guest/guest_services.php">
                <i class="bi bi-bell-fill me-1"></i>Services
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'guest_booking.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/guest/guest_booking.php">
                <i class="bi bi-journal-bookmark-fill me-1"></i>My Bookings
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'guest_payment.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/guest/guest_payment.php">
                <i class="bi bi-credit-card-fill me-1"></i>Payments
            </a>
        </li>
         <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?php echo ($active_page == 'guest_profile.php') ? 'active fw-semibold' : ''; ?>" href="#" id="guestProfileDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle me-1"></i><?php echo isset($_SESSION['full_name']) ? escape(explode(' ', $_SESSION['full_name'])[0]) : 'Profile'; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="guestProfileDropdown">
                <li><a class="dropdown-item <?php echo ($active_page == 'guest_profile.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/guest/guest_profile.php"><i class="bi bi-person-fill-gear me-2"></i>Edit Profile</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>