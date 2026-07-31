<?php
/**
 * POST /api/booking/create.php
 * Body (JSON): { worker_id, category_id, description, address, date, time }
 * Requires a logged-in customer. Matches FR-2.4.
 *
 * The booking is created 'pending' — it only becomes real once the worker
 * accepts it (see api/worker/respond_booking.php).
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);

$workerId    = (int)($data["worker_id"] ?? 0);
$categoryId  = (int)($data["category_id"] ?? 0);
$description = trim($data["description"] ?? "");
$address     = trim($data["address"] ?? "");
$date        = $data["date"] ?? "";
$time        = $data["time"] ?? "";

if (!$workerId || !$categoryId || !$address || !$date || !$time) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Worker, category, address, date and time are all required."]);
    exit;
}

if (strtotime("{$date} {$time}") < time()) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please choose a future date and time."]);
    exit;
}

$stmt = $pdo->prepare("SELECT hourly_rate FROM workers WHERE id = ? AND verification_status = 'approved' AND is_available = 1");
$stmt->execute([$workerId]);
$worker = $stmt->fetch();
if (!$worker) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "This professional is not currently available."]);
    exit;
}

// Every booking gets a baseline 2% discount just for booking through the
// platform (the core "cheaper than going direct" pitch) — membership adds
// on top of that, it doesn't replace it.
$BASE_DISCOUNT_PERCENT = 2;
$amount = (float)$worker["hourly_rate"];

$stmt = $pdo->prepare("
    SELECT mp.discount_percent
    FROM user_memberships um
    JOIN membership_plans mp ON mp.id = um.plan_id
    WHERE um.user_id = ? AND um.status = 'active' AND um.expires_at > NOW()
    ORDER BY mp.discount_percent DESC LIMIT 1
");
$stmt->execute([$user["id"]]);
$membership = $stmt->fetch();
$membershipDiscount = $membership ? (int)$membership["discount_percent"] : 0;

$totalDiscountPercent = $BASE_DISCOUNT_PERCENT + $membershipDiscount;
$amount = round($amount * (1 - $totalDiscountPercent / 100), 2);

$stmt = $pdo->prepare("
    INSERT INTO bookings (customer_id, worker_id, category_id, description, address, booking_date, booking_time, amount, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
");
$stmt->execute([$user["id"], $workerId, $categoryId, $description, $address, $date, $time, $amount]);
$bookingId = $pdo->lastInsertId();

// Notify the worker (in-app notification row; email hook could be added the same way as OTP)
$stmt = $pdo->prepare("SELECT user_id FROM workers WHERE id = ?");
$stmt->execute([$workerId]);
$workerUserId = $stmt->fetchColumn();

$pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'New booking request', ?)")
    ->execute([$workerUserId, "You have a new booking request for {$date} at {$time}."]);

echo json_encode(["success" => true, "message" => "Booking request sent.", "booking_id" => $bookingId]);
