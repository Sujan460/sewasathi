<?php
/**
 * POST /api/auth/reset_password.php
 * Body (JSON): { email, otp, new_password }
 * Public. Verifies the password_reset OTP, then updates the password.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data["email"] ?? "");
$otp = trim($data["otp"] ?? "");
$newPassword = $data["new_password"] ?? "";

if (!$email || !$otp || !$newPassword) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Email, code, and new password are required."]);
    exit;
}
if (strlen($newPassword) < 6) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Password must be at least 6 characters."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Generic message even here — don't confirm/deny account existence via error text
$genericFail = ["success" => false, "message" => "Invalid or expired code."];

if (!$user) {
    http_response_code(400);
    echo json_encode($genericFail);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, expires_at, verified FROM otp_verifications
    WHERE user_id = ? AND otp_code = ? AND purpose = 'password_reset'
    ORDER BY id DESC LIMIT 1
");
$stmt->execute([$user["id"], $otp]);
$record = $stmt->fetch();

if (!$record || $record["verified"] || strtotime($record["expires_at"]) < time()) {
    http_response_code(400);
    echo json_encode($genericFail);
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE otp_verifications SET verified = 1 WHERE id = ?")->execute([$record["id"]]);
    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
        ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $user["id"]]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Something went wrong. Please try again."]);
    exit;
}

echo json_encode(["success" => true, "message" => "Password updated. You can now log in."]);
