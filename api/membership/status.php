<?php
/**
 * GET /api/membership/status.php
 * Customer-only. Returns their current active membership, or the Free plan
 * implicitly if they have none.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/ExpiryNotifier.php";

$user = require_role("customer");
notify_membership_if_expiring($pdo, $user["id"]);

$stmt = $pdo->prepare("
    SELECT um.expires_at, mp.id AS plan_id, mp.name, mp.discount_percent, mp.perks
    FROM user_memberships um
    JOIN membership_plans mp ON mp.id = um.plan_id
    WHERE um.user_id = ? AND um.status = 'active' AND um.expires_at > NOW()
    ORDER BY mp.discount_percent DESC LIMIT 1
");
$stmt->execute([$user["id"]]);
$membership = $stmt->fetch();

if (!$membership) {
    echo json_encode(["success" => true, "membership" => ["name" => "Free", "discount_percent" => 0, "expires_at" => null]]);
    exit;
}

echo json_encode(["success" => true, "membership" => $membership]);
