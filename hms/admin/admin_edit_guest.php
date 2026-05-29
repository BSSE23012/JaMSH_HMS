<?php
$page_title = "Edit Guest Profile";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$edit_mode = false;
$user_to_edit = null;
$user_id_to_edit = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id_to_edit > 0) {
    try {
        $stmt_edit = $pdo->prepare("
            SELECT u.user_id, u.email, u.full_name, u.phone_number, u.address, u.loyalty_points, r.role_name
            FROM users u
            JOIN roles r ON u.role_id = r.role_id
            WHERE u.user_id = ? AND r.role_name = 'guest'
        ");
        $stmt_edit->execute([$user_id_to_edit]);
        $user_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);

        if ($user_to_edit) {
            $edit_mode = true;
        } else {
            $_SESSION['error_message'] = "Guest user not found.";
            header("Location: " . BASE_URL . "/admin/admin_guests.php");
            exit;
        }
    } catch (PDOException $e) {
        error_log("Error fetching guest for edit: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error fetching user.";
        header("Location: " . BASE_URL . "/admin/admin_guests.php");
        exit;
    }
} else {
    $_SESSION['error_message'] = "No Guest ID specified.";
    header("Location: " . BASE_URL . "/admin/admin_guests.php");
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-person-fill-gear me-2"></i>Edit Guest: <?php echo escape($user_to_edit['full_name']); ?></h2>
        <a href="<?php echo BASE_URL; ?>/admin/admin_guests.php" class="btn btn-secondary"><i class="bi bi-arrow-left-circle me-1"></i>Back to Guest List</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h5 class="mb-0">Update Guest Information</h5>
        </div>
        <div class="card-body">
            <form action="<?php echo BASE_URL; ?>/admin/actions/user_action.php" method="POST">
                <?php csrfInput(); // FIX: Added CSRF token ?>
                <input type="hidden" name="action" value="edit_guest">
                <input type="hidden" name="user_id" value="<?php echo escape($user_to_edit['user_id']); ?>">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo escape($user_to_edit['full_name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo escape($user_to_edit['email']); ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="phone_number" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?php echo escape($user_to_edit['phone_number']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="loyalty_points" class="form-label">Loyalty Points</label>
                        <input type="number" class="form-control" id="loyalty_points" name="loyalty_points" value="<?php echo escape($user_to_edit['loyalty_points']); ?>" min="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3"><?php echo escape($user_to_edit['address']); ?></textarea>
                </div>
                <hr>
                <div class="mb-3">
                    <label for="password" class="form-label">Reset Password</label>
                    <input type="password" class="form-control" id="password" name="password">
                    <small class="form-text text-muted">Leave blank to keep the current password.</small>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                       <i class="bi bi-save-fill me-2"></i>Update Guest Information
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>