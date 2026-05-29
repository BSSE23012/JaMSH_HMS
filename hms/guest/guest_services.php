<?php
$page_title = "Hotel Services";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('guest');
$user_id = $_SESSION['user_id'];

generateCsrfToken();

// --- NEW LOGIC: First, check if the user has an active booking ---
$user_active_bookings = [];
try {
    $stmt_user_bookings = $pdo->prepare("
        SELECT b.booking_id, r.room_id, r.room_number, rt.type_name
        FROM bookings b
        JOIN rooms r ON b.room_id = r.room_id
        JOIN room_types rt ON r.room_type_id = rt.room_type_id
        WHERE b.user_id = ? AND b.check_out_date >= CURDATE() AND b.booking_status IN ('confirmed', 'checked_in')
        ORDER BY b.check_in_date
    ");
    $stmt_user_bookings->execute([$user_id]);
    $user_active_bookings = $stmt_user_bookings->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching user's active bookings: " . $e->getMessage());
}

// Fetch available hotel services (master list of bookable services)
$hotel_services = [];
if (!empty($user_active_bookings)) { // Only fetch services if the user has a room
    try {
        $stmt_services = $pdo->query("SELECT service_id, service_name, description, price, category FROM services WHERE price >= 0 ORDER BY category, service_name");
        $hotel_services = $stmt_services->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching hotel services: " . $e->getMessage());
    }
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_guest.php';
?>
<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 text-primary">Our Services</h1>
        <p class="lead text-muted">Enhance your stay with our range of available services.</p>
    </div>

    <?php if (empty($user_active_bookings)): ?>
        <div class="alert alert-warning text-center" role="alert">
            <h4 class="alert-heading"><i class="bi bi-door-closed-fill me-2"></i>No Active Room Booking Found</h4>
            <p>You must have an active or confirmed room booking to request hotel services.</p>
            <hr>
            <p class="mb-0">Please book a room to get started.</p>
            <a href="<?php echo BASE_URL; ?>/guest/guest_rooms.php" class="btn btn-primary mt-3"><i class="bi bi-arrow-right-circle-fill me-1"></i>Book a Room</a>
        </div>
    <?php elseif (empty($hotel_services)): ?>
        <div class="alert alert-info text-center" role="alert">
            No bookable services are currently listed. Please check with the front desk for assistance.
        </div>
    <?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
      <?php foreach ($hotel_services as $service): ?>
      <div class="col">
        <div class="card service-card h-100 shadow-sm">
          <div class="card-body text-center d-flex flex-column p-4">
            <h5 class="card-title text-primary"><?php echo escape($service['service_name']); ?></h5>
            <p class="card-text small text-muted flex-grow-1"><?php echo escape($service['description']); ?></p>
            <p class="text-success fw-bold fs-5">
                <?php echo $service['price'] > 0 ? format_price($service['price']) : 'Complimentary'; ?>
                <?php if ($service['price'] > 0 && (stripos($service['category'], 'Spa') !== false || stripos($service['category'], 'Facility') !== false)) echo "<small class='text-muted fs-6'> /session</small>"; ?>
                <?php if ($service['price'] > 0 && stripos($service['category'], 'Room Service') !== false) echo "<small class='text-muted fs-6'> /item</small>"; ?>
            </p>
            <button class="btn btn-outline-primary mt-auto book-service-btn w-100"
                    data-bs-toggle="modal"
                    data-bs-target="#bookServiceModal"
                    data-service-id="<?php echo $service['service_id']; ?>"
                    data-service-name="<?php echo escape($service['service_name']); ?>"
                    data-service-price="<?php echo $service['price']; ?>">
                <i class="bi bi-plus-circle-fill me-2"></i>Request Service
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Service Booking Modal -->
<div class="modal fade" id="bookServiceModal" tabindex="-1" aria-labelledby="bookServiceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="bookServiceModalLabel"><i class="bi bi-bell-plus-fill me-2"></i>Request Service</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="bookServiceForm" action="<?php echo BASE_URL; ?>/guest/actions/book_service_action.php" method="POST" class="needs-validation" novalidate>
          
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <input type="hidden" id="modal_service_id" name="service_id">
          <input type="hidden" id="modal_service_price" name="service_price_unit">

          <div class="alert alert-info small">
            Requesting: <strong id="modal_service_name_text" class="d-block fs-6"></strong>
          </div>
          
          <div class="mb-3">
                <label for="service_room_id" class="form-label">Deliver to Room <span class="text-danger">*</span></label>
                <select class="form-select" id="service_room_id" name="room_id" required>
                    <option value="" disabled <?php if(count($user_active_bookings) > 1) echo 'selected';?>>-- Select your room --</option>
                    <?php foreach ($user_active_bookings as $bk): ?>
                        <option value="<?php echo $bk['room_id']; ?>" <?php if(count($user_active_bookings) === 1) echo 'selected';?>>
                            Room <?php echo escape($bk['room_number']); ?> (<?php echo escape($bk['type_name']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Please select the room for this service.</div>
          </div>

          <div class="row g-3">
            <div class="col-md-6 mb-3">
              <label for="requested_date" class="form-label">Date</label>
              <input type="date" class="form-control" id="requested_date" name="requested_date" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>" required>
              <div class="invalid-feedback">Please select a valid date.</div>
            </div>
            <div class="col-md-6 mb-3">
              <label for="requested_time" class="form-label">Time</label>
              <input type="time" class="form-control" id="requested_time" name="requested_time" value="<?php echo date('H:i', strtotime('+30 minutes')); ?>" required>
              <div class="invalid-feedback">Please select a time.</div>
            </div>
          </div>

          <div class="mb-3">
            <label for="quantity" class="form-label">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
            <div class="invalid-feedback">Please enter quantity (min 1).</div>
          </div>

          <div class="alert alert-warning small" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> Final price will be calculated and added to your room's invoice. This request is subject to availability and hotel confirmation.
          </div>
          <div class="d-grid">
            <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-send-check-fill me-2"></i>Submit Service Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let serviceBookingModalInstance = new bootstrap.Modal(document.getElementById('bookServiceModal'));

    document.querySelectorAll('.book-service-btn').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('modal_service_id').value = this.dataset.serviceId;
            document.getElementById('modal_service_name_text').textContent = this.dataset.serviceName;
            document.getElementById('modal_service_price').value = this.dataset.servicePrice;
            document.getElementById('quantity').value = 1; 
            document.getElementById('bookServiceForm').classList.remove('was-validated');

            const roomSelect = document.getElementById('service_room_id');
            if (roomSelect && roomSelect.options.length === 2) { // The placeholder and one room
                 roomSelect.selectedIndex = 1; // Auto-select the only available room
            } else if (roomSelect) {
                 roomSelect.selectedIndex = 0; // Reset to placeholder if multiple rooms
            }
            serviceBookingModalInstance.show();
        });
    });

    const dateInput = document.getElementById('requested_date');
    const timeInput = document.getElementById('requested_time');

    function validateDateTime() {
        if (!dateInput || !timeInput) return;
        const selectedDate = dateInput.value;
        const selectedTime = timeInput.value;
        const now = new Date();
        const currentHour = String(now.getHours()).padStart(2, '0');
        const currentMinute = String(now.getMinutes()).padStart(2, '0');
        const currentTime = `${currentHour}:${currentMinute}`;
        const today = now.toISOString().split('T')[0];

        if (selectedDate === today && selectedTime < currentTime) {
            timeInput.setCustomValidity("Time cannot be in the past for today's date.");
        } else {
            timeInput.setCustomValidity("");
        }
    }
    if(dateInput) dateInput.addEventListener('change', validateDateTime);
    if(timeInput) timeInput.addEventListener('input', validateDateTime);

    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms)
        .forEach(function (form) {
        form.addEventListener('submit', function (event) {
            validateDateTime();
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
});
</script>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>