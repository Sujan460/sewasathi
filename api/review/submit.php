<?php
/**
 * POST /api/review/submit.php
 * Body (JSON): { booking_id, rating (1-5), comment }
 * Customer-only, and only after the booking is completed. Matches FR-2.7.
 * Also rolls the worker's rating_avg / rating_count forward.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);

$bookingId = (int)($data["booking_id"] ?? 0);
$rating    = (int)($data["rating"] ?? 0);
$comment   = trim($data["comment"] ?? "");

if ($rating < 1 || $rating > 5) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Rating must be between 1 and 5."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, worker_id, status FROM bookings WHERE id = ? AND customer_id = ?");
$stmt->execute([$bookingId, $user["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}
if ($booking["status"] !== "completed") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "You can only review a completed booking."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ?");
$stmt->execute([$bookingId]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "You've already reviewed this booking."]);
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->prepare("INSERT INTO reviews (booking_id, worker_id, customer_id, rating, comment) VALUES (?, ?, ?, ?, ?)")
        ->execute([$bookingId, $booking["worker_id"], $user["id"], $rating, $comment]);

    // Recalculate the worker's running average directly from the reviews table —
    // safer than incrementally updating a running average, and cheap at this scale.
    $stmt = $pdo->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE worker_id = ?");
    $stmt->execute([$booking["worker_id"]]);
    $agg = $stmt->fetch();

    $pdo->prepare("UPDATE workers SET rating_avg = ?, rating_count = ? WHERE id = ?")
        ->execute([round($agg["avg_rating"], 2), $agg["cnt"], $booking["worker_id"]]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not save the review."]);
    exit;
}

echo json_encode(["success" => true, "message" => "Thanks for your review."]);
