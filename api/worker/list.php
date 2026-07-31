<?php
/**
 * GET /api/worker/list.php?category_id=1&search=leak&sort=rating
 *
 * Public endpoint (no login required) — matches FR-2.1/2.2.
 * Only returns workers who are admin-approved AND currently available.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$categoryId = isset($_GET["category_id"]) ? (int)$_GET["category_id"] : null;
$search     = trim($_GET["search"] ?? "");
$sort       = $_GET["sort"] ?? "rating"; // rating | price_low | price_high | experience

$sql = "
    SELECT w.id, w.profession, w.experience_years, w.hourly_rate, w.bio, w.service_area,
           w.profile_photo, w.rating_avg, w.rating_count,
           u.name, u.id AS user_id
    FROM workers w
    JOIN users u ON u.id = w.user_id
    WHERE w.verification_status = 'approved' AND w.is_available = 1
";
$params = [];

if ($categoryId) {
    $sql .= " AND w.id IN (SELECT worker_id FROM worker_services WHERE category_id = ?)";
    $params[] = $categoryId;
}

if ($search !== "") {
    $sql .= " AND (u.name LIKE ? OR w.profession LIKE ? OR w.bio LIKE ?)";
    $like = "%{$search}%";
    array_push($params, $like, $like, $like);
}

$sql .= match ($sort) {
    "price_low"  => " ORDER BY w.hourly_rate ASC",
    "price_high" => " ORDER BY w.hourly_rate DESC",
    "experience" => " ORDER BY w.experience_years DESC",
    default      => " ORDER BY w.rating_avg DESC, w.rating_count DESC",
};

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$workers = $stmt->fetchAll();

echo json_encode(["success" => true, "workers" => $workers]);
