<?php
/**
 * POST /api/booking/complete.php
 * Body (JSON): { booking_id, work_done, changes_made, labour_cost, material_cost, total_charge }
 * Worker-only. Only allowed from 'in_progress'.
 *
 * This replaces the old direct "mark completed" transition — completing a
 * job now requires the worker to file a report of what was done and the
 * cost breakdown. That report becomes visible to the customer and admin
 * (see api/booking/report.php).
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");
$data = json_decode(file_get_contents("php://input"), true);

$bookingId    = (int)($data["booking_id"] ?? 0);
$workDone     = trim($data["work_done"] ?? "");
$changesMade  = trim($data["changes_made"] ?? "");
$labourCost   = (float)($data["labour_cost"] ?? 0);
$materialCost = (float)($data["material_cost"] ?? 0);
$totalCharge  = (float)($data["total_charge"] ?? 0);

if (!$bookingId || !$workDone) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please describe the work you did."]);
    exit;
}
if ($labourCost < 0 || $materialCost < 0 || $totalCharge < 0) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Costs can't be negative."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT b.id, b.status, b.customer_id, w.id AS worker_id
    FROM bookings b JOIN workers w ON w.id = b.worker_id
    WHERE b.id = ? AND w.user_id = ?
");
$stmt->execute([$bookingId, $user["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}
if ($booking["status"] !== "in_progress") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "You can only complete a job that's currently in progress."]);
    exit;
}

$pdo->beginTransaction();
try {
    // 15-day warranty window starts the moment the job is marked done
    $pdo->prepare("UPDATE bookings SET status = 'completed', warranty_expires_at = DATE_ADD(CURDATE(), INTERVAL 15 DAY) WHERE id = ?")
        ->execute([$bookingId]);

    $pdo->prepare("
        INSERT INTO job_reports (booking_id, worker_id, work_done, changes_made, labour_cost, material_cost, total_charge)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ")->execute([$bookingId, $booking["worker_id"], $workDone, $changesMade, $labourCost, $materialCost, $totalCharge]);

    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Job completed', 'Your professional has completed the job. View the completion report in your bookings.')")
        ->execute([$booking["customer_id"]]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Failed to complete booking {$bookingId} with report: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not save the completion report. Please try again."]);
    exit;
}

echo json_encode(["success" => true, "message" => "Job marked completed."]);
