<?php
/**
 * POST /api/payment/initiate.php
 * Body (JSON): { booking_id }
 * Customer-only. Only payable once the job is 'completed' (matches FR-2.6:
 * "pay for a completed booking").
 *
 * Returns the signed field set + form action URL. The frontend builds a
 * real <form> from these fields and submits it — eSewa requires a genuine
 * browser POST, not an AJAX call, because it redirects the browser to its
 * own login page next.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/Esewa.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);
$bookingId = (int)($data["booking_id"] ?? 0);

$stmt = $pdo->prepare("SELECT id, amount, status FROM bookings WHERE id = ? AND customer_id = ?");
$stmt->execute([$bookingId, $user["id"]]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}
if ($booking["status"] !== "completed") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "You can only pay for a booking once the job is marked completed."]);
    exit;
}

// Already paid?
$stmt = $pdo->prepare("SELECT status FROM payments WHERE booking_id = ? AND status = 'complete'");
$stmt->execute([$bookingId]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This booking has already been paid."]);
    exit;
}

// transaction_uuid must be unique per attempt — eSewa rejects reused UUIDs,
// and reusing one would also make replay-detection meaningless.
$transactionUuid = date("YmdHis") . "-" . bin2hex(random_bytes(4));

$stmt = $pdo->prepare("
    INSERT INTO payments (booking_id, transaction_uuid, amount, method, status)
    VALUES (?, ?, ?, 'esewa', 'pending')
");
$stmt->execute([$bookingId, $transactionUuid, $booking["amount"]]);

$esewa = new Esewa();
$fields = $esewa->buildPaymentFields($transactionUuid, (float)$booking["amount"]);

echo json_encode([
    "success"   => true,
    "form_url"  => $esewa->formUrl(),
    "fields"    => $fields,
]);
