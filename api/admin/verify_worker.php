<?php
/**
 * POST /api/admin/verify_worker.php
 * Body (JSON): { worker_id, action: "approve"|"reject", reason (required if reject) }
 * Admin-only. Matches FR-4.1. Approving is what makes a worker visible
 * to customers in /api/worker/list.php (it filters on verification_status='approved').
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/Mailer.php";

require_role("admin");
$data = json_decode(file_get_contents("php://input"), true);

$workerId = (int)($data["worker_id"] ?? 0);
$action   = $data["action"] ?? "";
$reason   = trim($data["reason"] ?? "");

if (!$workerId || !in_array($action, ["approve", "reject"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "worker_id and a valid action are required."]);
    exit;
}
if ($action === "reject" && !$reason) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "A rejection reason is required."]);
    exit;
}

$stmt = $pdo->prepare("SELECT w.id, u.id AS user_id, u.name, u.email FROM workers w JOIN users u ON u.id = w.user_id WHERE w.id = ?");
$stmt->execute([$workerId]);
$worker = $stmt->fetch();
if (!$worker) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Worker not found."]);
    exit;
}

if ($action === "approve") {
    $pdo->prepare("UPDATE workers SET verification_status = 'approved', rejection_reason = NULL WHERE id = ?")->execute([$workerId]);
    $subject = "You're verified on SewaSathi!";
    $body = "<p>Hi {$worker['name']},</p><p>Your documents have been reviewed and approved. Your profile is now visible to customers.</p>";
} else {
    $pdo->prepare("UPDATE workers SET verification_status = 'rejected', rejection_reason = ? WHERE id = ?")->execute([$reason, $workerId]);
    $subject = "Update on your SewaSathi application";
    $body = "<p>Hi {$worker['name']},</p><p>We couldn't verify your documents: <strong>" . htmlspecialchars($reason) . "</strong>. Please update your documents and resubmit.</p>";
}

$pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)")
    ->execute([$worker["user_id"], $subject, strip_tags($body)]);

$mailer = new Mailer();
$mailer->send($worker["email"], $worker["name"], $subject, $body);

echo json_encode(["success" => true, "message" => "Worker {$action}d."]);
