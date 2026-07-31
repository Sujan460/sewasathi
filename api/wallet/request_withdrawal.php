<?php
/**
 * POST /api/wallet/request_withdrawal.php
 * Body (JSON): { amount, method: "esewa"|"bank", account_details }
 * Worker-only. Validates against the live available balance (see
 * api/wallet/summary.php for how that's computed) so a worker can't
 * request more than they actually have.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");
$data = json_decode(file_get_contents("php://input"), true);

$amount = (float)($data["amount"] ?? 0);
$method = $data["method"] ?? "esewa";
$accountDetails = trim($data["account_details"] ?? "");

if ($amount <= 0) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Enter a valid amount."]);
    exit;
}
if (!in_array($method, ["esewa", "bank"], true) || !$accountDetails) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Choose a payout method and enter your account details."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt->execute([$user["id"]]);
$workerId = $stmt->fetchColumn();

// Recompute available balance the same way summary.php does — never trust
// a client-supplied balance.
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(p.worker_payout), 0)
    FROM payments p JOIN bookings b ON b.id = p.booking_id
    WHERE b.worker_id = ? AND p.status = 'complete' AND p.paid_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
");
$stmt->execute([$workerId]);
$cleared = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM withdrawal_requests WHERE worker_id = ? AND status IN ('pending','approved','paid')");
$stmt->execute([$workerId]);
$reserved = (float)$stmt->fetchColumn();

$available = round($cleared - $reserved, 2);

if ($amount > $available) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "You can withdraw at most Rs " . number_format($available, 2) . " right now."]);
    exit;
}

$pdo->prepare("
    INSERT INTO withdrawal_requests (worker_id, amount, method, account_details, status)
    VALUES (?, ?, ?, ?, 'pending')
")->execute([$workerId, $amount, $method, $accountDetails]);

$admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
foreach ($admins as $admin) {
    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'New withdrawal request', ?)")
        ->execute([$admin["id"], "A worker requested a withdrawal of Rs " . number_format($amount, 2) . "."]);
}

echo json_encode(["success" => true, "message" => "Withdrawal requested. An admin will process it shortly."]);
