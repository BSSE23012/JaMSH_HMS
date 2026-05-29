<?php
$active_page = basename($_SERVER['PHP_SELF']);
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config.php';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-secondary shadow-sm"> <!-- Changed color for reception -->
    <div class="container">
      <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>/reception/reception_bookings.php">
        <i class="bi bi-person-badge-fill me-2"></i>Reception Desk
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavReception" aria-controls="navbarNavReception" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNavReception">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'reception_bookings.php' || $active_page == 'booking_details.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/reception/reception_bookings.php">
                <i class="bi bi-calendar-week-fill me-1"></i>Bookings
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'reception_services.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/reception/reception_services.php">
                <i class="bi bi-bell-concierge-fill me-1"></i>Service Requests
            </a>
          </li>
          <!-- Add other reception-specific links if needed, e.g., Quick Check-in/Out, Room Status -->
          <li class="nav-item ms-lg-3">
            <a class="nav-link" href="<?php echo BASE_URL; ?>/auth/logout.php">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
          </li>
        </ul>
      </div>
    </div>
</nav>