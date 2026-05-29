<?php
$page_title = "System Reports";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// --- Example: Basic Revenue Summary for a period ---
$report_start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$report_end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$total_revenue = 0;
$room_revenue = 0;
$service_revenue = 0;

try {
    // Total payments completed within the period
    $stmt_total = $pdo->prepare("
        SELECT SUM(p.amount) 
        FROM payments p 
        WHERE p.status = 'completed' AND DATE(p.payment_date) BETWEEN ? AND ?
    ");
    $stmt_total->execute([$report_start_date, $report_end_date]);
    $total_revenue = (float)$stmt_total->fetchColumn();

    // Room revenue (sum of booking_amount for bookings whose invoices were paid in period)
    // This is a simplified approach. A more accurate way would be to sum payments tied to invoices that ONLY contain room bookings.
    $stmt_room_rev = $pdo->prepare("
        SELECT SUM(b.booking_amount) 
        FROM bookings b
        JOIN invoices i ON b.invoice_pk = i.invoice_pk
        JOIN payments p ON i.invoice_pk = p.invoice_pk
        WHERE p.status = 'completed' AND DATE(p.payment_date) BETWEEN ? AND ?
    ");
    $stmt_room_rev->execute([$report_start_date, $report_end_date]);
    $room_revenue = (float)$stmt_room_rev->fetchColumn();
    
    // Service revenue (similar logic)
    $stmt_service_rev = $pdo->prepare("
        SELECT SUM(bs.service_amount)
        FROM booked_services bs
        JOIN invoices i ON bs.invoice_pk = i.invoice_pk
        JOIN payments p ON i.invoice_pk = p.invoice_pk
        WHERE p.status = 'completed' AND DATE(p.payment_date) BETWEEN ? AND ?
    ");
    $stmt_service_rev->execute([$report_start_date, $report_end_date]);
    $service_revenue = (float)$stmt_service_rev->fetchColumn();

    // If total doesn't match sum of room + service, it might be due to invoices with mixed items or direct payments not itemized.
    // For more accuracy, payments should be broken down by line item type.

} catch (PDOException $e) {
    error_log("Admin Reports Error: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not generate report data.";
}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_admin.php';
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-bar-chart-line-fill me-2"></i>System Reports</h2>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">Revenue Summary</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row gx-3 gy-2 align-items-end mb-3">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo escape($report_start_date); ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date:</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo escape($report_end_date); ?>">
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel-fill"></i> Generate</button>
                </div>
            </form>
            <hr>
            <h4>Report for Period: <?php echo escape(date('M d, Y', strtotime($report_start_date))); ?> - <?php echo escape(date('M d, Y', strtotime($report_end_date))); ?></h4>
            <div class="row mt-3">
                <div class="col-md-4">
                    <div class="alert alert-success text-center">
                        <h5>Total Revenue</h5>
                        <p class="fs-3 fw-bold mb-0"><?php echo format_price($total_revenue); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                     <div class="alert alert-info text-center">
                        <h5>Room Revenue (Approx.)</h5>
                        <p class="fs-3 fw-bold mb-0"><?php echo format_price($room_revenue); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                     <div class="alert alert-warning text-center">
                        <h5>Service Revenue (Approx.)</h5>
                        <p class="fs-3 fw-bold mb-0"><?php echo format_price($service_revenue); ?></p>
                    </div>
                </div>
            </div>
            <small class="text-muted">* Revenue figures are based on completed payments within the selected period. Itemized revenue is approximate.</small>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Occupancy Report (Placeholder)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">This section would display room occupancy rates, average length of stay, etc. Requires more complex SQL queries and potentially date range filters.</p>
                    <div class="chart-container placeholder-wave" style="height: 250px; background-color: #e9ecef;">
                        <div class="d-flex align-items-center justify-content-center h-100 text-muted small">[Occupancy Chart Would Appear Here]</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Popular Services (Placeholder)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">This section would show most frequently booked services, revenue per service, etc.</p>
                     <div class="chart-container placeholder-wave" style="height: 250px; background-color: #e9ecef;">
                        <div class="d-flex align-items-center justify-content-center h-100 text-muted small">[Service Popularity Chart Would Appear Here]</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <p class="text-center mt-3">
        <a href="#" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i> Export Full Report (Coming Soon)</a>
    </p>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>