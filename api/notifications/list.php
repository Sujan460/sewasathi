<?php
/**
 * GET /api/notifications/list.php?unread_only=1
 * Requires login. Returns the current user's notifications, newest first.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_login();
$unreadOnly = !empty($_GET["unread_only"]);

$sql = "SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = ?";
if ($unreadOnly) $sql .= " AND is_read = 0";
$sql .= " ORDER BY created_at DESC LIMIT 30";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user["id"]]);

echo json_encode(["success" => true, "notifications" => $stmt->fetchAll()]);
