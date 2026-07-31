<?php
/**
 * GET /api/payment/success.php?data=<base64>
 * This is the URL eSewa redirects the browser to after a successful payment
 * (it's the "success_url" we sent in initiate.php).
 *
 * Verification is deliberately two layers, per eSewa's own guidance:
 *   1. Verify the HMAC signature on the redirect payload (proves it came from eSewa).
 *   2. Call eSewa's status API independently (proves it isn't a replayed/stale redirect).
 * A booking is only marked paid if BOTH pass. This is the step that's most
 * often skipped in tutorials, and skipping it is what lets an attacker replay
 * an old success URL and get a free service.
 */

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Esewa.php";
require_once __DIR__ . "/../../app/Commission.php";

$FRONTEND = "http://localhost/sewasathi/frontend"; // must match your actual WAMP folder name (see config/esewa.php note)

function redirect_with_message(string $frontend, string $status, string $message): never
{
    header("Location: {$frontend}/payment-result.html?status={$status}&message=" . urlencode($message));
    exit;
}

$base64 = $_GET["data"] ?? "";
if (!$base64) {
    redirect_with_message($FRONTEND, "failed", "No payment data received.");
}

$esewa = new Esewa();
$callback = $esewa->decodeAndVerifyCallback($base64);

if (!$callback) {
    error_log("eSewa callback signature verification FAILED. Raw: " . $base64);
    redirect_with_message($FRONTEND, "failed", "Payment verification failed. If money was deducted, contact support.");
}

$transactionUuid = $callback["transaction_uuid"];
$totalAmount     = (float) str_replace(",", "", $callback["total_amount"]);

$stmt = $pdo->prepare("SELECT * FROM payments WHERE transaction_uuid = ?");
$stmt->execute([$transactionUuid]);
$payment = $stmt->fetch();

if (!$payment) {
    error_log("eSewa callback for unknown transaction_uuid: {$transactionUuid}");
    redirect_with_message($FRONTEND, "failed", "Unrecognized transaction.");
}

if ($payment["status"] === "complete") {
    // Already processed (user hit refresh / back button) — don't double-credit anything
    redirect_with_message($FRONTEND, "success", "Payment already confirmed.");
}

// Amount tamper check — the redirect says X, our own DB record says what it should be
if (abs($totalAmount - (float)$payment["amount"]) > 0.01) {
    error_log("eSewa amount mismatch for {$transactionUuid}: expected {$payment['amount']}, got {$totalAmount}");
    $pdo->prepare("UPDATE payments SET status = 'failed', raw_response = ? WHERE id = ?")
        ->execute([json_encode($callback), $payment["id"]]);
    redirect_with_message($FRONTEND, "failed", "Payment amount mismatch. Please contact support.");
}

// ---- Layer 2: confirm independently via eSewa's status API ----
$statusResult = $esewa->checkStatus($transactionUuid, (float)$payment["amount"]);

if (!$statusResult || ($statusResult["status"] ?? null) !== "COMPLETE") {
    $pdo->prepare("UPDATE payments SET status = 'pending', raw_response = ? WHERE id = ?")
        ->execute([json_encode($callback), $payment["id"]]);
    // Don't hard-fail here — eSewa might just be slow. Leave it 'pending' so an
    // admin or a retry can reconcile it, rather than falsely telling the user it failed.
    redirect_with_message($FRONTEND, "pending", "Payment is being confirmed. This can take a few minutes.");
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT worker_id, customer_id FROM bookings WHERE id = ?");
    $stmt->execute([$payment["booking_id"]]);
    $booking = $stmt->fetch();

    $commissionRate = resolve_commission_rate($pdo, (int)$booking["worker_id"]);
    $platformCommission = round((float)$payment["amount"] * $commissionRate / 100, 2);
    $workerPayout = round((float)$payment["amount"] - $platformCommission, 2);

    $pdo->prepare("
        UPDATE payments
        SET status='complete', esewa_ref_id=?, raw_response=?, paid_at=NOW(),
            commission_rate=?, platform_commission=?, worker_payout=?
        WHERE id=?
    ")->execute([$statusResult["ref_id"] ?? null, json_encode($statusResult), $commissionRate, $platformCommission, $workerPayout, $payment["id"]]);

    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment confirmed', 'Your eSewa payment was successful.')")
        ->execute([$booking["customer_id"]]);

    $stmt = $pdo->prepare("SELECT user_id FROM workers WHERE id = ?");
    $stmt->execute([$booking["worker_id"]]);
    $workerUserId = $stmt->fetchColumn();
    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment received', ?)")
        ->execute([$workerUserId, "You received Rs " . number_format($workerPayout, 2) . " for a completed booking."]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Failed to finalize payment {$transactionUuid}: " . $e->getMessage());
    redirect_with_message($FRONTEND, "failed", "Something went wrong confirming your payment. Contact support.");
}

redirect_with_message($FRONTEND, "success", "Payment successful.");
