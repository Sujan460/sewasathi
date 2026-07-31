<?php
/**
 * GET /api/admin/dashboard.php
 * Admin-only. Matches FR-4.5.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

$summary = [
    "total_customers"   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
    "total_workers"     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='worker'")->fetchColumn(),
    "pending_workers"   => (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE verification_status='pending'")->fetchColumn(),
    "total_bookings"    => (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
    "today_bookings"    => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    "completed_bookings"=> (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='completed'")->fetchColumn(),
    "active_services"   => (int)$pdo->query("
        SELECT COUNT(DISTINCT ws.category_id) FROM worker_services ws
        JOIN workers w ON w.id = ws.worker_id
        WHERE w.verification_status = 'approved' AND w.is_available = 1
    ")->fetchColumn(),
    "total_revenue"       => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='complete'")->fetchColumn(),
    "platform_commission" => (float)$pdo->query("SELECT COALESCE(SUM(platform_commission),0) FROM payments WHERE status='complete'")->fetchColumn(),
    "membership_revenue"  => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='complete'")->fetchColumn(),
    "subscription_revenue"=> (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM worker_subscription_payments WHERE status='complete'")->fetchColumn(),
    "active_members"      => (int)$pdo->query("SELECT COUNT(*) FROM user_memberships WHERE status='active' AND expires_at > NOW()")->fetchColumn(),
    "pending_withdrawals" => (int)$pdo->query("SELECT COUNT(*) FROM withdrawal_requests WHERE status='pending'")->fetchColumn(),
    "pending_manual_payments" => (int)$pdo->query("
        SELECT
            (SELECT COUNT(*) FROM payments WHERE method='esewa_manual' AND status='pending') +
            (SELECT COUNT(*) FROM membership_payments WHERE method='esewa_manual' AND status='pending') +
            (SELECT COUNT(*) FROM worker_subscription_payments WHERE method='esewa_manual' AND status='pending')
    ")->fetchColumn(),
    "open_warranty_claims" => (int)$pdo->query("SELECT COUNT(*) FROM warranty_claims WHERE status='open'")->fetchColumn(),
    "new_contact_messages" => (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status='new'")->fetchColumn(),
];

$stmt = $pdo->query("
    SELECT b.id, b.status, b.booking_date, c.name AS category_name, cu.name AS customer_name, wu.name AS worker_name
    FROM bookings b
    JOIN service_categories c ON c.id = b.category_id
    JOIN users cu ON cu.id = b.customer_id
    JOIN workers w ON w.id = b.worker_id
    JOIN users wu ON wu.id = w.user_id
    ORDER BY b.created_at DESC LIMIT 10
");
$summary["recent_bookings"] = $stmt->fetchAll();

echo json_encode(["success" => true, "summary" => $summary]);
