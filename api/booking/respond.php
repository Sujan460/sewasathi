<?php
/**
 * POST /api/booking/respond.php
 * Body (JSON): { booking_id, action: "accept" | "reject" }
 * Worker-only. Matches FR-3.2.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");
$data = json_decode(file_get_contents("php://input"), true);

$bookingId = (int)($data["booking_id"] ?? 0);
$action    = $data["action"] ?? "";

if (!$bookingId || !in_array($action, ["accept", "reject"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "booking_id and a valid action are required."]);
    exit;
}

// Confirm this booking actually belongs to this worker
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
if ($booking["status"] !== "pending") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This booking has already been responded to."]);
    exit;
}

$newStatus = $action === "accept" ? "accepted" : "rejected";
$pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?")->execute([$newStatus, $bookingId]);

$msg = $action === "accept" ? "Your booking was accepted by the professional." : "Your booking was declined by the professional.";
$pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Booking update', ?)")
    ->execute([$booking["customer_id"], $msg]);

echo json_encode(["success" => true, "message" => "Booking {$newStatus}."]);
