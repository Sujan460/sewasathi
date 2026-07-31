<?php
/**
 * GET /api/wallet/summary.php
 * Worker-only.
 *
 * No balance is ever stored — everything here is computed live from the
 * payments and withdrawal_requests tables so it can't drift out of sync:
 *   - "Pending" = worker_payout from jobs paid in the last 24 hours (a
 *     short clearing window, same idea real payment processors use)
 *   - "Available" = worker_payout older than 24 hours, minus every
 *     withdrawal that isn't rejected (pending/approved/paid all reserve
 *     the money so it can't be withdrawn twice while awaiting action)
 *   - "Withdrawn" = withdrawals actually marked paid by an admin
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");

$stmt = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt->execute([$user["id"]]);
$workerId = $stmt->fetchColumn();
if (!$workerId) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Worker profile not found."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(p.worker_payout), 0)
    FROM payments p JOIN bookings b ON b.id = p.booking_id
    WHERE b.worker_id = ? AND p.status = 'complete' AND p.paid_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
");
$stmt->execute([$workerId]);
$cleared = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(p.worker_payout), 0)
    FROM payments p JOIN bookings b ON b.id = p.booking_id
    WHERE b.worker_id = ? AND p.status = 'complete' AND p.paid_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
");
$stmt->execute([$workerId]);
$pending = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM withdrawal_requests WHERE worker_id = ? AND status IN ('pending','approved','paid')");
$stmt->execute([$workerId]);
$reserved = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM withdrawal_requests WHERE worker_id = ? AND status = 'paid'");
$stmt->execute([$workerId]);
$withdrawn = (float)$stmt->fetchColumn();

$available = round($cleared - $reserved, 2);

$stmt = $pdo->prepare("
    SELECT id, amount, method, status, requested_at, processed_at, admin_note
    FROM withdrawal_requests WHERE worker_id = ? ORDER BY requested_at DESC LIMIT 20
");
$stmt->execute([$workerId]);

echo json_encode([
    "success" => true,
    "wallet" => [
        "available_balance" => max($available, 0),
        "pending_balance"   => $pending,
        "total_withdrawn"   => $withdrawn,
    ],
    "withdrawal_history" => $stmt->fetchAll(),
]);
