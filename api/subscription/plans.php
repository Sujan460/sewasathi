<?php
/**
 * GET /api/subscription/plans.php
 * Public. Powers the worker subscription page.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$stmt = $pdo->query("SELECT id, name, price, duration_days, commission_override_percent, perks FROM worker_subscription_plans WHERE status = 'active' ORDER BY price ASC");
echo json_encode(["success" => true, "plans" => $stmt->fetchAll()]);
