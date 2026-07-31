<?php
/**
 * SewaSathi - session bootstrap + role guard.
 * require this at the top of any API file that needs a logged-in user.
 *
 * FIX (v3): the session cookie previously had no explicit lifetime, which
 * on some browsers/setups behaves like a fragile "until tab closes" session
 * rather than a real persistent login. We now explicitly set a 7-day
 * cookie lifetime BEFORE session_start() — this is what actually keeps
 * someone logged in across navigation, new tabs, and even short browser
 * restarts, not just within one tab.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 60 * 60 * 24 * 7,  // 7 days
        "path"     => "/",
        "domain"   => "",
        "secure"   => false,             // set true once you're on HTTPS
        "httponly" => true,              // JS can't read the session cookie — XSS protection
        "samesite" => "Lax",
    ]);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION["user"] ?? null;
}

/** Ends the request with 401 JSON if nobody is logged in. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Please log in to continue."]);
        exit;
    }
    return $user;
}

/** Ends the request with 403 JSON if the logged-in user's role isn't allowed. */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user["role"], $roles, true)) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "You don't have permission to do that."]);
        exit;
    }
    return $user;
}
