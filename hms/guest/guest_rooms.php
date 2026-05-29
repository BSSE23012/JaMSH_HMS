<?php
$page_title = "Available Rooms";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('guest');

$room_types = [];
try {
    $stmt_room_types = $pdo->query("SELECT room_type_id, type_name FROM room_types ORDER BY type_name");
    $room_types = $stmt_room_types->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching room types: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_guest.php';
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 text-primary">Book Your Stay</h1>
        <p class="lead text-muted">Find the perfect room for your dates.</p>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm mb-4">
        <div class="card-body bg-light p-4 rounded">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="room-type-filter" class="form-label">Room Type:</label>
                    <select class="form-select" id="room-type-filter">
                        <option value="">All Room Types</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo $type['room_type_id']; ?>"><?php echo escape($type['type_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter-checkin" class="form-label">Check-in Date:</label>
                    <input type="date" class="form-control" id="filter-checkin" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <label for="filter-checkout" class="form-label">Check-out Date:</label>
                    <input type="date" class="form-control" id="filter-checkout" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-primary btn-lg" id="apply-filters-btn">
                        <i class="bi bi-search me-2"></i>Search Rooms
                    </button>
                </div>
            </div>
        </div>
    </div>


    <!-- Room Cards Container -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 justify-content-center" id="room-container">
      <div class="col-12 text-center" id="room-loader-message">
          <p class="text-muted fs-5">Please select your dates and click "Search Rooms" to find availability.</p>
      </div>
    </div>

    <!-- Booking Modal -->
    <div class="modal fade" id="bookRoomModal" tabindex="-1" aria-labelledby="bookRoomModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title" id="bookRoomModalLabel"><i class="bi bi-calendar-plus-fill me-2"></i>Request Room Booking</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="bookRoomForm" action="<?php echo BASE_URL; ?>/guest/actions/book_room_action.php" method="POST" class="needs-validation" novalidate>
              <?php csrfInput(); // FIX: Added CSRF token ?>
              <input type="hidden" id="modal_room_id" name="room_id">

              <div class="alert alert-info small">
                You are requesting to book: <strong id="modal_room_name_text" class="d-block fs-6"></strong>
              </div>

              <div class="row g-3">
                <div class="col-md-6 mb-3">
                  <label for="modal_checkin_date" class="form-label">Check-in Date</label>
                  <input type="date" class="form-control" id="modal_checkin_date" name="check_in_date" required readonly>
                  <div class="invalid-feedback">Check-in date is required.</div>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="modal_checkout_date" class="form-label">Check-out Date</label>
                  <input type="date" class="form-control" id="modal_checkout_date" name="check_out_date" required readonly>
                  <div class="invalid-feedback">Check-out date is required.</div>
                </div>
              </div>
              <div class="mb-3">
                <label for="num_guests" class="form-label">Number of Guests</label>
                <input type="number" class="form-control" id="num_guests" name="num_guests" min="1" value="1" required>
                <div class="invalid-feedback">Please enter number of guests (min 1).</div>
              </div>
               <div class="alert alert-warning small" role="alert">
                <i class="bi bi-info-circle-fill me-1"></i> Final price will be calculated and shown on your booking confirmation. This request is subject to availability and hotel confirmation.
              </div>
              <div class="d-grid">
                <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-send-check-fill me-2"></i>Submit Booking Request</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const roomContainer = document.getElementById('room-container');
    const applyFiltersBtn = document.getElementById('apply-filters-btn');
    const roomLoaderMessage = document.getElementById('room-loader-message');
    let bookingModalInstance = new bootstrap.Modal(document.getElementById('bookRoomModal'));

    const checkinFilter = document.getElementById('filter-checkin');
    const checkoutFilter = document.getElementById('filter-checkout');
    if(checkinFilter && checkoutFilter) {
        checkinFilter.addEventListener('change', function() {
            const checkinDate = new Date(this.value);
            const nextDay = new Date(checkinDate.setDate(checkinDate.getDate() + 1));
            checkoutFilter.min = nextDay.toISOString().split('T')[0];
            if (new Date(checkoutFilter.value) <= new Date(this.value)) {
                 checkoutFilter.value = checkoutFilter.min;
            }
        });
    }


    if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', async () => {
            const roomTypeId = document.getElementById('room-type-filter').value;
            const checkin = checkinFilter.value;
            const checkout = checkoutFilter.value;

            roomContainer.innerHTML = '';
            let loader = document.createElement('div');
            loader.className = 'col-12 text-center py-5';
            loader.innerHTML = `<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Searching for available rooms...</p>`;
            roomContainer.appendChild(loader);

            if (!checkin || !checkout) {
                loader.innerHTML = '<p class="text-danger fs-5">Please select both check-in and check-out dates.</p>';
                return;
            }
            if (new Date(checkin) >= new Date(checkout)) {
                 loader.innerHTML = '<p class="text-danger fs-5">Check-out date must be after check-in date.</p>';
                return;
            }

            const params = new URLSearchParams();
            if (roomTypeId) params.append('room_type_id', roomTypeId);
            params.append('check_in_date', checkin);
            params.append('check_out_date', checkout);

            try {
                const response = await fetch(`<?php echo BASE_URL; ?>/api/get_available_rooms.php?${params.toString()}`);
                loader.remove();
                if (response.ok) {
                    const rooms = await response.json();
                    if(rooms.error) {
                         roomContainer.innerHTML = `<p class="text-center text-danger col-12 fs-5">${escapeHTML(rooms.message)}</p>`;
                    } else {
                        renderRooms(rooms, checkin, checkout);
                    }
                } else {
                    const errorText = await response.text();
                    roomContainer.innerHTML = `<p class="text-center text-danger col-12 fs-5">Failed to fetch rooms. Server responded with: ${escapeHTML(response.statusText)}.</p><small class='text-muted'>${escapeHTML(errorText)}</small>`;
                }
            } catch (error) {
                console.error('Error fetching rooms:', error);
                roomContainer.innerHTML = '<p class="text-center text-danger col-12 fs-5">An error occurred while fetching rooms. Please check your connection and try again.</p>';
            }
        });
    }

    function renderRooms(rooms, checkinDate, checkoutDate) {
        roomContainer.innerHTML = '';
        if (rooms.length === 0) {
            roomContainer.innerHTML = '<p class="text-center text-muted col-12 fs-5">No rooms found matching your criteria for the selected dates.</p>';
            return;
        }
        rooms.forEach(room => {
            const col = document.createElement('div');
            col.classList.add('col');
            const defaultImage = `<?php echo BASE_URL; ?>/assets/img/default_room.jpg`;
            const roomImage = room.image_url ? `<?php echo BASE_URL; ?>/${room.image_url.replace(/^\.\//, '')}` : defaultImage;

            col.innerHTML = `
                <div class="card shadow-sm h-100 room-card">
                    <img src="${roomImage}" class="card-img-top" alt="${escapeHTML(room.type_name)}" style="height: 220px; object-fit: cover;"
                         onerror="this.onerror=null;this.src='${defaultImage}';"/>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title text-primary">${escapeHTML(room.room_number)} - ${escapeHTML(room.type_name)}</h5>
                        <p class="card-text small text-muted flex-grow-1">${escapeHTML(room.description)}</p>
                        <p class="card-text fw-bold fs-5 text-success mb-3">Price: $${parseFloat(room.base_price_per_night).toFixed(2)}<small class="text-muted"> / night</small></p>
                        <button class="btn btn-success mt-auto book-btn w-100"
                                data-room-id="${room.room_id}"
                                data-room-name="${escapeHTML(room.room_number)} - ${escapeHTML(room.type_name)}"
                                data-checkin="${checkinDate}"
                                data-checkout="${checkoutDate}">
                            <i class="bi bi-calendar-plus me-2"></i>Request to Book
                        </button>
                    </div>
                </div>
            `;
            roomContainer.appendChild(col);
        });

        document.querySelectorAll('.book-btn').forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('modal_room_id').value = this.dataset.roomId;
                document.getElementById('modal_room_name_text').textContent = this.dataset.roomName;
                document.getElementById('modal_checkin_date').value = this.dataset.checkin;
                document.getElementById('modal_checkout_date').value = this.dataset.checkout;
                document.getElementById('num_guests').value = 1;
                document.getElementById('bookRoomForm').classList.remove('was-validated');
                bookingModalInstance.show();
            });
        });
    }

    // FIX: Correctly escapes single quotes
    function escapeHTML(str) {
        if (typeof str !== 'string') return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return str.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms)
        .forEach(function (form) {
        form.addEventListener('submit', function (event) {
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