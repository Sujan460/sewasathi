<?php
/**
 * POST /api/admin/process_withdrawal.php
 * Body (JSON): { withdrawal_id, action: "approve"|"reject"|"mark_paid", admin_note }
 * Admin-only.
 *
 * Flow: pending -> approve -> approved -> mark_paid -> paid (once the admin
 * has actually sent the money via eSewa/bank transfer outside this system).
 * pending -> reject is also allowed, which frees the reserved balance back
 * up for the worker (see api/wallet/summary.php's "reserved" calculation).
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");
$data = json_decode(file_get_contents("php://input"), true);

$id = (int)($data["withdrawal_id"] ?? 0);
$action = $data["action"] ?? "";
$note = trim($data["admin_note"] ?? "");

$transitions = ["approve" => ["pending" => "approved"], "reject" => ["pending" => "rejected", "approved" => "rejected"], "mark_paid" => ["approved" => "paid"]];
if (!$id || !isset($transitions[$action])) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "withdrawal_id and a valid action are required."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT wr.id, wr.status, wr.amount, w.user_id
    FROM withdrawal_requests wr JOIN workers w ON w.id = wr.worker_id
    WHERE wr.id = ?
");
$stmt->execute([$id]);
$withdrawal = $stmt->fetch();

if (!$withdrawal) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Withdrawal request not found."]);
    exit;
}

$allowedFrom = $transitions[$action];
if (!isset($allowedFrom[$withdrawal["status"]])) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "Can't {$action} a withdrawal that's currently '{$withdrawal['status']}'."]);
    exit;
}
$newStatus = $allowedFrom[$withdrawal["status"]];

$pdo->prepare("UPDATE withdrawal_requests SET status=?, admin_note=?, processed_at=NOW() WHERE id=?")
    ->execute([$newStatus, $note, $id]);

$messages = [
    "approved" => "Your withdrawal of Rs " . number_format($withdrawal["amount"], 2) . " was approved and will be sent shortly.",
    "rejected" => "Your withdrawal of Rs " . number_format($withdrawal["amount"], 2) . " was rejected." . ($note ? " Reason: {$note}" : ""),
    "paid"     => "Rs " . number_format($withdrawal["amount"], 2) . " has been sent to your account.",
];
$pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Withdrawal update', ?)")
    ->execute([$withdrawal["user_id"], $messages[$newStatus]]);

echo json_encode(["success" => true, "message" => "Withdrawal marked {$newStatus}."]);
