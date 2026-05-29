<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireRole('guest');

// Validate the CSRF token
validateCsrfToken($_POST['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate all inputs from the form
    $user_id = $_SESSION['user_id'];
    $invoice_pk = isset($_POST['invoice_pk']) ? (int)$_POST['invoice_pk'] : 0;
    $amount_paid = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';

    // Basic validation
    if ($invoice_pk <= 0 || $amount_paid <= 0 || empty($payment_method)) {
        $_SESSION['error_message'] = "Invalid payment data. Please try again.";
        header("Location: " . BASE_URL . "/guest/guest_payment.php");
        exit;
    }

    try {
        // Use a transaction for data integrity
        $pdo->beginTransaction();

        // Security Check: Verify the invoice exists, belongs to the user, is pending, and the amount matches.
        $stmt_verify = $pdo->prepare("
            SELECT total_amount FROM invoices 
            WHERE invoice_pk = ? AND user_id = ? AND status = 'pending'
        ");
        $stmt_verify->execute([$invoice_pk, $user_id]);
        $invoice = $stmt_verify->fetch();

        if (!$invoice) {
            throw new Exception("Invoice not found, already paid, or does not belong to you.");
        }
        
        // Verify the amount from the form matches the database amount
        if (abs((float)$invoice['total_amount'] - $amount_paid) > 0.01) {
            throw new Exception("Payment amount does not match the invoice amount.");
        }

        // Record the payment in the 'payments' table
        // Create a simulated transaction reference
        $transaction_ref = 'SIM_TXN_' . strtoupper(bin2hex(random_bytes(8))); 
        
        // FIX: Changed 'transaction_id' to 'transaction_ref' to match your schema
        $stmt_insert_payment = $pdo->prepare("
            INSERT INTO payments (invoice_pk, user_id, amount, payment_method, transaction_ref, status) 
            VALUES (?, ?, ?, ?, ?, 'completed')
        ");
        $stmt_insert_payment->execute([
            $invoice_pk,
            $user_id,
            $amount_paid,
            $payment_method,
            $transaction_ref // Use the correct variable here
        ]);
        
        // Update the invoice status to 'paid'
        $stmt_update_invoice = $pdo->prepare("UPDATE invoices SET status = 'paid' WHERE invoice_pk = ?");
        $stmt_update_invoice->execute([$invoice_pk]);
        
        // If all queries succeeded, commit the transaction
        $pdo->commit();

        log_action("Payment successful for invoice PK {$invoice_pk} (Amount: {$amount_paid}) by user {$user_id}.");
        $_SESSION['success_message'] = "Payment of " . format_price($amount_paid) . " was successful! Thank you.";
        header("Location: " . BASE_URL . "/guest/guest_payment.php"); // Redirect to the main history page
        exit;

    } catch (Exception $e) {
        // If anything went wrong, roll back the transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Payment processing failed for user {$user_id}, invoice PK {$invoice_pk}: " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred during payment processing: " . $e->getMessage();
        header("Location: " . BASE_URL . "/guest/guest_payment.php?invoice_pk=" . $invoice_pk);
        exit;
    }
} else {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: " . BASE_URL . "/guest/guest_payment.php");
    exit;
}
?>