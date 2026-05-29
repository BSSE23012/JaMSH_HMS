<?php
$page_title = "Manage Staff Users";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// Fetch roles for staff (Admin, Receptionist)
$staff_roles = [];
try {
    $stmt_roles = $pdo->query("SELECT role_id, role_name FROM roles WHERE role_name IN ('admin', 'receptionist') ORDER BY role_name");
    $staff_roles = $stmt_roles->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching staff roles: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load staff roles.";
}


// Handle GET request for editing a user
$edit_mode = false;
$user_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];

    try {
        // FIX: Simplified query to only fetch staff users for editing on this page.
        $stmt_edit = $pdo->prepare("
            SELECT u.user_id, u.username, u.email, u.full_name, u.phone_number, u.role_id
            FROM users u
            JOIN roles r ON u.role_id = r.role_id
            WHERE u.user_id = ? AND r.role_name IN ('admin', 'receptionist')
        ");
        $stmt_edit->execute([$edit_id]);
        $user_to_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
        if ($user_to_edit) {
            $edit_mode = true;
        } else {
            $_SESSION['error_message'] = "Staff user not found for editing.";
        }
    } catch (PDOException $e) {
        error_log("Error fetching user for edit: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error fetching user.";
    }
}

// Fetch all staff users
$staff_users_list = [];
try {
    $stmt_users = $pdo->query("
        SELECT u.user_id, u.username, u.email, u.full_name, r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        WHERE r.role_name IN ('admin', 'receptionist')
        ORDER BY u.full_name ASC
    ");
    $staff_users_list = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching staff users list: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load staff users list.";
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-person-rolodex me-2"></i><?php echo $edit_mode ? 'Edit Staff User' : 'Manage Staff Users'; ?></h2>
        <?php if ($edit_mode): ?>
            <a href="<?php echo BASE_URL; ?>/admin/admin_users.php" class="btn btn-secondary"><i class="bi bi-plus-circle me-1"></i>Cancel Edit / Add New</a>
        <?php endif; ?>
    </div>

    <div class="row">
        <!-- Add/Edit Form Column -->
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><?php echo $edit_mode ? 'Update User: ' . escape($user_to_edit['full_name']) : 'Add New Staff User'; ?></h5>
                </div>
                <div class="card-body">
                    <form action="<?php echo BASE_URL; ?>/admin/actions/user_action.php" method="POST">
                        <?php csrfInput(); // FIX: Added CSRF token ?>
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="action" value="edit_staff">
                            <input type="hidden" name="user_id" value="<?php echo escape($user_to_edit['user_id']); ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="add_staff">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo escape($user_to_edit['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo escape($user_to_edit['email'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo escape($user_to_edit['username'] ?? ''); ?>" required <?php if ($edit_mode) echo 'readonly title="Username cannot be changed after creation."'; ?>>
                             <?php if ($edit_mode): ?> <small class="form-text text-muted">Username cannot be changed.</small><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?php echo escape($user_to_edit['phone_number'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="role_id" class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role_id" name="role_id" required <?php if($edit_mode && $user_to_edit['user_id'] == $_SESSION['user_id']) echo 'disabled title="You cannot change your own role."'; ?>>
                                <option value="">-- Select Role --</option>
                                <?php foreach ($staff_roles as $role): ?>
                                    <option value="<?php echo $role['role_id']; ?>" <?php echo ($edit_mode && $user_to_edit['role_id'] == $role['role_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape(ucfirst($role['role_name'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                             <?php if($edit_mode && $user_to_edit['user_id'] == $_SESSION['user_id']): ?>
                                <input type="hidden" name="role_id" value="<?php echo $user_to_edit['role_id']; ?>"> <!-- Submit current role if disabled -->
                                <small class="form-text text-danger">You cannot change your own role.</small>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password <?php if (!$edit_mode) echo '<span class="text-danger">*</span>'; ?></label>
                            <input type="password" class="form-control" id="password" name="password" <?php if (!$edit_mode) echo 'required'; ?>>
                            <?php if ($edit_mode): ?>
                                <small class="form-text text-muted">Leave blank to keep current password.</small>
                            <?php endif; ?>
                        </div>
                         <?php if (!$edit_mode): // Confirm password only for new user ?>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <?php endif; ?>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                               <i class="bi <?php echo $edit_mode ? 'bi-save-fill' : 'bi-person-plus-fill'; ?> me-2"></i> <?php echo $edit_mode ? 'Update User' : 'Add Staff User'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Staff Users List Column -->
        <div class="col-lg-8">
             <div class="card shadow-sm">
                 <div class="card-header bg-light">
                    <h5 class="mb-0">Current Staff Members (<?php echo count($staff_users_list); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($staff_users_list)): ?>
                        <p class="text-center p-3">No staff users found. Add users using the form.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Full Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staff_users_list as $staff_user): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo escape($staff_user['full_name']); ?></td>
                                    <td><?php echo escape($staff_user['username']); ?></td>
                                    <td><?php echo escape($staff_user['email']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo escape(ucfirst($staff_user['role_name'])); ?></span></td>
                                    <td class="text-end">
                                        <a href="?action=edit&id=<?php echo $staff_user['user_id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit User">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <?php if ($staff_user['user_id'] != $_SESSION['user_id']): // Prevent self-deletion ?>
                                        <form action="<?php echo BASE_URL; ?>/admin/actions/user_action.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete user <?php echo escape($staff_user['full_name']); ?>? This action cannot be undone.');">
                                            <?php csrfInput(); // FIX: Added CSRF token ?>
                                            <input type="hidden" name="action" value="delete_staff">
                                            <input type="hidden" name="user_id" value="<?php echo $staff_user['user_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-danger" disabled title="You cannot delete your own account.">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        <?php endif; ?>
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