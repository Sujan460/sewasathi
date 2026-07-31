<?php
/**
 * GET /api/subscription/status.php
 * Worker-only. Returns their current active subscription, or Free implicitly.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/ExpiryNotifier.php";

$user = require_role("worker");

$stmt = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt->execute([$user["id"]]);
$workerId = $stmt->fetchColumn();

notify_subscription_if_expiring($pdo, (int)$workerId, (int)$user["id"]);

$stmt = $pdo->prepare("
    SELECT ws.expires_at, wsp.id AS plan_id, wsp.name, wsp.commission_override_percent, wsp.perks
    FROM worker_subscriptions ws
    JOIN worker_subscription_plans wsp ON wsp.id = ws.plan_id
    WHERE ws.worker_id = ? AND ws.status = 'active' AND ws.expires_at > NOW()
    ORDER BY wsp.price DESC LIMIT 1
");
$stmt->execute([$workerId]);
$sub = $stmt->fetch();

if (!$sub) {
    echo json_encode(["success" => true, "subscription" => ["name" => "Free", "commission_override_percent" => null, "expires_at" => null]]);
    exit;
}

echo json_encode(["success" => true, "subscription" => $sub]);
