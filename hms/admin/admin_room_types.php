<?php
$page_title = "Manage Room Types";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');
generateCsrfToken(); // Generate CSRF token for all forms on this page

// Handle GET request for editing a room type
$edit_mode = false;
$type_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    try {
        $stmt_edit = $pdo->prepare("SELECT * FROM room_types WHERE room_type_id = ?");
        $stmt_edit->execute([$edit_id]);
        $type_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
        if ($type_to_edit) {
            $edit_mode = true;
        } else {
            $_SESSION['error_message'] = "Room type not found for editing.";
        }
    } catch (PDOException $e) {
        error_log("Error fetching room type for edit: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error fetching room type.";
    }
}

// Fetch all room types
$room_types_list = [];
try {
    $stmt_types = $pdo->query("SELECT * FROM room_types ORDER BY type_name ASC");
    $room_types_list = $stmt_types->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching room types list: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load room types list.";
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-tags-fill me-2"></i><?php echo $edit_mode ? 'Edit Room Type' : 'Manage Room Types'; ?></h2>
        <?php if ($edit_mode): ?>
            <a href="<?php echo BASE_URL; ?>/admin/admin_room_types.php" class="btn btn-secondary"><i class="bi bi-plus-circle me-1"></i>Cancel Edit / Add New</a>
        <?php endif; ?>
    </div>

    <div class="row">
        <!-- Add/Edit Form Column -->
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><?php echo $edit_mode ? 'Update: ' . escape($type_to_edit['type_name']) : 'Add New Room Type'; ?></h5>
                </div>
                <div class="card-body">
                    <form action="<?php echo BASE_URL; ?>/admin/actions/room_type_action.php" method="POST">
                        <?php csrfInput(); ?>
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="room_type_id" value="<?php echo escape($type_to_edit['room_type_id']); ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="add">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="type_name" class="form-label">Type Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="type_name" name="type_name" value="<?php echo escape($type_to_edit['type_name'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($type_to_edit['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="base_price_per_night" class="form-label">Base Price Per Night <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control" id="base_price_per_night" name="base_price_per_night" value="<?php echo escape($type_to_edit['base_price_per_night'] ?? '0.00'); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="image_url" class="form-label">Image URL (Optional)</label>
                            <input type="text" class="form-control" id="image_url" name="image_url" placeholder="e.g., assets/img/new_room.jpg" value="<?php echo escape($type_to_edit['image_url'] ?? ''); ?>">
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi <?php echo $edit_mode ? 'bi-save-fill' : 'bi-plus-lg'; ?> me-2"></i><?php echo $edit_mode ? 'Update Type' : 'Add Type'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Room Types List Column -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                 <div class="card-header bg-light">
                    <h5 class="mb-0">Existing Room Types (<?php echo count($room_types_list); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($room_types_list)): ?>
                        <p class="text-center p-3">No room types found. Add new types using the form.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Type Name</th>
                                    <th>Base Price</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($room_types_list as $type): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo escape($type['type_name']); ?></td>
                                    <td><?php echo format_price($type['base_price_per_night']); ?></td>
                                    <td class="text-end">
                                        <a href="?action=edit&id=<?php echo $type['room_type_id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Type">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form action="<?php echo BASE_URL; ?>/admin/actions/room_type_action.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this room type: <?php echo escape(addslashes($type['type_name'])); ?>? This action cannot be undone.');">
                                            <?php csrfInput(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="room_type_id" value="<?php echo $type['room_type_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Type">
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