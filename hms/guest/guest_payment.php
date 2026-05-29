<?php
$page_title = "Payments";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('guest');
$user_id = $_SESSION['user_id'];

generateCsrfToken();

// --- Payment for a specific invoice ---
$invoice_to_pay = null;
if (isset($_GET['invoice_pk'])) {
    $invoice_pk_to_pay = (int)$_GET['invoice_pk'];
    if ($invoice_pk_to_pay > 0) {
        try {
            $stmt_inv_pay = $pdo->prepare("
                SELECT i.*, 
                       GROUP_CONCAT(DISTINCT CONCAT(rt.type_name, ' (', r.room_number, ')') SEPARATOR ', ') as room_details,
                       GROUP_CONCAT(DISTINCT s.service_name SEPARATOR ', ') as service_details
                FROM invoices i
                LEFT JOIN bookings bk ON i.invoice_pk = bk.invoice_pk AND bk.user_id = i.user_id
                LEFT JOIN rooms r ON bk.room_id = r.room_id
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                LEFT JOIN booked_services bs ON i.invoice_pk = bs.invoice_pk AND bs.user_id = i.user_id
                LEFT JOIN services s ON bs.service_id = s.service_id
                WHERE i.invoice_pk = ? AND i.user_id = ? AND i.status = 'pending'
                GROUP BY i.invoice_pk
            ");
            $stmt_inv_pay->execute([$invoice_pk_to_pay, $user_id]);
            $invoice_to_pay = $stmt_inv_pay->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching invoice to pay {$invoice_pk_to_pay} for user {$user_id}: " . $e->getMessage());
            $_SESSION['error_message'] = "Error loading invoice details.";
        }
    }
}


// --- Fetch all invoices for history (paid and unpaid) ---
$invoices_history = [];
try {
    $stmt_history = $pdo->prepare("
        SELECT 
            i.invoice_pk, i.invoice_ref, i.total_amount, i.due_date, i.status AS invoice_status,
            p.payment_date, p.payment_method, p.status AS payment_status,
            (
                SELECT GROUP_CONCAT(DISTINCT CONCAT(rt.type_name, ' (Room ', r.room_number, ')') SEPARATOR '; ')
                FROM bookings bk
                JOIN rooms r ON bk.room_id = r.room_id
                JOIN room_types rt ON r.room_type_id = rt.room_type_id
                WHERE bk.invoice_pk = i.invoice_pk
            ) AS room_items,
            (
                SELECT GROUP_CONCAT(DISTINCT s.service_name SEPARATOR '; ')
                FROM booked_services bs
                JOIN services s ON bs.service_id = s.service_id
                WHERE bs.invoice_pk = i.invoice_pk
            ) AS service_items
        FROM invoices i
        LEFT JOIN payments p ON i.invoice_pk = p.invoice_pk
        WHERE i.user_id = ?
        ORDER BY i.created_at DESC
    ");
    $stmt_history->execute([$user_id]);
    $invoices_history = $stmt_history->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching invoice history for user {$user_id}: " . $e->getMessage());
    $_SESSION['error_message'] = "Could not load payment history. DB Error: " . $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav_guest.php';
?>
<div class="container py-5">
    <?php if ($invoice_to_pay): ?>
    <section class="mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-7 col-md-9">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-success text-white py-3">
                        <h3 class="mb-0"><i class="bi bi-credit-card-2-front-fill me-2"></i>Pay Invoice: <?php echo escape($invoice_to_pay['invoice_ref']); ?></h3>
                    </div>
                    <div class="card-body p-4 p-md-5">
                        <h4 class="text-primary">Invoice Summary</h4>
                        <p class="fs-4">Amount Due: <strong class="text-success"><?php echo format_price($invoice_to_pay['total_amount']); ?></strong></p>
                        <?php
                            $invoice_items = [];
                            if(!empty($invoice_to_pay['room_details'])) $invoice_items[] = "Rooms: " . escape($invoice_to_pay['room_details']);
                            if(!empty($invoice_to_pay['service_details'])) $invoice_items[] = "Services: " . escape($invoice_to_pay['service_details']);
                        ?>
                        <?php if(!empty($invoice_items)): ?>
                        <p class="text-muted"><strong>Details:</strong> <?php echo implode('; ', $invoice_items); ?></p>
                        <?php endif; ?>
                        <hr>
                        <h4 class="text-primary mt-4">Payment Details (Simulated)</h4>
                        <form action="<?php echo BASE_URL; ?>/guest/actions/process_payment_action.php" method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="invoice_pk" value="<?php echo $invoice_to_pay['invoice_pk']; ?>">
                            <input type="hidden" name="amount" value="<?php echo $invoice_to_pay['total_amount']; ?>">
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Payment Method</label>
                                <select name="payment_method" id="payment_method" class="form-select form-select-lg" required>
                                    <option value="">-- Select Method --</option>
                                    <option value="Credit Card">Credit Card (Simulated)</option>
                                    <option value="PayPal">PayPal (Simulated)</option>
                                    <option value="Bank Transfer">Bank Transfer (Simulated)</option>
                                </select>
                                <div class="invalid-feedback">Please select a payment method.</div>
                            </div>
                            <div class="mb-3">
                                <label for="card_number" class="form-label">Card/Account Number (Simulated)</label>
                                <input type="text" name="card_number" id="card_number" class="form-control form-control-lg" placeholder="e.g., 1234-5678-9012-3456 for card">
                                <small class="form-text text-muted">Enter any dummy number for simulation.</small>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success btn-lg mt-2"><i class="bi bi-lock-fill me-2"></i>Securely Pay <?php echo format_price($invoice_to_pay['total_amount']); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <hr class="my-5">
    <?php endif; ?>

    <section>
        <div class="text-center mb-5">
            <h1 class="display-5 text-primary">My Payment History</h1>
             <p class="lead text-muted">Review your past transactions.</p>
        </div>
        
        <div class="table-responsive shadow-sm rounded">
          <table id="payment-history-table" class="table table-hover table-striped align-middle">
            <thead class="table-dark">
              <tr class="text-center">
                <th>Invoice Ref</th>
                <th>Amount</th>
                <th class="text-start">Details</th>
                <th>Invoice Status</th>
                <th>Actions / Payment Info</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($invoices_history)): ?>
                <tr><td colspan="5" class="text-center py-4 fs-5 text-muted">
                    <i class="bi bi-receipt me-2"></i>No invoices or payment history found.
                </td></tr>
              <?php else: ?>
                <?php foreach ($invoices_history as $invoice):
                    $item_description_parts = [];
                    if (!empty($invoice['room_items'])) $item_description_parts[] = '<strong>Rooms:</strong> ' . escape($invoice['room_items']);
                    if (!empty($invoice['service_items'])) $item_description_parts[] = '<strong>Services:</strong> ' . escape($invoice['service_items']);
                    $item_desc_text = !empty($item_description_parts) ? implode('<br>', $item_description_parts) : 'N/A';
                ?>
                <tr class="text-center">
                  <td><?php echo escape($invoice['invoice_ref']); ?></td>
                  <td class="fw-bold"><?php echo format_price($invoice['total_amount']); ?></td>
                  <td class="text-start small"><?php echo $item_desc_text; ?></td>
                  <td>
                    <span class="badge fs-6 <?php 
                        switch($invoice['invoice_status']) {
                            case 'paid': echo 'bg-success-subtle text-success-emphasis border border-success-subtle'; break;
                            case 'pending': echo 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'; break;
                            case 'cancelled': echo 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'; break;
                            default: echo 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle'; break;
                        }
                    ?>">
                        <i class="bi bi-patch-check-fill me-1"></i><?php echo escape(ucfirst($invoice['invoice_status'])); ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($invoice['invoice_status'] === 'pending' && $invoice['total_amount'] > 0): ?>
                        <a href="<?php echo BASE_URL; ?>/guest/guest_payment.php?invoice_pk=<?php echo $invoice['invoice_pk']; ?>" class="btn btn-sm btn-success">
                            <i class="bi bi-credit-card-2-front-fill me-1"></i>Pay Now
                        </a>
                    <?php elseif ($invoice['invoice_status'] === 'paid' && $invoice['payment_date']): ?>
                        <div class="small text-muted">
                            Paid on: <strong><?php echo escape(date('M d, Y', strtotime($invoice['payment_date']))); ?></strong><br>
                            Method: <strong><?php echo escape($invoice['payment_method']); ?></strong>
                        </div>
                    <?php elseif ($invoice['invoice_status'] === 'pending' && $invoice['total_amount'] == 0): ?>
                        <span class="text-muted small fst-italic">Complimentary</span>
                    <?php else: ?>
                        <span class="text-muted small fst-italic">No Action Required</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
    </section>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>