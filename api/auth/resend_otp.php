<?php
/**
 * POST /api/auth/resend_otp.php
 * Body (JSON): { "user_id": 12 }
 *
 * Invalidates old codes and sends a fresh one. Basic 60-second cooldown
 * to stop someone spamming the mail server.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Mailer.php";

$data = json_decode(file_get_contents("php://input"), true);
$userId = $data["user_id"] ?? null;

if (!$userId) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "User ID is required."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, email, status FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Account not found."]);
    exit;
}

if ($user["status"] === "active") {
    echo json_encode(["success" => true, "message" => "This account is already verified."]);
    exit;
}

// Cooldown: block resend if the last OTP was sent < 60 seconds ago
$stmt = $pdo->prepare("SELECT created_at FROM otp_verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$last = $stmt->fetch();

if ($last && (time() - strtotime($last["created_at"])) < 60) {
    http_response_code(429);
    echo json_encode(["success" => false, "message" => "Please wait before requesting another code."]);
    exit;
}

$otp = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);
$expiresAt = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$stmt = $pdo->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, 'registration', ?)");
$stmt->execute([$userId, $otp, $expiresAt]);

$mailer = new Mailer();
$error = null;
$sent = $mailer->send($user["email"], $user["name"], "Your new SewaSathi verification code", Mailer::otpTemplate($user["name"], $otp), $error);

if (!$sent) {
    error_log("SewaSathi OTP resend failed for user {$userId}: {$error}");
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Could not send the code. Please try again."]);
    exit;
}

echo json_encode(["success" => true, "message" => "A new code has been sent to your email."]);
