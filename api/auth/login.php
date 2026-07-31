<?php
/**
 * POST /api/auth/login.php
 * Body (JSON): { "email": "...", "password": "..." }
 *
 * Matches SRS FR-1.5. Blocks login until the account is 'active'
 * (i.e. the OTP step from register.php/verify_otp.php is done).
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$data = json_decode(file_get_contents("php://input"), true);
$email    = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

if (!$email || !$password) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Email and password are required."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, email, role, status, password_hash FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Deliberately generic message for both "no such user" and "wrong password" —
// don't tell an attacker which one they got wrong.
if (!$user || !password_verify($password, $user["password_hash"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Incorrect email or password."]);
    exit;
}

if ($user["status"] === "pending") {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Please verify your email before logging in.", "needs_verification" => true, "user_id" => $user["id"]]);
    exit;
}

if ($user["status"] === "suspended") {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "This account has been suspended. Contact support."]);
    exit;
}

// If this is a worker, surface their verification status too — a worker can
// log in while 'pending' admin approval, but the frontend should show a
// "your account is under review" state instead of the full dashboard.
$workerStatus = null;
if ($user["role"] === "worker") {
    $stmt = $pdo->prepare("SELECT verification_status FROM workers WHERE user_id = ?");
    $stmt->execute([$user["id"]]);
    $w = $stmt->fetch();
    $workerStatus = $w["verification_status"] ?? null;
}

session_regenerate_id(true);
$_SESSION["user"] = [
    "id"    => $user["id"],
    "name"  => $user["name"],
    "email" => $user["email"],
    "role"  => $user["role"],
];

echo json_encode([
    "success" => true,
    "message" => "Welcome back, {$user['name']}.",
    "user" => [
        "id" => $user["id"], "name" => $user["name"], "email" => $user["email"],
        "role" => $user["role"], "worker_verification_status" => $workerStatus
    ]
]);
