<?php
/**
 * POST /api/auth/register.php
 * Body (JSON): { "name": "...", "email": "...", "phone": "...", "password": "..." }
 *
 * Creates a 'pending' user and emails a 6-digit OTP (valid 10 minutes).
 * Matches SRS FR-1.1 / FR-1.2.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Mailer.php";

$data = json_decode(file_get_contents("php://input"), true);

$name     = trim($data["name"] ?? "");
$email    = trim($data["email"] ?? "");
$phone    = trim($data["phone"] ?? "");
$password = $data["password"] ?? "";

if (!$name || !$email || !$password) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Name, email, and password are required."]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Password must be at least 6 characters."]);
    exit;
}

// Reject if an ACTIVE account already uses this email
$stmt = $pdo->prepare("SELECT id, status FROM users WHERE email = ?");
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing && $existing["status"] === "active") {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "An account with this email already exists."]);
    exit;
}

$passwordHash = password_hash($password, PASSWORD_BCRYPT);

if ($existing) {
    // Re-registering while still pending -> update details, resend OTP
    $userId = $existing["id"];
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password_hash = ? WHERE id = ?");
    $stmt->execute([$name, $phone, $passwordHash, $userId]);
} else {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'customer', 'pending')");
    $stmt->execute([$name, $email, $phone, $passwordHash]);
    $userId = $pdo->lastInsertId();
}

// Generate OTP
$otp = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);
$expiresAt = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$stmt = $pdo->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) VALUES (?, ?, 'registration', ?)");
$stmt->execute([$userId, $otp, $expiresAt]);

$mailer = new Mailer();
$error = null;
$sent = $mailer->send(
    $email,
    $name,
    "Your SewaSathi verification code",
    Mailer::otpTemplate($name, $otp),
    $error
);

if (!$sent) {
    error_log("SewaSathi OTP email failed for user {$userId}: {$error}");
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Could not send verification email. Please try again."]);
    exit;
}

echo json_encode([
    "success" => true,
    "message" => "Account created. Please check your email for the verification code.",
    "user_id" => $userId
]);
