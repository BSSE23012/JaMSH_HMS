<?php
// index.php - CORRECT STRUCTURE

$page_title = "Welcome"; // Optional: Set a page title for the header
require_once __DIR__ . '/config.php'; // Ensures session is started, BASE_URL is defined

// If user is already logged in, redirect them to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) { // Ensure 'role' is also set
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/admin_dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'receptionist') {
        header("Location: " . BASE_URL . "/reception/reception_bookings.php");
        exit();
    } elseif ($_SESSION['role'] === 'guest') {
        header("Location: " . BASE_URL . "/guest/guest_dashboard.php");
        exit();
    }
    // Optional: Handle cases where role might be set but not recognized, or redirect to a default page.
}

// Include the header - this will output the top part of the HTML (DOCTYPE, head, open body)
require_once __DIR__ . '/includes/header.php';
// It will also execute any PHP inside header.php, like displaying session messages.
?>

  <!-- Main Content of index.php Starts Here -->

  <!-- Hero Section -->
  <section class="hero-section text-white d-flex align-items-center" style="background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('<?php echo defined('BASE_URL') ? BASE_URL : '.'; ?>/assets/img/hotel_lobby.jpeg') center center/cover no-repeat; min-height: 70vh;">
    <div class="container py-5">
      <div class="row justify-content-center">
        <div class="col-lg-8 text-center">
          <h1 class="display-4 fw-bold mb-4">Welcome to HMS</h1>
          <p class="lead mb-5">Hotel Management System for seamless operations and guest experiences</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Role Selection Section -->
  <section class="py-5 bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-10">
          <div class="text-center mb-5">
            <h2 class="fw-bold text-primary">Select Your Role</h2>
            <p class="text-muted">Choose how you want to access the system</p>
          </div>

          <div class="row g-4">
            <!-- Admin Card -->
            <div class="col-md-4">
              <div class="card auth-card h-100">
                <div class="card-body text-center p-4">
                  <div class="role-icon text-primary">
                    <i class="bi bi-shield-lock"></i>
                  </div>
                  <h4 class="mb-3">Administrator</h4>
                  <p class="text-muted mb-4">System management and oversight</p>
                  <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#loginModal" data-role="admin">
                    Login
                  </button>
                </div>
              </div>
            </div>

            <!-- Receptionist Card -->
            <div class="col-md-4">
              <div class="card auth-card h-100">
                <div class="card-body text-center p-4">
                  <div class="role-icon text-primary">
                    <i class="bi bi-person-badge"></i>
                  </div>
                  <h4 class="mb-3">Receptionist</h4>
                  <p class="text-muted mb-4">Front desk operations</p>
                  <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#loginModal" data-role="receptionist">
                    Login
                  </button>
                </div>
              </div>
            </div>

            <!-- Guest Card -->
            <div class="col-md-4">
              <div class="card auth-card h-100">
                <div class="card-body text-center p-4">
                  <div class="role-icon text-primary">
                    <i class="bi bi-person"></i>
                  </div>
                  <h4 class="mb-3">Guest</h4>
                  <p class="text-muted mb-4">Book rooms and services</p>
                  <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#guestAuthModal">
                    Continue as Guest
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Login Modal (Admin/Receptionist) -->
  <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="loginModalTitle">Login</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form action="<?php echo defined('BASE_URL') ? BASE_URL : '.'; ?>/auth/login.php" method="POST">
            <?php if(function_exists('csrfInput')) csrfInput(); // Add CSRF token input ?>
            <input type="hidden" name="role" id="loginRole" value=""> <!-- This will be set by JS -->
            <div class="mb-3">
              <label for="loginUsername" class="form-label">Username</label>
              <input type="text" id="loginUsername" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
              <label for="loginPassword" class="form-label">Password</label>
              <div class="input-group">
                <input type="password" id="loginPassword" name="password" class="form-control" required>
                <button class="btn btn-outline-secondary" type="button" id="toggleLoginPassword"><i class="bi bi-eye-fill"></i></button>
              </div>
            </div>
            </div>
            <div class="d-grid">
              <button type="submit" name="login_staff" class="btn btn-primary">Login</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Guest Auth Modal -->
  <div class="modal fade" id="guestAuthModal" tabindex="-1" aria-labelledby="guestAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <ul class="nav nav-tabs border-0 w-100" id="guestAuthTabs" role="tablist">
            <li class="nav-item w-50" role="presentation">
              <button class="nav-link active w-100" id="guest-login-tab" data-bs-toggle="tab" data-bs-target="#loginTabPane" type="button" role="tab" aria-controls="loginTabPane" aria-selected="true">Login</button>
            </li>
            <li class="nav-item w-50" role="presentation">
              <button class="nav-link w-100" id="guest-signup-tab" data-bs-toggle="tab" data-bs-target="#signupTabPane" type="button" role="tab" aria-controls="signupTabPane" aria-selected="false">Sign Up</button>
            </li>
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; right: 1rem; top: 1rem; z-index:10;"></button>
        </div>
        <div class="modal-body">
          <div class="tab-content" id="guestAuthTabContent">
            <!-- Login Tab Pane -->
            <div class="tab-pane fade show active" id="loginTabPane" role="tabpanel" aria-labelledby="guest-login-tab">
              <form action="<?php echo defined('BASE_URL') ? BASE_URL : '.'; ?>/auth/login.php" method="POST">
                <?php if(function_exists('csrfInput')) csrfInput(); ?>
                <input type="hidden" name="role" value="guest">
                <div class="mb-3">
                  <label for="guestLoginEmail" class="form-label">Email</label>
                  <input type="email" id="guestLoginEmail" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label for="guestLoginPassword" class="form-label">Password</label>
                  <div class="input-group">
                    <input type="password" id="guestLoginPassword" name="password" class="form-control" required>
                    <button class="btn btn-outline-secondary" type="button" id="toggleGuestLoginPassword"><i class="bi bi-eye-fill"></i></button>
                  </div>
                </div>
                <div class="d-grid">
                  <button type="submit" name="login_guest" class="btn btn-primary">Login</button>
                </div>
              </form>
            </div>

            <!-- Signup Tab Pane -->
            <div class="tab-pane fade" id="signupTabPane" role="tabpanel" aria-labelledby="guest-signup-tab">
              <form action="<?php echo defined('BASE_URL') ? BASE_URL : '.'; ?>/auth/register.php" method="POST">
                 <?php if(function_exists('csrfInput')) csrfInput(); ?>
                <div class="mb-3">
                  <label for="signupFullName" class="form-label">Full Name</label>
                  <input type="text" id="signupFullName" name="full_name" class="form-control" required value="<?php echo isset($_SESSION['form_data']['full_name']) ? escape($_SESSION['form_data']['full_name']) : ''; ?>">
                </div>
                <div class="mb-3">
                  <label for="signupEmail" class="form-label">Email</label>
                  <input type="email" id="signupEmail" name="email" class="form-control" required value="<?php echo isset($_SESSION['form_data']['email']) ? escape($_SESSION['form_data']['email']) : ''; ?>">
                </div>
                <div class="mb-3">
                  <label for="signupPhone" class="form-label">Phone</label>
                  <input type="tel" id="signupPhone" name="phone_number" class="form-control" value="<?php echo isset($_SESSION['form_data']['phone_number']) ? escape($_SESSION['form_data']['phone_number']) : ''; ?>">
                </div>
                <div class="mb-3">
                  <label for="signupPassword" class="form-label">Password</label>
                  <div class="input-group">
                    <input type="password" id="signupPassword" name="password" class="form-control" required>
                    <button class="btn btn-outline-secondary" type="button" id="toggleSignupPassword"><i class="bi bi-eye-fill"></i></button>
                  </div>
                </div>
                 <div class="mb-3">
                  <label for="signupConfirmPassword" class="form-label">Confirm Password</label>
                  <div class="input-group">
                    <input type="password" id="signupConfirmPassword" name="confirm_password" class="form-control" required>
                    <button class="btn btn-outline-secondary" type="button" id="toggleSignupConfirmPassword"><i class="bi bi-eye-fill"></i></button>
                  </div>
                </div>
                <div class="d-grid">
                  <button type="submit" name="register_guest" class="btn btn-primary">Create Account</button>
                </div>
              </form>
              <?php if(isset($_SESSION['form_data'])) unset($_SESSION['form_data']); // Clear form data after displaying ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<style>
    /* Ensure these styles are in your assets/css/style.css or here if specific to index.php */
    /* html, body { height: 100%; } */ /* This should be in header.php or style.css */
    .auth-card { border-radius: 12px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); transition: transform 0.3s; border: none; }
    .auth-card:hover { transform: translateY(-5px); }
    .role-icon { font-size: 2.5rem; margin-bottom: 1rem; }
    .nav-tabs .nav-link.active { font-weight: 600; border-bottom: 3px solid #0d6efd; }
    /* body.d-flex.flex-column { display: flex; flex-direction: column; } */ /* This should be in header.php or style.css */
</style>

<script>
  // Update modal title and hidden role input based on selected role for Staff Login
  document.addEventListener('DOMContentLoaded', function() { // Ensure DOM is ready
    const loginModal = document.getElementById('loginModal');
    if (loginModal) {
        loginModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget; // Button that triggered the modal
            if (button) { // Check if relatedTarget exists (it might not if modal is shown via JS)
                const role = button.getAttribute('data-role');
                const modalTitle = loginModal.querySelector('.modal-title'); // More specific selector
                const loginRoleInput = loginModal.querySelector('#loginRole');

                if (loginRoleInput) loginRoleInput.value = role;

                if (modalTitle) {
                    if (role === 'admin') {
                        modalTitle.textContent = 'Admin Login';
                    } else if (role === 'receptionist') {
                        modalTitle.textContent = 'Receptionist Login';
                    } else {
                         modalTitle.textContent = 'Staff Login'; // Default if role not matched
                    }
                }
            }
        });
    }

    // Handle active tab in guest auth modal if redirected back with error
    const urlParams = new URLSearchParams(window.location.search);
    const hash = window.location.hash;
    if (hash === '#signupTab' || urlParams.get('tab') === 'signup') {
        const signupTabButton = document.getElementById('guest-signup-tab');
        if (signupTabButton) {
            new bootstrap.Tab(signupTabButton).show();
        }
    } else if (hash === '#loginTab' || urlParams.get('tab') === 'login') {
         const loginTabButton = document.getElementById('guest-login-tab');
        if (loginTabButton) {
            new bootstrap.Tab(loginTabButton).show();
        }
    }
  });

  function createPasswordToggle(inputId, toggleButtonId) {
    const passwordInput = document.getElementById(inputId);
    const toggleButton = document.getElementById(toggleButtonId);
    const toggleIcon = toggleButton.querySelector('i');

    if (passwordInput && toggleButton) {
        toggleButton.addEventListener('click', function() {
            // toggle the type attribute
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            // toggle the eye icon
            if (type === 'password') {
                toggleIcon.classList.remove('bi-eye-slash-fill');
                toggleIcon.classList.add('bi-eye-fill');
            } else {
                toggleIcon.classList.remove('bi-eye-fill');
                toggleIcon.classList.add('bi-eye-slash-fill');
            }
        });
    }
  }

  // --- Initialize for all password fields ---
  createPasswordToggle('loginPassword', 'toggleLoginPassword');
  createPasswordToggle('guestLoginPassword', 'toggleGuestLoginPassword');
  createPasswordToggle('signupPassword', 'toggleSignupPassword');
  createPasswordToggle('signupConfirmPassword', 'toggleSignupConfirmPassword');
</script>

<!-- Main Content of index.php Ends Here -->

<?php
// Include the footer - this will output the closing body and html tags, and scripts
require_once __DIR__ . '/includes/footer.php';
?>