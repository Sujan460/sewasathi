<?php
/**
 * POST /api/membership/activate_free.php
 * Body (JSON): { plan_id }
 * Customer-only. For plans with price = 0 — no eSewa flow needed.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);
$planId = (int)($data["plan_id"] ?? 0);

$stmt = $pdo->prepare("SELECT id, name, price, duration_days FROM membership_plans WHERE id = ? AND status = 'active'");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Plan not found."]);
    exit;
}
if ((float)$plan["price"] > 0) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "This plan requires payment. Use /api/membership/subscribe.php instead."]);
    exit;
}

$pdo->prepare("UPDATE user_memberships SET status = 'expired' WHERE user_id = ? AND status = 'active'")->execute([$user["id"]]);

$expiresAt = date("Y-m-d H:i:s", strtotime("+{$plan['duration_days']} days"));
$pdo->prepare("INSERT INTO user_memberships (user_id, plan_id, status, expires_at) VALUES (?, ?, 'active', ?)")
    ->execute([$user["id"], $planId, $expiresAt]);

echo json_encode(["success" => true, "message" => "You're now on the {$plan['name']} plan."]);
