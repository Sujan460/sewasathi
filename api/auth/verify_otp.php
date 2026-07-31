<?php
/**
 * POST /api/auth/verify_otp.php
 * Body (JSON): { "user_id": 12, "otp": "482913" }
 *
 * Checks the OTP, marks it verified, and activates the user account.
 * Matches SRS FR-1.2.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$data = json_decode(file_get_contents("php://input"), true);

$userId = $data["user_id"] ?? null;
$otp    = trim($data["otp"] ?? "");

if (!$userId || !$otp) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "User ID and OTP are required."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, expires_at, verified
    FROM otp_verifications
    WHERE user_id = ? AND otp_code = ? AND purpose = 'registration'
    ORDER BY id DESC LIMIT 1
");
$stmt->execute([$userId, $otp]);
$record = $stmt->fetch();

if (!$record) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Incorrect verification code."]);
    exit;
}

if ($record["verified"]) {
    echo json_encode(["success" => true, "message" => "Account already verified. You can log in."]);
    exit;
}

if (strtotime($record["expires_at"]) < time()) {
    http_response_code(410);
    echo json_encode(["success" => false, "message" => "This code has expired. Please request a new one."]);
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE otp_verifications SET verified = 1 WHERE id = ?")->execute([$record["id"]]);
    $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$userId]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Verification failed. Please try again."]);
    exit;
}

echo json_encode(["success" => true, "message" => "Email verified. Your account is now active."]);
