<?php
/**
 * GET /api/booking/report.php?booking_id=X
 * Requires login. Visible to: the customer who booked it, the worker who
 * filed it, or any admin. Anyone else gets a 403.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_login();
$bookingId = (int)($_GET["booking_id"] ?? 0);

if (!$bookingId) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "booking_id is required."]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT b.id, b.customer_id, b.status, w.user_id AS worker_user_id,
           c.name AS category_name, cu.name AS customer_name, wu.name AS worker_name
    FROM bookings b
    JOIN workers w ON w.id = b.worker_id
    JOIN service_categories c ON c.id = b.category_id
    JOIN users cu ON cu.id = b.customer_id
    JOIN users wu ON wu.id = w.user_id
    WHERE b.id = ?
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Booking not found."]);
    exit;
}

$isOwner = $user["id"] === (int)$booking["customer_id"] || $user["id"] === (int)$booking["worker_user_id"];
if (!$isOwner && $user["role"] !== "admin") {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "You don't have permission to view this."]);
    exit;
}

$stmt = $pdo->prepare("SELECT work_done, changes_made, labour_cost, material_cost, total_charge, created_at FROM job_reports WHERE booking_id = ?");
$stmt->execute([$bookingId]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "No completion report has been filed for this booking yet."]);
    exit;
}

echo json_encode([
    "success" => true,
    "booking" => [
        "category_name" => $booking["category_name"],
        "customer_name" => $booking["customer_name"],
        "worker_name"   => $booking["worker_name"],
    ],
    "report" => $report,
]);
