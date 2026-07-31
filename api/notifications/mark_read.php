<?php
/**
 * POST /api/notifications/mark_read.php
 * Requires login. Marks all of the current user's notifications as read.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_login();
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user["id"]]);

echo json_encode(["success" => true]);
