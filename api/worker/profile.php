<?php
/**
 * GET /api/worker/profile.php?id=5
 * Public. Returns full profile + categories offered + recent reviews.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$workerId = (int)($_GET["id"] ?? 0);
if (!$workerId) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Worker id is required."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT w.id, w.profession, w.experience_years, w.hourly_rate, w.bio, w.service_area,
           w.profile_photo, w.verification_status, w.is_available, w.rating_avg, w.rating_count,
           w.created_at, u.name
    FROM workers w JOIN users u ON u.id = w.user_id
    WHERE w.id = ? AND w.verification_status = 'approved'
");
$stmt->execute([$workerId]);
$worker = $stmt->fetch();

if (!$worker) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Worker not found."]);
    exit;
}
// Note: citizenship_doc and cv_document are deliberately NOT selected above —
// those are private verification documents for admin eyes only (see
// api/admin/pending_workers.php), never returned by this public endpoint.

$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.icon FROM worker_services ws
    JOIN service_categories c ON c.id = ws.category_id
    WHERE ws.worker_id = ?
");
$stmt->execute([$workerId]);
$worker["categories"] = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT r.rating, r.comment, r.created_at, u.name AS customer_name
    FROM reviews r JOIN users u ON u.id = r.customer_id
    WHERE r.worker_id = ? ORDER BY r.created_at DESC LIMIT 20
");
$stmt->execute([$workerId]);
$worker["reviews"] = $stmt->fetchAll();

echo json_encode(["success" => true, "worker" => $worker]);
