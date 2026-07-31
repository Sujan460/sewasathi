<?php
/**
 * GET /api/admin/pending_workers.php
 * Admin-only. Matches FR-4.1.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

$stmt = $pdo->query("
    SELECT w.id, w.profession, w.experience_years, w.hourly_rate, w.service_area,
           w.citizenship_doc, w.cv_document, w.profile_photo, w.created_at,
           u.name, u.email, u.phone
    FROM workers w JOIN users u ON u.id = w.user_id
    WHERE w.verification_status = 'pending'
    ORDER BY w.created_at ASC
");

echo json_encode(["success" => true, "workers" => $stmt->fetchAll()]);
