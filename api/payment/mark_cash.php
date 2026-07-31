<?php
/**
 * POST /api/payment/mark_cash.php
 * Body (JSON): { booking_id }
 * Worker-only. Matches FR-5.4 — cash is the fallback when the customer
 * doesn't use eSewa. The worker confirms they received it.
 *
 * NOTE ON COMMISSION: for cash jobs, the worker physically already holds
 * the full amount — the platform has no way to automatically collect its
 * commission the way it can with an eSewa payment (where the money lands
 * with the platform first). This endpoint still RECORDS what the
 * commission/payout *should* be for reporting purposes, but actually
 * collecting a cash-job commission from the worker (e.g. deducting it
 * from their next eSewa payout) is a real operational process this
 * codebase doesn't automate — worth deciding before relying on it.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/Commission.php";

$user = require_role("worker");
$data = json_decode(file_get_contents("php://input"), true);
$bookingId = (int)($data["booking_id"] ?? 0);

$stmt = $pdo->prepare("
    SELECT b.id, b.amount, b.status
    FROM bookings b JOIN workers w ON w.id = b.worker_id
    WHERE b.id = ? AND w.user_id = ?
");
$stmt->execute([$bookingId, $user["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}
if ($booking["status"] !== "completed") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "Only completed bookings can be marked as paid."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM payments WHERE booking_id = ? AND status = 'complete'");
$stmt->execute([$bookingId]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This booking is already marked as paid."]);
    exit;
}

$transactionUuid = "CASH-" . date("YmdHis") . "-{$bookingId}";
$stmt2 = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt2->execute([$user["id"]]);
$workerId = $stmt2->fetchColumn();
$commissionRate = resolve_commission_rate($pdo, (int)$workerId);
$platformCommission = round((float)$booking["amount"] * $commissionRate / 100, 2);
$workerPayout = round((float)$booking["amount"] - $platformCommission, 2);

$pdo->prepare("
    INSERT INTO payments (booking_id, transaction_uuid, amount, commission_rate, platform_commission, worker_payout, method, status, paid_at)
    VALUES (?, ?, ?, ?, ?, ?, 'cash', 'complete', NOW())
")->execute([$bookingId, $transactionUuid, $booking["amount"], $commissionRate, $platformCommission, $workerPayout]);

echo json_encode(["success" => true, "message" => "Marked as paid by cash."]);
