<?php
/**
 * GET /api/auth/me.php
 * Returns the currently logged-in user from the PHP session, or a
 * clean 401 if nobody is logged in. This is the single source of truth
 * for "am I logged in" — every page calls this on load to decide whether
 * to show Login/Register or a Profile menu, instead of trusting client-side
 * storage that can silently go stale.
 */

header("Content-Type: application/json");
require_once __DIR__ . "/../../app/Session.php";

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Not logged in."]);
    exit;
}

echo json_encode(["success" => true, "user" => $user]);
