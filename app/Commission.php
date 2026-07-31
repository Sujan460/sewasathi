<?php
/**
 * SewaSathi - resolves the commission rate that should apply to a worker's
 * payout. A worker's active Premium subscription can override the default
 * platform rate down to 0% — this is the one place that decision is made,
 * so booking payments, cash payments, and any future payment type all stay
 * consistent.
 */

function resolve_commission_rate(PDO $pdo, int $workerId, float $defaultRate = 10.00): float
{
    $stmt = $pdo->prepare("
        SELECT wsp.commission_override_percent
        FROM worker_subscriptions ws
        JOIN worker_subscription_plans wsp ON wsp.id = ws.plan_id
        WHERE ws.worker_id = ? AND ws.status = 'active' AND ws.expires_at > NOW()
          AND wsp.commission_override_percent IS NOT NULL
        ORDER BY wsp.commission_override_percent ASC
        LIMIT 1
    ");
    $stmt->execute([$workerId]);
    $override = $stmt->fetchColumn();

    // fetchColumn() returns false when no row matched — NOT the same as a
    // real 0 override, so check explicitly rather than relying on truthiness.
    return $override !== false ? (float)$override : $defaultRate;
}
