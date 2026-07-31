<?php
/**
 * GET /api/admin/contact_messages.php — list new messages
 * POST /api/admin/contact_messages.php — body: { message_id } marks resolved
 * Admin-only.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $stmt = $pdo->query("SELECT id, name, email, subject, message, status, created_at FROM contact_messages ORDER BY status = 'new' DESC, created_at DESC LIMIT 50");
    echo json_encode(["success" => true, "messages" => $stmt->fetchAll()]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$id = (int)($data["message_id"] ?? 0);
if (!$id) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "message_id is required."]);
    exit;
}

$pdo->prepare("UPDATE contact_messages SET status = 'resolved' WHERE id = ?")->execute([$id]);
echo json_encode(["success" => true, "message" => "Marked resolved."]);
