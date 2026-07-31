<?php
/**
 * POST /api/membership/subscribe.php
 * Body (JSON): { plan_id }
 * Customer-only. Same eSewa signing pattern as booking payments
 * (see api/payment/initiate.php) but for a membership fee instead of a
 * completed job — kept as its own table/flow so it can't interfere with
 * the booking payment logic.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";
require_once __DIR__ . "/../../app/Esewa.php";

$user = require_role("customer");
$data = json_decode(file_get_contents("php://input"), true);
$planId = (int)($data["plan_id"] ?? 0);

$stmt = $pdo->prepare("SELECT id, name, price FROM membership_plans WHERE id = ? AND status = 'active'");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Plan not found."]);
    exit;
}

if ((float)$plan["price"] <= 0) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "This plan is free — no payment needed. Use /api/membership/activate_free.php instead."]);
    exit;
}

$transactionUuid = "MEM-" . date("YmdHis") . "-" . bin2hex(random_bytes(4));

$stmt = $pdo->prepare("INSERT INTO membership_payments (user_id, plan_id, transaction_uuid, amount, status) VALUES (?, ?, ?, ?, 'pending')");
$stmt->execute([$user["id"], $planId, $transactionUuid, $plan["price"]]);

$esewa = new Esewa();
$appBase = $esewa->appBaseUrl();
$fields = $esewa->buildPaymentFields(
    $transactionUuid,
    (float)$plan["price"],
    0, 0, 0,
    "{$appBase}/api/membership/success.php",
    "{$appBase}/api/membership/failure.php"
);

echo json_encode([
    "success"  => true,
    "form_url" => $esewa->formUrl(),
    "fields"   => $fields,
]);
