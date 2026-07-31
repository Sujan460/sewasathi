<?php
/**
 * SewaSathi - "lazy cron" for expiry notifications.
 *
 * WAMP doesn't make it easy to run a real scheduled cron job for a student
 * project, so instead this runs opportunistically: every time a customer or
 * worker loads their membership/subscription status (which happens on every
 * relevant dashboard visit), we check "is this expiring soon and have we not
 * already told them?" and notify exactly once via notified_expiring.
 *
 * This means the notification might arrive a bit later than a real cron
 * would (only fires the next time they visit a page that checks it), but it
 * never spams and needs no server-level scheduler.
 */

function notify_membership_if_expiring(PDO $pdo, int $userId, int $daysThreshold = 3): void
{
    $stmt = $pdo->prepare("
        SELECT um.id, um.expires_at, mp.name
        FROM user_memberships um
        JOIN membership_plans mp ON mp.id = um.plan_id
        WHERE um.user_id = ? AND um.status = 'active' AND um.notified_expiring = 0
          AND um.expires_at > NOW() AND um.expires_at <= DATE_ADD(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$userId, $daysThreshold]);
    $row = $stmt->fetch();
    if (!$row) return;

    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Membership expiring soon', ?)")
        ->execute([$userId, "Your {$row['name']} membership expires on " . date("M j", strtotime($row["expires_at"])) . ". Renew to keep your discount."]);
    $pdo->prepare("UPDATE user_memberships SET notified_expiring = 1 WHERE id = ?")->execute([$row["id"]]);
}

function notify_subscription_if_expiring(PDO $pdo, int $workerId, int $workerUserId, int $daysThreshold = 3): void
{
    $stmt = $pdo->prepare("
        SELECT ws.id, ws.expires_at, wsp.name
        FROM worker_subscriptions ws
        JOIN worker_subscription_plans wsp ON wsp.id = ws.plan_id
        WHERE ws.worker_id = ? AND ws.status = 'active' AND ws.notified_expiring = 0
          AND ws.expires_at > NOW() AND ws.expires_at <= DATE_ADD(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$workerId, $daysThreshold]);
    $row = $stmt->fetch();
    if (!$row) return;

    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'Subscription expiring soon', ?)")
        ->execute([$workerUserId, "Your {$row['name']} subscription expires on " . date("M j", strtotime($row["expires_at"])) . ". Renew to keep your benefits."]);
    $pdo->prepare("UPDATE worker_subscriptions SET notified_expiring = 1 WHERE id = ?")->execute([$row["id"]]);
}
