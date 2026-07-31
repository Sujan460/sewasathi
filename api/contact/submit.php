<?php
/**
 * POST /api/contact/submit.php
 * Body (JSON): { name, email, subject, message }
 * Public — no login required.
 *
 * "subject" is a free-text column, but the frontend offers a category
 * dropdown (Complaint / Bug Report / Suggestion / General Inquiry) whose
 * value is sent as-is — categorization without needing a separate enum column.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";

$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data["name"] ?? "");
$email = trim($data["email"] ?? "");
$subject = trim($data["subject"] ?? "");
$message = trim($data["message"] ?? "");

if (!$name || !$email || !$subject || !$message) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Name, email, subject, and message are required."]);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
    exit;
}

$pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)")
    ->execute([$name, $email, $subject, $message]);

echo json_encode(["success" => true, "message" => "Thanks — we'll get back to you soon."]);
