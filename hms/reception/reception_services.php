<?php
$page_title = "Manage Service Requests";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('receptionist');

$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending'; // Default to pending

function getServiceRequestsByStatus($pdo, $status_array, $searchTerm) {
    if (!is_array($status_array)) {
        $status_array = [$status_array];
    }
    $placeholders = rtrim(str_repeat('?,', count($status_array)), ',');

    $sql = "SELECT bs.*, u.full_name as guest_name, s.service_name, r.room_number, i.invoice_ref
            FROM booked_services bs
            JOIN users u ON bs.user_id = u.user_id
            JOIN services s ON bs.service_id = s.service_id
            LEFT JOIN rooms r ON bs.room_id = r.room_id
            LEFT JOIN invoices i ON bs.invoice_pk = i.invoice_pk
            WHERE bs.status IN ($placeholders)";
    
    $params = $status_array;

    if (!empty($searchTerm)) {
        $sql .= " AND (i.invoice_ref LIKE ? OR u.full_name LIKE ? OR r.room_number LIKE ? OR s.service_name LIKE ?)";
        $term_param = '%' . $searchTerm . '%';
        array_push($params, $term_param, $term_param, $term_param, $term_param);
    }
    $sql .= " ORDER BY bs.requested_datetime DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$pending_services = [];
$confirmed_services = [];
$completed_services = [];
$cancelled_services = [];

if ($active_tab === 'pending') {
    $pending_services = getServiceRequestsByStatus($pdo, ['requested'], $search_term);
} elseif ($active_tab === 'confirmed') {
    $confirmed_services = getServiceRequestsByStatus($pdo, ['confirmed', 'in_progress'], $search_term);
} elseif ($active_tab === 'completed') {
    $completed_services = getServiceRequestsByStatus($pdo, ['completed'], $search_term);
} elseif ($active_tab === 'cancelled') {
    $cancelled_services = getServiceRequestsByStatus($pdo, ['cancelled'], $search_term);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_reception.php';
?>
<div class="container py-5">
    <h2 class="mb-4 text-center text-primary">Guest Service Requests</h2>
    <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <input type="hidden" name="tab" id="current_service_tab_input" value="<?php echo htmlspecialchars($active_tab); ?>">
        <div class="input-group mb-3">
            <input type="text" name="search" class="form-control" placeholder="Search by Invoice, Guest, Room, Service, Status" value="<?php echo htmlspecialchars($search_term); ?>" aria-label="Search">
            <button class="btn btn-outline-secondary" type="submit">Search</button>
        </div>
    </form>

    <ul class="nav nav-pills mb-3" id="pills-tab-services" role="tablist">
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'pending') ? 'active' : ''; ?>" data-tab-name="pending" href="?tab=pending<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Pending (<?php echo count($pending_services);?>)</a>
      </li>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'confirmed') ? 'active' : ''; ?>" data-tab-name="confirmed" href="?tab=confirmed<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Confirmed/In Progress (<?php echo count($confirmed_services);?>)</a>
      </li>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'completed') ? 'active' : ''; ?>" data-tab-name="completed" href="?tab=completed<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Completed (<?php echo count($completed_services);?>)</a>
      </li>
      <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo ($active_tab == 'cancelled') ? 'active' : ''; ?>" data-tab-name="cancelled" href="?tab=cancelled<?php echo $search_term ? '&search='.urlencode($search_term) : ''; ?>">Cancelled (<?php echo count($cancelled_services);?>)</a>
      </li>
    </ul>

    <div class="tab-content" id="pills-tabContent-services">
      <?php
      $service_tabs_data = [
          'pending' => ['label' => 'Pending', 'data' => $pending_services, 'badge_class' => 'bg-warning text-dark'],
          'confirmed' => ['label' => 'Confirmed / In Progress', 'data' => $confirmed_services, 'badge_map' => ['confirmed' => 'bg-info text-dark', 'in_progress' => 'bg-primary']],
          'completed' => ['label' => 'Completed', 'data' => $completed_services, 'badge_class' => 'bg-success'],
          'cancelled' => ['label' => 'Cancelled', 'data' => $cancelled_services, 'badge_class' => 'bg-danger']
      ];

      foreach ($service_tabs_data as $tab_key => $tab_info):
      ?>
      <div class="tab-pane fade <?php echo ($active_tab == $tab_key) ? 'show active' : ''; ?>" id="services-<?php echo $tab_key; ?>" role="tabpanel">
        <h4 class="mb-3"><?php echo $tab_info['label']; ?> Service Requests</h4>
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle text-center">
            <thead class="table-dark">
              <tr><th>#</th><th>Req. ID</th><th>Invoice</th><th>Guest</th><th>Service</th><th>Requested On</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php if (!empty($tab_info['data'])): $count = 1; foreach ($tab_info['data'] as $service): ?>
              <tr>
                <td><?php echo $count++; ?></td>
                <td>SRV-<?php echo htmlspecialchars($service['booked_service_id']); ?></td>
                <td><?php echo htmlspecialchars($service['invoice_ref'] ?: 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($service['guest_name']); ?></td>
                <td><?php echo htmlspecialchars($service['room_number'] ?: 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                <td><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($service['requested_datetime']))); ?></td>
                <td>
                    <span class="badge <?php echo isset($tab_info['badge_map']) ? $tab_info['badge_map'][$service['status']] : $tab_info['badge_class']; ?>">
                        <?php echo ucwords(str_replace('_', ' ', $service['status'])); ?>
                    </span>
                </td>
                <td>
                  <?php if ($service['status'] === 'requested'): ?>
                  <form action="<?php echo BASE_URL; ?>/reception/actions/update_service_status.php" method="POST" class="d-inline">
                      <input type="hidden" name="booked_service_id" value="<?php echo $service['booked_service_id']; ?>">
                      <input type="hidden" name="new_status" value="confirmed">
                      <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                      <button type="submit" class="btn btn-info btn-sm text-dark mb-1">Confirm</button>
                  </form>
                  <form action="<?php echo BASE_URL; ?>/reception/actions/update_service_status.php" method="POST" class="d-inline">
                      <input type="hidden" name="booked_service_id" value="<?php echo $service['booked_service_id']; ?>">
                      <input type="hidden" name="new_status" value="cancelled">
                      <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                      <button type="submit" class="btn btn-danger btn-sm mb-1">Cancel</button>
                  </form>
                  <?php elseif ($service['status'] === 'confirmed'): ?>
                  <form action="<?php echo BASE_URL; ?>/reception/actions/update_service_status.php" method="POST" class="d-inline">
                      <input type="hidden" name="booked_service_id" value="<?php echo $service['booked_service_id']; ?>">
                      <input type="hidden" name="new_status" value="in_progress">
                      <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                      <button type="submit" class="btn btn-primary btn-sm mb-1">Mark In Progress</button>
                  </form>
                   <form action="<?php echo BASE_URL; ?>/reception/actions/update_service_status.php" method="POST" class="d-inline">
                      <input type="hidden" name="booked_service_id" value="<?php echo $service['booked_service_id']; ?>">
                      <input type="hidden" name="new_status" value="completed">
                       <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                      <button type="submit" class="btn btn-success btn-sm mb-1">Mark Completed</button>
                  </form>
                  <?php elseif ($service['status'] === 'in_progress'): ?>
                  <form action="<?php echo BASE_URL; ?>/reception/actions/update_service_status.php" method="POST" class="d-inline">
                      <input type="hidden" name="booked_service_id" value="<?php echo $service['booked_service_id']; ?>">
                      <input type="hidden" name="new_status" value="completed">
                      <input type="hidden" name="current_tab_name" value="<?php echo $tab_key; ?>">
                      <button type="submit" class="btn btn-success btn-sm mb-1">Mark Completed</button>
                  </form>
                  <?php else: ?>
                     <button class="btn btn-secondary btn-sm mb-1" disabled>No Actions</button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; else: ?>
              <tr><td colspan="9">No service requests in this category.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const currentTabHiddenInput = document.getElementById('current_service_tab_input');
        const navLinks = document.querySelectorAll('#pills-tab-services .nav-link');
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