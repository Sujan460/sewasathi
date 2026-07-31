<?php
/**
 * GET /api/admin/pending_payments.php
 * Admin-only. One combined queue so the admin doesn't have to check three
 * different places for "what needs verifying right now".
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

require_role("admin");

$bookings = $pdo->query("
    SELECT p.id, p.amount, p.proof_reference, p.proof_image, p.created_at,
           b.id AS booking_id, cu.name AS customer_name, wu.name AS worker_name, c.name AS category_name
    FROM payments p
    JOIN bookings b ON b.id = p.booking_id
    JOIN users cu ON cu.id = b.customer_id
    JOIN workers w ON w.id = b.worker_id
    JOIN users wu ON wu.id = w.user_id
    JOIN service_categories c ON c.id = b.category_id
    WHERE p.status = 'pending' AND p.method = 'esewa_manual' AND p.proof_reference IS NOT NULL
    ORDER BY p.created_at ASC
")->fetchAll();

$memberships = $pdo->query("
    SELECT mp.id, mp.amount, mp.proof_reference, mp.proof_image, mp.created_at,
           u.name AS customer_name, plan.name AS plan_name
    FROM membership_payments mp
    JOIN users u ON u.id = mp.user_id
    JOIN membership_plans plan ON plan.id = mp.plan_id
    WHERE mp.status = 'pending' AND mp.method = 'esewa_manual'
    ORDER BY mp.created_at ASC
")->fetchAll();

$subscriptions = $pdo->query("
    SELECT sp.id, sp.amount, sp.proof_reference, sp.proof_image, sp.created_at,
           u.name AS worker_name, plan.name AS plan_name
    FROM worker_subscription_payments sp
    JOIN workers w ON w.id = sp.worker_id
    JOIN users u ON u.id = w.user_id
    JOIN worker_subscription_plans plan ON plan.id = sp.plan_id
    WHERE sp.status = 'pending' AND sp.method = 'esewa_manual'
    ORDER BY sp.created_at ASC
")->fetchAll();

echo json_encode([
    "success" => true,
    "bookings" => $bookings,
    "memberships" => $memberships,
    "subscriptions" => $subscriptions,
]);
