<?php
$page_title = "Manage Hotel Services Catalog";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// NEW: Generate a CSRF token for the form. 
// This function should create a token and store it in $_SESSION['csrf_token'].
generateCsrfToken(); 

// Handle GET request for editing a service
$edit_mode = false;
$service_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    try {
        $stmt_edit = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
        $stmt_edit->execute([$edit_id]);
        $service_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
        if ($service_to_edit) {
            $edit_mode = true;
        } else {
            $_SESSION['error_message'] = "Service not found for editing.";
        }
    } catch (PDOException $e) {
        error_log("Error fetching service for edit: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error fetching service.";
    }
}

// Fetch all master services
$services_list = [];
try {
    $stmt_services = $pdo->query("SELECT * FROM services ORDER BY category, service_name ASC");
    $services_list = $stmt_services->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching master services list: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load services list.";
}

// Define some common service categories (you can make this dynamic from DB if needed)
$service_categories = ['Room Service', 'Housekeeping', 'Amenity', 'Spa', 'Facility', 'Transport', 'Business', 'Other'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-box-seam-fill me-2"></i><?php echo $edit_mode ? 'Edit Hotel Service' : 'Manage Hotel Services Catalog'; ?></h2>
        <?php if ($edit_mode): ?>
            <a href="<?php echo BASE_URL; ?>/admin/admin_services_master.php" class="btn btn-secondary"><i class="bi bi-plus-circle me-1"></i>Cancel Edit / Add New</a>
        <?php endif; ?>
    </div>

    <div class="row">
        <!-- Add/Edit Form Column -->
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><?php echo $edit_mode ? 'Update Service: ' . escape($service_to_edit['service_name']) : 'Add New Service'; ?></h5>
                </div>
                <div class="card-body">
                    <form action="<?php echo BASE_URL; ?>/admin/actions/service_master_action.php" method="POST">
                        
                        <!-- NEW: Add the hidden CSRF token input to the form -->
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="service_id" value="<?php echo escape($service_to_edit['service_id']); ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="add">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="service_name" class="form-label">Service Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="service_name" name="service_name" value="<?php echo escape($service_to_edit['service_name'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($service_categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo ($edit_mode && $service_to_edit['category'] == $cat) ? 'selected' : ''; ?>>
                                        <?php echo escape($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($service_to_edit['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="<?php echo escape($service_to_edit['price'] ?? '0.00'); ?>" required>
                            </div>
                            <small class="form-text text-muted">Enter 0.00 for complimentary services.</small>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi <?php echo $edit_mode ? 'bi-save-fill' : 'bi-plus-lg'; ?> me-2"></i><?php echo $edit_mode ? 'Update Service' : 'Add Service'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Services List Column -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                 <div class="card-header bg-light">
                    <h5 class="mb-0">Available Services (<?php echo count($services_list); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($services_list)): ?>
                        <p class="text-center p-3">No services found in the catalog. Add new services using the form.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services_list as $service): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo escape($service['service_name']); ?></td>
                                    <td><?php echo escape($service['category']); ?></td>
                                    <td><?php echo $service['price'] > 0 ? format_price($service['price']) : '<span class="badge bg-success-light text-success border border-success">Complimentary</span>'; ?></td>
                                    <td class="text-end">
                                        <a href="?action=edit&id=<?php echo $service['service_id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Service">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form action="<?php echo BASE_URL; ?>/admin/actions/service_master_action.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this service: <?php echo escape($service['service_name']); ?>? This action cannot be undone.');">
                                            
                                            <!-- IMPORTANT: Add CSRF token to delete form too! -->
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Service">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>