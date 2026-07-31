<?php
/**
 * GET /api/worker/earnings.php
 * Worker-only. Matches FR-3.4.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");

$stmt = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt->execute([$user["id"]]);
$workerId = $stmt->fetchColumn();

if (!$workerId) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Worker profile not found."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(p.worker_payout), 0) AS total_earned,
        COALESCE(SUM(p.amount), 0) AS total_gross,
        COALESCE(SUM(p.platform_commission), 0) AS total_commission_paid,
        COUNT(DISTINCT p.id) AS paid_jobs
    FROM payments p
    JOIN bookings b ON b.id = p.booking_id
    WHERE b.worker_id = ? AND p.status = 'complete'
");
$stmt->execute([$workerId]);
$totals = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE worker_id = ? AND status = 'completed'");
$stmt->execute([$workerId]);
$totals["completed_jobs"] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT rating_avg, rating_count FROM workers WHERE id = ?");
$stmt->execute([$workerId]);
$totals = array_merge($totals, $stmt->fetch());

echo json_encode(["success" => true, "earnings" => $totals]);
