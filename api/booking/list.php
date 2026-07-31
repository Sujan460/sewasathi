<?php
/**
 * GET /api/booking/list.php
 * Requires login. Returns the current user's bookings — as customer or
 * as worker, depending on their role. Matches FR-2.5 / FR-3.2.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_login();

if ($user["role"] === "customer") {
    $stmt = $pdo->prepare("
        SELECT b.*, c.name AS category_name, c.icon, wu.name AS worker_name,
               p.status AS payment_status
        FROM bookings b
        JOIN service_categories c ON c.id = b.category_id
        JOIN workers w ON w.id = b.worker_id
        JOIN users wu ON wu.id = w.user_id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE b.customer_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user["id"]]);

} elseif ($user["role"] === "worker") {
    $stmt = $pdo->prepare("
        SELECT b.*, c.name AS category_name, c.icon, cu.name AS customer_name, cu.phone AS customer_phone
        FROM bookings b
        JOIN service_categories c ON c.id = b.category_id
        JOIN workers w ON w.id = b.worker_id
        JOIN users cu ON cu.id = b.customer_id
        WHERE w.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user["id"]]);

} else {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admins should use /api/admin/bookings.php"]);
    exit;
}

echo json_encode(["success" => true, "bookings" => $stmt->fetchAll()]);
