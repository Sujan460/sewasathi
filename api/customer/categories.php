<?php
/**
 * GET /api/customer/categories.php
 * Public. Powers the homepage category grid.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$stmt = $pdo->query("SELECT id, name, icon FROM service_categories WHERE status = 'active' ORDER BY name");
echo json_encode(["success" => true, "categories" => $stmt->fetchAll()]);
