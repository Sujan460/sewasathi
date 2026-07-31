<?php
/**
 * POST /api/admin/manage_user.php
 * Body (JSON): { user_id, action: "suspend"|"reactivate" }
 * Admin-only. Matches FR-4.4.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$admin = require_role("admin");
$data = json_decode(file_get_contents("php://input"), true);

$userId = (int)($data["user_id"] ?? 0);
$action = $data["action"] ?? "";

if (!$userId || !in_array($action, ["suspend", "reactivate"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "user_id and a valid action are required."]);
    exit;
}
if ($userId === $admin["id"]) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "You can't suspend your own account."]);
    exit;
}

$newStatus = $action === "suspend" ? "suspended" : "active";
$pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $userId]);

echo json_encode(["success" => true, "message" => "Account {$newStatus}."]);
