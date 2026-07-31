<?php
/**
 * POST /api/warranty/submit_claim.php
 * Body (JSON): { booking_id, issue_description }
 * Customer-only. Only allowed while warranty_expires_at hasn't passed.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);

$bookingId = (int)($data["booking_id"] ?? 0);
$issue = trim($data["issue_description"] ?? "");

if (!$bookingId || !$issue) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please describe the issue."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, worker_id, status, warranty_expires_at
    FROM bookings WHERE id = ? AND customer_id = ?
");
$stmt->execute([$bookingId, $user["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}
if ($booking["status"] !== "completed" || !$booking["warranty_expires_at"]) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This booking isn't eligible for a warranty claim."]);
    exit;
}
if (strtotime($booking["warranty_expires_at"]) < strtotime(date("Y-m-d"))) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "The 15-day warranty window for this booking has ended."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM warranty_claims WHERE booking_id = ? AND status = 'open'");
$stmt->execute([$bookingId]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "You already have an open claim for this booking."]);
    exit;
}

$pdo->prepare("
    INSERT INTO warranty_claims (booking_id, customer_id, worker_id, issue_description)
    VALUES (?, ?, ?, ?)
")->execute([$bookingId, $user["id"], $booking["worker_id"], $issue]);

$admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
foreach ($admins as $admin) {
    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'New warranty claim', ?)")
        ->execute([$admin["id"], "A warranty claim was filed for booking #{$bookingId}."]);
}

echo json_encode(["success" => true, "message" => "Claim submitted. Our team will follow up shortly."]);
