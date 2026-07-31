<?php
/**
 * POST /api/worker/set_availability.php
 * Body (JSON): { is_available: true|false }
 * Worker-only. Matches FR-3.1.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");
$data = json_decode(file_get_contents("php://input"), true);
$isAvailable = !empty($data["is_available"]) ? 1 : 0;

$stmt = $pdo->prepare("UPDATE workers SET is_available = ? WHERE user_id = ?");
$stmt->execute([$isAvailable, $user["id"]]);

echo json_encode(["success" => true, "message" => $isAvailable ? "You're now marked available." : "You're now marked unavailable."]);
