<?php
/**
 * POST /api/subscription/submit_manual.php
 * multipart/form-data: plan_id, proof_reference, proof_image (optional)
 * Worker-only. Manual eSewa verification flow — see config/esewa.php.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../app/Session.php";

$user = require_role("worker");
$planId = (int)($_POST["plan_id"] ?? 0);
$proofReference = trim($_POST["proof_reference"] ?? "");

if (!$planId || !$proofReference) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Plan and a payment reference number are required."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt->execute([$user["id"]]);
$workerId = $stmt->fetchColumn();
if (!$workerId) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Worker profile not found."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, price FROM worker_subscription_plans WHERE id = ? AND status = 'active'");
$stmt->execute([$planId]);
$plan = $stmt->fetch();
if (!$plan) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Plan not found."]);
    exit;
}
if ((float)$plan["price"] <= 0) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "This plan is free — no payment needed."]);
    exit;
}

$proofImage = null;
if (!empty($_FILES["proof_image"]) && $_FILES["proof_image"]["error"] === UPLOAD_ERR_OK) {
    $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
    $ext = strtolower(pathinfo($_FILES["proof_image"]["name"], PATHINFO_EXTENSION));
    if (array_key_exists($ext, $allowed) && $_FILES["proof_image"]["size"] <= 5 * 1024 * 1024) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES["proof_image"]["tmp_name"]);
        finfo_close($finfo);
        if ($mime === $allowed[$ext]) {
            $filename = bin2hex(random_bytes(16)) . "." . $ext;
            $destDir = __DIR__ . "/../../uploads/payment_proofs/";
            if (!is_dir($destDir)) mkdir($destDir, 0755, true);
            if (move_uploaded_file($_FILES["proof_image"]["tmp_name"], $destDir . $filename)) {
                $proofImage = "uploads/payment_proofs/{$filename}";
            }
        }
    }
}

$transactionUuid = "SUB-MANUAL-" . date("YmdHis") . "-" . bin2hex(random_bytes(4));
$stmt = $pdo->prepare("
    INSERT INTO worker_subscription_payments (worker_id, plan_id, transaction_uuid, amount, method, status, proof_reference, proof_image)
    VALUES (?, ?, ?, ?, 'esewa_manual', 'pending', ?, ?)
");
$stmt->execute([$workerId, $planId, $transactionUuid, $plan["price"], $proofReference, $proofImage]);

$admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
foreach ($admins as $admin) {
    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Subscription payment awaiting verification', ?)")
        ->execute([$admin["id"], "{$user['name']} submitted payment ref '{$proofReference}' for the {$plan['name']} subscription."]);
}

echo json_encode(["success" => true, "message" => "Payment submitted. We'll activate your subscription once it's verified."]);
