<?php
// This is a standalone setup script. It should only run if no admin exists.
// It does not use the standard header/footer.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// First, double-check if an admin already exists. If so, redirect away.
try {
    $stmt_check = $pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON u.role_id = r.role_id WHERE r.role_name = 'admin'");
    if ($stmt_check->fetchColumn() > 0) {
        // An admin exists, this page should not be accessible.
        header("Location: " . BASE_URL . "/index.php");
        exit;
    }
} catch (PDOException $e) {
    die("Database check failed: " . $e->getMessage());
}


$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    validateCsrfToken($_POST['csrf_token'] ?? '');

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($username) || empty($password)) {
        $errors[] = "All fields are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt_role = $pdo->query("SELECT role_id FROM roles WHERE role_name = 'admin'");
            $admin_role_id = $stmt_role->fetchColumn();
            if (!$admin_role_id) {
                throw new Exception("CRITICAL: 'admin' role not found in the database.");
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt_insert = $pdo->prepare(
                "INSERT INTO users (full_name, email, username, password_hash, role_id, created_at) 
                 VALUES (:full_name, :email, :username, :password_hash, :role_id, NOW())"
            );
            $stmt_insert->execute([
                ':full_name' => $full_name,
                ':email' => $email,
                ':username' => $username,
                ':password_hash' => $password_hash,
                ':role_id' => $admin_role_id
            ]);

            $pdo->commit();

            log_action("Initial administrator account '{$username}' created via setup script.");
            $_SESSION['success_message'] = "Administrator account created successfully! You can now log in.";
            header("Location: " . BASE_URL . "/index.php");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "An error occurred: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMS Initial Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f0f2f5; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center" style="min-height: 100vh;">
            <div class="col-md-6">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white text-center py-4">
                        <h2 class="mb-0"><i class="bi bi-shield-lock-fill me-2"></i>Hotel Management System Setup</h2>
                    </div>
                    <div class="card-body p-5">
                        <p class="text-center text-muted mb-4">No administrator account found. Please create the first admin user to proceed.</p>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="setup.php">
                            <?php csrfInput(); ?>
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password (min. 8 characters)</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">Create Admin Account</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>