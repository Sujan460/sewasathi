<?php
/**
 * GET /api/admin/withdrawals.php
 * Admin-only. Lists pending + approved (not yet paid) withdrawal requests.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

$stmt = $pdo->query("
    SELECT wr.id, wr.amount, wr.method, wr.account_details, wr.status, wr.requested_at,
           u.name AS worker_name, u.email AS worker_email
    FROM withdrawal_requests wr
    JOIN workers w ON w.id = wr.worker_id
    JOIN users u ON u.id = w.user_id
    WHERE wr.status IN ('pending', 'approved')
    ORDER BY wr.requested_at ASC
");

echo json_encode(["success" => true, "withdrawals" => $stmt->fetchAll()]);
