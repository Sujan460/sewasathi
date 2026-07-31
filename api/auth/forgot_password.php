<?php
/**
 * POST /api/auth/forgot_password.php
 * Body (JSON): { email }
 * Public. Always returns a generic success message regardless of whether
 * the email exists — this prevents someone from using this endpoint to
 * discover which emails are registered (user enumeration).
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Mailer.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data["email"] ?? "");

$generic = ["success" => true, "message" => "If an account exists for that email, a reset code has been sent."];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode($generic); // deliberately don't reveal whether the format issue matters
    exit;
}

$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND status = 'active'");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $otp = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);
    $expiresAt = date("Y-m-d H:i:s", strtotime("+10 minutes"));
    $pdo->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, 'password_reset', ?)")
        ->execute([$user["id"], $otp, $expiresAt]);

    $mailer = new Mailer();
    $error = null;
    $sent = $mailer->send($email, $user["name"], "Reset your SewaSathi password", Mailer::otpTemplate($user["name"], $otp), $error);
    if (!$sent) error_log("Password reset email failed for user {$user['id']}: {$error}");
}

// Same response whether or not the account exists.
echo json_encode($generic);
