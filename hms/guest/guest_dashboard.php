<?php
$page_title = "Guest Dashboard";
require_once __DIR__ . '/../config.php'; // Defines BASE_URL, starts session
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('guest'); // Ensures only logged-in guests can access

$user_id = $_SESSION['user_id'];
$user_data = get_user_data($pdo, $user_id); // Fetches user details including role

if (!$user_data) {
    // This should not happen if requireRole works, but as a safeguard
    $_SESSION['error_message'] = "Could not retrieve user data. Please log in again.";
    header("Location: " . BASE_URL . "/auth/logout.php");
    exit;
}

// Fetch hotel facilities for display
$facilities = [];
try {
    $stmt_facilities = $pdo->query("SELECT facility_id, name, description, image_url, operating_hours FROM hotel_facilities ORDER BY name");
    $facilities = $stmt_facilities->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching facilities: " . $e->getMessage());
    // Optionally, set a message for the user, but the page can still function without facilities.
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_guest.php';
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 text-primary">Welcome, <?php echo escape($user_data['full_name']); ?>!</h1>
        <p class="lead text-muted">Explore our hotel facilities and manage your stay.</p>
    </div>

    <h3 class="text-secondary mb-4">Hotel Facilities</h3>
    <?php if (!empty($facilities)): ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($facilities as $facility): ?>
            <div class="col">
                <div class="card shadow-sm h-100">
                    <?php
                        // Construct image path carefully
                        $image_path_on_server = __DIR__ .'/../'. ltrim(escape($facility['image_url']), './');
                        $image_display_url = BASE_URL . '/assets/img/default_facility.jpg'; // Default
                        if (!empty($facility['image_url']) && file_exists($image_path_on_server)) {
                            $image_display_url = BASE_URL . '/' . ltrim(escape($facility['image_url']), './');
                        }
                    ?>
                    <img src="<?php echo $image_display_url; ?>" class="card-img-top" alt="<?php echo escape($facility['name']); ?>" style="height: 220px; object-fit: cover;" />
                    <div class="card-body text-center d-flex flex-column">
                        <h5 class="card-title text-primary"><?php echo escape($facility['name']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo nl2br(escape($facility['description'])); ?></p>
                        <button class="btn btn-outline-primary mt-auto btn-sm" data-bs-toggle="modal" data-bs-target="#facilityModal"
                                data-facility-name="<?php echo escape($facility['name']); ?>"
                                data-facility-desc="<?php echo escape(nl2br($facility['description'])); // nl2br for modal too ?>"
                                data-facility-hours="<?php echo escape($facility['operating_hours']); ?>">
                            <i class="bi bi-info-circle me-1"></i>Learn More
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center" role="alert">
            No hotel facilities are listed at the moment. Please check back later!
        </div>
    <?php endif; ?>
</div>

<!-- Facility Modal -->
<div class="modal fade" id="facilityModal" tabindex="-1" aria-labelledby="facilityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="facilityModalLabel">Facility Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h3 id="modalFacilityName" class="text-primary mb-3"></h3>
                <p id="modalFacilityDesc" class="mb-3"></p>
                <p><strong><i class="bi bi-clock-history me-2"></i>Operating Hours:</strong> <span id="modalFacilityHours"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// JavaScript for facility modal
document.addEventListener('DOMContentLoaded', function () {
    var facilityModalEl = document.getElementById('facilityModal');
    if (facilityModalEl) {
        facilityModalEl.addEventListener('show.bs.modal', function (event) {
          var button = event.relatedTarget; // Button that triggered the modal
          var facilityName = button.getAttribute('data-facility-name');
          var facilityDesc = button.getAttribute('data-facility-desc');
          var facilityHours = button.getAttribute('data-facility-hours');

          var modalTitle = facilityModalEl.querySelector('.modal-title');
          var modalBodyName = facilityModalEl.querySelector('#modalFacilityName');
          var modalBodyDesc = facilityModalEl.querySelector('#modalFacilityDesc');
          var modalBodyHours = facilityModalEl.querySelector('#modalFacilityHours');

          // Update modal's content.
          modalTitle.textContent = facilityName + ' Details';
          modalBodyName.textContent = facilityName;
          modalBodyDesc.innerHTML = facilityDesc; // Using innerHTML because desc might contain <br> from nl2br
          modalBodyHours.textContent = facilityHours || 'Not specified';
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>