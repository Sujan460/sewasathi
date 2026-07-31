<?php
/**
 * POST /api/admin/verify_payment.php
 * Body (JSON): { type: "booking"|"membership"|"subscription", id, action: "approve"|"reject", reason? }
 * Admin-only. This is the manual equivalent of the automated eSewa
 * success.php callbacks — same commission math and activation logic,
 * just triggered by an admin decision instead of eSewa's redirect.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/Commission.php";

$admin = require_role("admin");
$data = json_decode(file_get_contents("php://input"), true);

$type   = $data["type"] ?? "";
$id     = (int)($data["id"] ?? 0);
$action = $data["action"] ?? "";
$reason = trim($data["reason"] ?? "");

if (!in_array($type, ["booking", "membership", "subscription"], true) || !$id || !in_array($action, ["approve", "reject"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "type, id, and a valid action are required."]);
    exit;
}
if ($action === "reject" && !$reason) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "A rejection reason is required."]);
    exit;
}

if ($type === "booking") {
    $stmt = $pdo->prepare("SELECT p.*, b.customer_id, b.worker_id FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ? AND p.status = 'pending'");
    $stmt->execute([$id]);
    $payment = $stmt->fetch();
    if (!$payment) { http_response_code(404); echo json_encode(["success" => false, "message" => "Payment not found or already processed."]); exit; }

    if ($action === "reject") {
        $pdo->prepare("UPDATE payments SET status='failed', rejection_reason=?, verified_by=? WHERE id=?")->execute([$reason, $admin["id"], $id]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment rejected', ?)")
            ->execute([$payment["customer_id"], "Your payment couldn't be verified: {$reason}. Please resubmit."]);
        echo json_encode(["success" => true, "message" => "Payment rejected."]);
        exit;
    }

    $rate = resolve_commission_rate($pdo, (int)$payment["worker_id"]);
    $commission = round((float)$payment["amount"] * $rate / 100, 2);
    $payout = round((float)$payment["amount"] - $commission, 2);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            UPDATE payments SET status='complete', paid_at=NOW(), verified_by=?,
                commission_rate=?, platform_commission=?, worker_payout=?
            WHERE id=?
        ")->execute([$admin["id"], $rate, $commission, $payout, $id]);

        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment confirmed', 'Your payment has been verified.')")
            ->execute([$payment["customer_id"]]);

        $stmt = $pdo->prepare("SELECT user_id FROM workers WHERE id = ?");
        $stmt->execute([$payment["worker_id"]]);
        $workerUserId = $stmt->fetchColumn();
        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment received', ?)")
            ->execute([$workerUserId, "You received Rs " . number_format($payout, 2) . " for a completed job."]);

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Could not finalize payment."]);
        exit;
    }
    echo json_encode(["success" => true, "message" => "Payment verified and job payout recorded."]);

} elseif ($type === "membership") {
    $stmt = $pdo->prepare("SELECT * FROM membership_payments WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $payment = $stmt->fetch();
    if (!$payment) { http_response_code(404); echo json_encode(["success" => false, "message" => "Payment not found or already processed."]); exit; }

    if ($action === "reject") {
        $pdo->prepare("UPDATE membership_payments SET status='failed', rejection_reason=?, verified_by=? WHERE id=?")->execute([$reason, $admin["id"], $id]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment rejected', ?)")
            ->execute([$payment["user_id"], "Your membership payment couldn't be verified: {$reason}. Please resubmit."]);
        echo json_encode(["success" => true, "message" => "Payment rejected."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT duration_days, name FROM membership_plans WHERE id = ?");
    $stmt->execute([$payment["plan_id"]]);
    $plan = $stmt->fetch();

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE membership_payments SET status='complete', paid_at=NOW(), verified_by=? WHERE id=?")->execute([$admin["id"], $id]);
        $pdo->prepare("UPDATE user_memberships SET status='expired' WHERE user_id=? AND status='active'")->execute([$payment["user_id"]]);
        $expiresAt = date("Y-m-d H:i:s", strtotime("+{$plan['duration_days']} days"));
        $pdo->prepare("INSERT INTO user_memberships (user_id, plan_id, status, expires_at) VALUES (?, ?, 'active', ?)")
            ->execute([$payment["user_id"], $payment["plan_id"], $expiresAt]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Membership activated', ?)")
            ->execute([$payment["user_id"], "Your {$plan['name']} membership is now active."]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Could not activate membership."]);
        exit;
    }
    echo json_encode(["success" => true, "message" => "Membership verified and activated."]);

} else { // subscription
    $stmt = $pdo->prepare("SELECT * FROM worker_subscription_payments WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $payment = $stmt->fetch();
    if (!$payment) { http_response_code(404); echo json_encode(["success" => false, "message" => "Payment not found or already processed."]); exit; }

    $stmt = $pdo->prepare("SELECT user_id FROM workers WHERE id = ?");
    $stmt->execute([$payment["worker_id"]]);
    $workerUserId = $stmt->fetchColumn();

    if ($action === "reject") {
        $pdo->prepare("UPDATE worker_subscription_payments SET status='failed', rejection_reason=?, verified_by=? WHERE id=?")->execute([$reason, $admin["id"], $id]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment rejected', ?)")
            ->execute([$workerUserId, "Your subscription payment couldn't be verified: {$reason}. Please resubmit."]);
        echo json_encode(["success" => true, "message" => "Payment rejected."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT duration_days, name FROM worker_subscription_plans WHERE id = ?");
    $stmt->execute([$payment["plan_id"]]);
    $plan = $stmt->fetch();

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE worker_subscription_payments SET status='complete', paid_at=NOW(), verified_by=? WHERE id=?")->execute([$admin["id"], $id]);
        $pdo->prepare("UPDATE worker_subscriptions SET status='expired' WHERE worker_id=? AND status='active'")->execute([$payment["worker_id"]]);
        $expiresAt = date("Y-m-d H:i:s", strtotime("+{$plan['duration_days']} days"));
        $pdo->prepare("INSERT INTO worker_subscriptions (worker_id, plan_id, status, expires_at) VALUES (?, ?, 'active', ?)")
            ->execute([$payment["worker_id"], $payment["plan_id"], $expiresAt]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Subscription activated', ?)")
            ->execute([$workerUserId, "Your {$plan['name']} subscription is now active."]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Could not activate subscription."]);
        exit;
    }
    echo json_encode(["success" => true, "message" => "Subscription verified and activated."]);
}
