<?php
/**
 * POST /api/admin/manage_category.php
 * Body (JSON): { action: "add"|"edit"|"deactivate", id?, name?, icon? }
 * Admin-only. Matches FR-4.2.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    // Admins see inactive categories too (unlike the public listing) so they can reactivate them.
    $stmt = $pdo->query("SELECT id, name, icon, status FROM service_categories ORDER BY name");
    echo json_encode(["success" => true, "categories" => $stmt->fetchAll()]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$action = $data["action"] ?? "";

if ($action === "add") {
    $name = trim($data["name"] ?? "");
    $icon = trim($data["icon"] ?? "🔧");
    if (!$name) {
        http_response_code(422);
        echo json_encode(["success" => false, "message" => "Category name is required."]);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO service_categories (name, icon) VALUES (?, ?)");
    $stmt->execute([$name, $icon]);
    echo json_encode(["success" => true, "message" => "Category added.", "id" => $pdo->lastInsertId()]);

} elseif ($action === "edit") {
    $id = (int)($data["id"] ?? 0);
    $name = trim($data["name"] ?? "");
    $icon = trim($data["icon"] ?? "");
    $pdo->prepare("UPDATE service_categories SET name = ?, icon = ? WHERE id = ?")->execute([$name, $icon, $id]);
    echo json_encode(["success" => true, "message" => "Category updated."]);

} elseif ($action === "deactivate") {
    $id = (int)($data["id"] ?? 0);
    $pdo->prepare("UPDATE service_categories SET status = 'inactive' WHERE id = ?")->execute([$id]);
    echo json_encode(["success" => true, "message" => "Category deactivated."]);

} elseif ($action === "reactivate") {
    $id = (int)($data["id"] ?? 0);
    $pdo->prepare("UPDATE service_categories SET status = 'active' WHERE id = ?")->execute([$id]);
    echo json_encode(["success" => true, "message" => "Category reactivated."]);

} elseif ($action === "delete") {
    $id = (int)($data["id"] ?? 0);

    // A category has ON DELETE CASCADE on bookings.category_id — meaning a
    // careless hard delete would silently wipe real booking history. Refuse
    // that outright rather than relying on the cascade.
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE category_id = ?");
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "This category has existing bookings and can't be deleted — deactivate it instead."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM worker_services WHERE category_id = ?");
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "Professionals currently offer this category — deactivate it instead, or ask them to remove it first."]);
        exit;
    }

    $pdo->prepare("DELETE FROM service_categories WHERE id = ?")->execute([$id]);
    echo json_encode(["success" => true, "message" => "Category deleted."]);

} else {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Unknown action."]);
}
