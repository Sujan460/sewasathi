<?php
/**
 * POST /api/payment/submit_manual.php
 * multipart/form-data: booking_id, proof_reference, proof_image (optional)
 * Customer-only. Only for a 'completed' booking. Creates/updates a
 * 'pending' payment row with the customer's proof, then an admin reviews
 * it in api/admin/verify_payment.php.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("customer");

$bookingId = (int)($_POST["booking_id"] ?? 0);
$proofReference = trim($_POST["proof_reference"] ?? "");

if (!$bookingId || !$proofReference) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Booking and a payment reference number are required."]);
    exit;
}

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

$stmt = $pdo->prepare("SELECT id, status FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$bookingId]);
$existing = $stmt->fetch();
if ($existing && $existing["status"] === "complete") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "This booking has already been paid."]);
    exit;
}

// Optional screenshot upload — same validation pattern as worker documents
$proofImage = null;
if (!empty($_FILES["proof_image"]) && $_FILES["proof_image"]["error"] === UPLOAD_ERR_OK) {
    $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
    $ext = strtolower(pathinfo($_FILES["proof_image"]["name"], PATHINFO_EXTENSION));
    if (array_key_exists($ext, $allowed) && $_FILES["proof_image"]["size"] <= 5 * 1024 * 1024) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES["proof_image"]["tmp_name"]);
        finfo_close($finfo);
        if ($mime === $allowed[$ext]) {
            $filename = bin2hex(random_bytes(16)) . "." . $ext;
            $destDir = __DIR__ . "/../../uploads/payment_proofs/";
            if (!is_dir($destDir)) mkdir($destDir, 0755, true);
            if (move_uploaded_file($_FILES["proof_image"]["tmp_name"], $destDir . $filename)) {
                $proofImage = "uploads/payment_proofs/{$filename}";
            }
        }
    }
}

$transactionUuid = "MANUAL-" . date("YmdHis") . "-" . bin2hex(random_bytes(4));

if ($existing) {
    $stmt = $pdo->prepare("
        UPDATE payments SET method='esewa_manual', status='pending', proof_reference=?, proof_image=?, rejection_reason=NULL
        WHERE id = ?
    ");
    $stmt->execute([$proofReference, $proofImage, $existing["id"]]);
} else {
    $stmt = $pdo->prepare("
        INSERT INTO payments (booking_id, transaction_uuid, amount, method, status, proof_reference, proof_image)
        VALUES (?, ?, ?, 'esewa_manual', 'pending', ?, ?)
    ");
    $stmt->execute([$bookingId, $transactionUuid, $booking["amount"], $proofReference, $proofImage]);
}

// Notify all admins that a payment needs verification
$admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
foreach ($admins as $admin) {
    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Payment awaiting verification', ?)")
        ->execute([$admin["id"], "Booking #{$bookingId} payment reference '{$proofReference}' needs verification."]);
}

echo json_encode(["success" => true, "message" => "Payment submitted. We'll confirm it shortly — usually within a few hours."]);
