<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('admin');

// FIX: Added CSRF validation
validateCsrfToken($_POST['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    $service_name = isset($_POST['service_name']) ? trim($_POST['service_name']) : null;
    $category = isset($_POST['category']) ? trim($_POST['category']) : null;
    $description = isset($_POST['description']) ? trim($_POST['description']) : null;
    $price = isset($_POST['price']) ? (float)$_POST['price'] : null;
    $service_id = isset($_POST['service_id']) ? (int)$_POST['service_id'] : 0;

    try {
        if ($action === 'add') {
            if (empty($service_name) || empty($category) || $price === null || $price < 0) {
                $_SESSION['error_message'] = "Service Name, Category, and a valid Price (0 or more) are required.";
            } else {
                // Check if service name already exists (optional, might be allowed if category is different)
                // For simplicity, let's assume service name should be unique.
                $stmt_check = $pdo->prepare("SELECT service_id FROM services WHERE service_name = ?");
                $stmt_check->execute([$service_name]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "A service with the name '{$service_name}' already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO services (service_name, category, description, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$service_name, $category, $description, $price]);
                    $_SESSION['success_message'] = "Service '{$service_name}' added successfully to the catalog.";
                    log_action("Admin added service: {$service_name}, Category: {$category}, Price: {$price}");
                }
            }
        } elseif ($action === 'edit' && $service_id > 0) {
             if (empty($service_name) || empty($category) || $price === null || $price < 0) {
                $_SESSION['error_message'] = "Service Name, Category, and a valid Price are required for update.";
            } else {
                // Check if new service name conflicts with another existing service
                $stmt_check = $pdo->prepare("SELECT service_id FROM services WHERE service_name = ? AND service_id != ?");
                $stmt_check->execute([$service_name, $service_id]);
                if ($stmt_check->fetch()) {
                    $_SESSION['error_message'] = "Another service with the name '{$service_name}' already exists.";
                } else {
                    $stmt = $pdo->prepare("UPDATE services SET service_name = ?, category = ?, description = ?, price = ? WHERE service_id = ?");
                    $stmt->execute([$service_name, $category, $description, $price, $service_id]);
                    $_SESSION['success_message'] = "Service '{$service_name}' updated successfully.";
                    log_action("Admin updated service ID {$service_id} to Name: {$service_name}, Category: {$category}, Price: {$price}");
                }
            }
        } elseif ($action === 'delete' && $service_id > 0) {
            // IMPORTANT: Check if this service is part of any *active* or *past* booked_services.
            // Deleting a service that has been booked can cause data integrity issues or break reports.
            // Option 1: Prevent deletion if ever booked.
            // Option 2: "Soft delete" (add an `is_active` column to `services` table and set to false).
            // Option 3: Allow deletion but warn about historical data (risky).
            // For simplicity here, we'll check if it's in `booked_services`.
            $stmt_check_booked = $pdo->prepare("SELECT COUNT(*) FROM booked_services WHERE service_id = ?");
            $stmt_check_booked->execute([$service_id]);
            if ($stmt_check_booked->fetchColumn() > 0) {
                $_SESSION['error_message'] = "Cannot delete service: It has been requested by guests. Consider deactivating it instead (feature not yet implemented).";
            } else {
                $stmt_get_service_name = $pdo->prepare("SELECT service_name FROM services WHERE service_id = ?");
                $stmt_get_service_name->execute([$service_id]);
                $deleted_service_name = $stmt_get_service_name->fetchColumn() ?: "ID: {$service_id}";

                $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
                $stmt->execute([$service_id]);
                $_SESSION['success_message'] = "Service '" . escape($deleted_service_name) . "' deleted successfully from the catalog.";
                log_action("Admin deleted service: " . escape($deleted_service_name));
            }
        } else {
            $_SESSION['error_message'] = "Invalid action or service ID specified.";
        }
    } catch (PDOException $e) {
        error_log("Service Master Action Error: " . $e->getMessage());
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
         if (strpos(strtolower($e->getMessage()), 'foreign key constraint fails') !== false) {
             $_SESSION['error_message'] = "Operation failed. This service might be referenced in existing service bookings.";
        }
    }
} else {
    $_SESSION['error_message'] = "Invalid request method or action not set.";
}

header("Location: " . BASE_URL . "/admin/admin_services_master.php");
exit();
?>