<?php
/**
 * GET /api/membership/plans.php
 * Public. Powers the membership page.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$stmt = $pdo->query("SELECT id, name, price, duration_days, discount_percent, perks FROM membership_plans WHERE status = 'active' ORDER BY price ASC");
echo json_encode(["success" => true, "plans" => $stmt->fetchAll()]);
