<?php
$active_page = basename($_SERVER['PHP_SELF']); // Gets the current page filename
if (!defined('BASE_URL')) {
    // This should ideally not happen if header.php includes config.php
    require_once __DIR__ . '/../config.php';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>/admin/admin_dashboard.php">
        <i class="bi bi-shield-lock-fill me-2"></i>Admin Panel
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavAdmin" aria-controls="navbarNavAdmin" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNavAdmin">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'admin_dashboard.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_dashboard.php">
                <i class="bi bi-grid-1x2-fill me-1"></i>Dashboard
            </a>
        </li>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?php echo in_array($active_page, ['admin_rooms.php', 'admin_room_types.php', 'admin_view_status.php']) ? 'active fw-semibold' : ''; ?>" href="#" id="roomManagementDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-door-open-fill me-1"></i>Rooms
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="roomManagementDropdown">
                <li><a class="dropdown-item <?php echo ($active_page == 'admin_rooms.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_rooms.php">Manage Rooms</a></li>
                <li><a class="dropdown-item <?php echo ($active_page == 'admin_room_types.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_room_types.php">Manage Room Types</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item <?php echo ($active_page == 'admin_view_status.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_view_status.php">Room Status Overview</a></li>
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'admin_bookings.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_bookings.php">
                <i class="bi bi-calendar-check-fill me-1"></i>Bookings
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'admin_services_master.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_services_master.php">
                <i class="bi bi-box-seam-fill me-1"></i>Hotel Services
            </a>
        </li>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?php echo in_array($active_page, ['admin_guests.php', 'admin_users.php']) ? 'active fw-semibold' : ''; ?>" href="#" id="userManagementDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-people-fill me-1"></i>Users
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userManagementDropdown">
                <li><a class="dropdown-item <?php echo ($active_page == 'admin_guests.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_guests.php">Guest Management</a></li>
                <li><a class="dropdown-item <?php echo ($active_page == 'admin_users.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_users.php">Staff Management</a></li>
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($active_page == 'admin_reports.php') ? 'active fw-semibold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/admin_reports.php">
                <i class="bi bi-bar-chart-line-fill me-1"></i>Reports
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="<?php echo BASE_URL; ?>/auth/logout.php">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </li>
      </ul>
    </div>
  </div>
</nav>