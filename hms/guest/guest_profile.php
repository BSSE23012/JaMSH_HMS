<?php
$page_title = "My Profile";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('guest');
$user_id = $_SESSION['user_id'];

// Fetch current user data
$user = null;
try {
    $stmt = $pdo->prepare("SELECT full_name, email, phone_number, address, loyalty_points FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Error fetching user profile for user {$user_id}: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load your profile. Please try again later.";
}

if (!$user) {
    // This case should ideally be handled by requireRole or if user_id from session is invalid
    $_SESSION['error_message'] = "User profile not found. Please log in again.";
    header("Location: " . BASE_URL . "/auth/logout.php"); // Force logout
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_guest.php';
?>
<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 text-primary">My Profile</h1>
        <p class="lead text-muted">Manage your personal information and account settings.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-light py-3">
                    <h4 class="mb-0 text-primary"><i class="bi bi-person-lines-fill me-2"></i>Personal Information</h4>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form action="<?php echo BASE_URL; ?>/guest/actions/update_profile_action.php" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="form_section" value="basic_info">
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <label for="fullName" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-lg" id="fullName" name="full_name" value="<?php echo escape($user['full_name']); ?>" required>
                                <div class="invalid-feedback">Full name is required.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="emailAddress" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control form-control-lg" id="emailAddress" name="email" value="<?php echo escape($user['email']); ?>" required>
                                <div class="invalid-feedback">A valid email address is required.</div>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <label for="phoneNumber" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control form-control-lg" id="phoneNumber" name="phone_number" value="<?php echo escape($user['phone_number']); ?>">
                            </div>
                             <div class="col-md-6 mb-3">
                                <label class="form-label">Loyalty Points</label>
                                <input type="text" class="form-control form-control-lg" value="<?php echo escape($user['loyalty_points']); ?> points" readonly disabled>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control form-control-lg" id="address" name="address" rows="3"><?php echo escape($user['address']); ?></textarea>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="update_basic_info" class="btn btn-primary btn-lg"><i class="bi bi-save-fill me-2"></i>Update Information</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-lg border-0 mt-5">
                <div class="card-header bg-light py-3">
                    <h4 class="mb-0 text-primary"><i class="bi bi-key-fill me-2"></i>Change Password</h4>
                </div>
                <div class="card-body p-4 p-md-5">
                     <form action="<?php echo BASE_URL; ?>/guest/actions/update_profile_action.php" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="form_section" value="password_update">
                        <p class="text-muted small mb-3">Leave these fields blank if you do not wish to change your password.</p>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-lg" id="current_password" name="current_password" >
                            <div class="invalid-feedback">Current password is required to change your password.</div>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-lg" id="new_password" name="new_password" >
                             <div class="invalid-feedback">New password is required.</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_new_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-lg" id="confirm_new_password" name="confirm_new_password" >
                            <div class="invalid-feedback">Please confirm your new password.</div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="update_password" class="btn btn-warning btn-lg text-dark"><i class="bi bi-shield-lock-fill me-2"></i>Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
// Standard Bootstrap form validation
(function () {
  'use strict'
  var forms = document.querySelectorAll('.needs-validation')
  Array.prototype.slice.call(forms)
    .forEach(function (form) {
      form.addEventListener('submit', function (event) {
        // Specific logic for password update: only require if new_password is filled
        const newPasswordField = form.querySelector('#new_password');
        const currentPasswordField = form.querySelector('#current_password');
        const confirmPasswordField = form.querySelector('#confirm_new_password');

        if (newPasswordField && newPasswordField.value.trim() !== '') {
            if(currentPasswordField) currentPasswordField.required = true;
            if(confirmPasswordField) confirmPasswordField.required = true;
        } else {
            // If new password is blank, make current and confirm not required
            // This allows submitting only the basic info form part without password validation triggering
            if (currentPasswordField) currentPasswordField.required = false;
            if (newPasswordField) newPasswordField.required = false; // also new pass itself
            if (confirmPasswordField) confirmPasswordField.required = false;
        }


        if (!form.checkValidity()) {
          event.preventDefault()
          event.stopPropagation()
        }
        form.classList.add('was-validated')
      }, false)
    })
})()
</script>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>