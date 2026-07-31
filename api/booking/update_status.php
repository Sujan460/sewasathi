<?php
/**
 * POST /api/booking/update_status.php
 * Body (JSON): { booking_id, status: "on_the_way"|"in_progress" }
 * Worker-only. Matches FR-3.3. Enforces the sequence — can't skip states.
 *
 * NOTE: "completed" is deliberately NOT reachable through this endpoint
 * anymore — marking a job done now requires filling out a completion
 * report (what was done, labour/material cost breakdown). See
 * api/booking/complete.php, which handles that transition instead.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");
$data = json_decode(file_get_contents("php://input"), true);

$bookingId = (int)($data["booking_id"] ?? 0);
$newStatus = $data["status"] ?? "";

$allowedNext = [
    "accepted"    => "on_the_way",
    "on_the_way"  => "in_progress",
];

$stmt = $pdo->prepare("
    SELECT b.id, b.status, b.customer_id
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

$expectedNext = $allowedNext[$booking["status"]] ?? null;
if ($newStatus !== $expectedNext) {
    if ($newStatus === "completed") {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "To mark a job completed, submit the completion report instead (see api/booking/complete.php)."]);
        exit;
    }
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "Cannot move from '{$booking['status']}' to '{$newStatus}'."]);
    exit;
}

$pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?")->execute([$newStatus, $bookingId]);

$labels = ["on_the_way" => "is on the way", "in_progress" => "has started the job"];
$pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Booking update', ?)")
    ->execute([$booking["customer_id"], "Your professional {$labels[$newStatus]}."]);

echo json_encode(["success" => true, "message" => "Status updated to {$newStatus}."]);
