<?php
// FIX: This file was previously named admin_room_types.php. It has been renamed to its correct purpose.
$page_title = "Manage Hotel Rooms";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// Fetch room types for dropdown
$room_types = [];
try {
    $stmt_types = $pdo->query("SELECT room_type_id, type_name FROM room_types ORDER BY type_name");
    $room_types = $stmt_types->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching room types: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load room types.";
}

// Handle GET request for editing a room
$edit_mode = false;
$room_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    try {
        $stmt_edit = $pdo->prepare("SELECT * FROM rooms WHERE room_id = ?");
        $stmt_edit->execute([$edit_id]);
        $room_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
        if ($room_to_edit) {
            $edit_mode = true;
        } else {
            $_SESSION['error_message'] = "Room not found for editing.";
        }
    } catch (PDOException $e) {
        error_log("Error fetching room for edit: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error fetching room.";
    }
}

// Fetch all rooms with their type names
$rooms_list = [];
try {
    $stmt_rooms = $pdo->query("
        SELECT r.room_id, r.room_number, r.status, rt.type_name
        FROM rooms r
        JOIN room_types rt ON r.room_type_id = rt.room_type_id
        ORDER BY r.room_number ASC
    ");
    $rooms_list = $stmt_rooms->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching rooms list: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load rooms list.";
}

// FIX: This list now matches the updated ENUM in database.sql
$room_statuses = ['available', 'maintenance', 'cleaning', 'occupied_dirty', 'out_of_order'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-door-closed-fill me-2"></i><?php echo $edit_mode ? 'Edit Room' : 'Manage Hotel Rooms'; ?></h2>
        <?php if ($edit_mode): ?>
            <a href="<?php echo BASE_URL; ?>/admin/admin_rooms.php" class="btn btn-secondary"><i class="bi bi-plus-circle me-1"></i>Cancel Edit / Add New</a>
        <?php endif; ?>
    </div>

    <div class="row">
        <!-- Add/Edit Form Column -->
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><?php echo $edit_mode ? 'Update Room #' . escape($room_to_edit['room_number']) : 'Add New Room'; ?></h5>
                </div>
                <div class="card-body">
                    <form action="<?php echo BASE_URL; ?>/admin/actions/room_action.php" method="POST">
                        <?php csrfInput(); // FIX: Added CSRF token ?>
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="room_id" value="<?php echo escape($room_to_edit['room_id']); ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="add">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="room_number" class="form-label">Room Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="room_number" name="room_number" value="<?php echo escape($room_to_edit['room_number'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="room_type_id" class="form-label">Room Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="room_type_id" name="room_type_id" required>
                                <option value="">-- Select Room Type --</option>
                                <?php foreach ($room_types as $type): ?>
                                    <option value="<?php echo $type['room_type_id']; ?>" <?php echo ($edit_mode && $room_to_edit['room_type_id'] == $type['room_type_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($type['type_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Current Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <?php foreach ($room_statuses as $status_val): ?>
                                    <option value="<?php echo $status_val; ?>" <?php echo ($edit_mode && $room_to_edit['status'] == $status_val) ? 'selected' : ($status_val == 'available' && !$edit_mode ? 'selected' : ''); ?>>
                                        <?php echo escape(ucwords(str_replace('_', ' ', $status_val))); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi <?php echo $edit_mode ? 'bi-save-fill' : 'bi-plus-lg'; ?> me-2"></i><?php echo $edit_mode ? 'Update Room' : 'Add Room'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Rooms List Column -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Existing Rooms (<?php echo count($rooms_list); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($rooms_list)): ?>
                        <p class="text-center p-3">No rooms found. Add rooms using the form.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Room #</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rooms_list as $room): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo escape($room['room_number']); ?></td>
                                    <td><?php echo escape($room['type_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php
                                            switch ($room['status']) {
                                                case 'available': echo 'success'; break;
                                                case 'maintenance': case 'cleaning': echo 'warning text-dark'; break;
                                                case 'occupied_dirty': case 'out_of_order': echo 'danger'; break;
                                                default: echo 'secondary'; break;
                                            }
                                        ?>">
                                            <?php echo escape(ucwords(str_replace('_', ' ', $room['status']))); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="?action=edit&id=<?php echo $room['room_id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Room">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form action="<?php echo BASE_URL; ?>/admin/actions/room_action.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete room #<?php echo escape($room['room_number']); ?>? This action cannot be undone.');">
                                            <?php csrfInput(); // FIX: Added CSRF token ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="room_id" value="<?php echo $room['room_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Room">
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