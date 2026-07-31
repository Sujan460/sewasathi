<?php
/**
 * GET /api/membership/success.php?data=<base64>
 * Same two-layer verification as api/payment/success.php (signature +
 * independent status-API check) — see that file for the reasoning.
 * On confirmed payment, activates the membership for plan.duration_days.
 */

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Esewa.php";

$FRONTEND = "http://localhost/sewasathi/frontend"; // must match your WAMP folder name

function redirect_with_message(string $frontend, string $status, string $message): never
{
    header("Location: {$frontend}/membership-result.html?status={$status}&message=" . urlencode($message));
    exit;
}

$base64 = $_GET["data"] ?? "";
if (!$base64) redirect_with_message($FRONTEND, "failed", "No payment data received.");

$esewa = new Esewa();
$callback = $esewa->decodeAndVerifyCallback($base64);
if (!$callback) redirect_with_message($FRONTEND, "failed", "Payment verification failed. If money was deducted, contact support.");

$transactionUuid = $callback["transaction_uuid"];
$totalAmount = (float) str_replace(",", "", $callback["total_amount"]);

$stmt = $pdo->prepare("SELECT * FROM membership_payments WHERE transaction_uuid = ?");
$stmt->execute([$transactionUuid]);
$payment = $stmt->fetch();
if (!$payment) redirect_with_message($FRONTEND, "failed", "Unrecognized transaction.");

if ($payment["status"] === "complete") {
    redirect_with_message($FRONTEND, "success", "Membership already active.");
}

if (abs($totalAmount - (float)$payment["amount"]) > 0.01) {
    error_log("eSewa membership amount mismatch for {$transactionUuid}: expected {$payment['amount']}, got {$totalAmount}");
    $pdo->prepare("UPDATE membership_payments SET status = 'failed', raw_response = ? WHERE id = ?")
        ->execute([json_encode($callback), $payment["id"]]);
    redirect_with_message($FRONTEND, "failed", "Payment amount mismatch. Please contact support.");
}

$statusResult = $esewa->checkStatus($transactionUuid, (float)$payment["amount"]);
if (!$statusResult || ($statusResult["status"] ?? null) !== "COMPLETE") {
    $pdo->prepare("UPDATE membership_payments SET status = 'pending', raw_response = ? WHERE id = ?")
        ->execute([json_encode($callback), $payment["id"]]);
    redirect_with_message($FRONTEND, "pending", "Payment is being confirmed. This can take a few minutes.");
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE membership_payments SET status='complete', esewa_ref_id=?, raw_response=?, paid_at=NOW() WHERE id=?")
        ->execute([$statusResult["ref_id"] ?? null, json_encode($statusResult), $payment["id"]]);

    $stmt = $pdo->prepare("SELECT duration_days, name FROM membership_plans WHERE id = ?");
    $stmt->execute([$payment["plan_id"]]);
    $plan = $stmt->fetch();

    // Deactivate any previous membership before activating the new one —
    // a customer should only ever have one active plan at a time.
    $pdo->prepare("UPDATE user_memberships SET status = 'expired' WHERE user_id = ? AND status = 'active'")
        ->execute([$payment["user_id"]]);

    $expiresAt = date("Y-m-d H:i:s", strtotime("+{$plan['duration_days']} days"));
    $pdo->prepare("INSERT INTO user_memberships (user_id, plan_id, status, expires_at) VALUES (?, ?, 'active', ?)")
        ->execute([$payment["user_id"], $payment["plan_id"], $expiresAt]);

    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Membership activated', ?)")
        ->execute([$payment["user_id"], "Your {$plan['name']} membership is now active."]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Failed to activate membership for {$transactionUuid}: " . $e->getMessage());
    redirect_with_message($FRONTEND, "failed", "Something went wrong activating your membership. Contact support.");
}

redirect_with_message($FRONTEND, "success", "Membership activated!");
