<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('receptionist');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booked_service_id = isset($_POST['booked_service_id']) ? intval($_POST['booked_service_id']) : 0;
    $new_status = isset($_POST['new_status']) ? trim($_POST['new_status']) : '';
    $current_tab_name = isset($_POST['current_tab_name']) ? trim($_POST['current_tab_name']) : '';

    $allowed_statuses = ['confirmed', 'in_progress', 'completed', 'cancelled'];

    if ($booked_service_id > 0 && in_array($new_status, $allowed_statuses)) {
        try {
            // Add logic here if needed, e.g., if 'completed', ensure payment or add to folio.
            $stmt = $pdo->prepare("UPDATE booked_services SET status = :new_status WHERE booked_service_id = :id");
            $stmt->bindParam(':new_status', $new_status);
            $stmt->bindParam(':id', $booked_service_id);
            $stmt->execute();
            $_SESSION['success_message'] = "Service Request #SRV-{$booked_service_id} status updated successfully.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Failed to update service status: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Invalid data for service status update.";
    }
}

$redirect_url = BASE_URL . "/reception/reception_services.php";
if (!empty($current_tab_name)) {
    $redirect_url .= "?tab=" . urlencode($current_tab_name);
}
header("Location: " . $redirect_url);
exit();
?>