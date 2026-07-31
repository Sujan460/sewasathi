<?php
/**
 * POST /api/booking/cancel.php
 * Body (JSON): { booking_id }
 * Customer-only. Matches FR-2.9 — can only cancel before a worker accepts.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);
$bookingId = (int)($data["booking_id"] ?? 0);

$stmt = $pdo->prepare("SELECT id, status, worker_id FROM bookings WHERE id = ? AND customer_id = ?");
$stmt->execute([$bookingId, $user["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}
if ($booking["status"] !== "pending") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This booking can no longer be cancelled — it has already been accepted."]);
    exit;
}

$pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bookingId]);
echo json_encode(["success" => true, "message" => "Booking cancelled."]);
