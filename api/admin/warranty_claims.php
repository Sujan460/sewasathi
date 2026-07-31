<?php
/**
 * GET /api/admin/warranty_claims.php — list open claims
 * POST /api/admin/warranty_claims.php — body: { claim_id, action: "resolve"|"reject", admin_note }
 * Admin-only.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $stmt = $pdo->query("
        SELECT wc.id, wc.issue_description, wc.status, wc.created_at,
               b.id AS booking_id, c.name AS category_name,
               cu.name AS customer_name, wu.name AS worker_name
        FROM warranty_claims wc
        JOIN bookings b ON b.id = wc.booking_id
        JOIN service_categories c ON c.id = b.category_id
        JOIN users cu ON cu.id = wc.customer_id
        JOIN workers w ON w.id = wc.worker_id
        JOIN users wu ON wu.id = w.user_id
        WHERE wc.status = 'open'
        ORDER BY wc.created_at ASC
    ");
    echo json_encode(["success" => true, "claims" => $stmt->fetchAll()]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$claimId = (int)($data["claim_id"] ?? 0);
$action = $data["action"] ?? "";
$note = trim($data["admin_note"] ?? "");

if (!$claimId || !in_array($action, ["resolve", "reject"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "claim_id and a valid action are required."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, customer_id FROM warranty_claims WHERE id = ? AND status = 'open'");
$stmt->execute([$claimId]);
$claim = $stmt->fetch();
if (!$claim) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Claim not found or already handled."]);
    exit;
}

$newStatus = $action === "resolve" ? "resolved" : "rejected";
$pdo->prepare("UPDATE warranty_claims SET status=?, admin_note=?, resolved_at=NOW() WHERE id=?")
    ->execute([$newStatus, $note, $claimId]);

$pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Warranty claim update', ?)")
    ->execute([$claim["customer_id"], "Your warranty claim was marked {$newStatus}." . ($note ? " Note: {$note}" : "")]);

echo json_encode(["success" => true, "message" => "Claim {$newStatus}."]);
